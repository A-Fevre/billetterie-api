# Billetterie API

API REST de gestion de billetterie avec paiement Stripe, construite avec Laravel 13.

![CI](https://github.com/A-Fevre/billetterie-api/actions/workflows/ci.yml/badge.svg)
![Coverage](https://img.shields.io/badge/coverage-89%25-brightgreen)
[![Quality Gate Status](https://sonarcloud.io/api/project_badges/measure?project=A-Fevre_billetterie-api&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=A-Fevre_billetterie-api)

---

## Contexte & choix d'architecture globale

Ce projet est structuré en **monolithe sur deux repos séparés** (back-end Laravel + front-end Next.js). Ce choix s'oppose délibérément à une architecture microservices pour les raisons suivantes :

- Les microservices nécessitent plus de personnel, plus d'expertise et sont significativement plus complexes à débugger.
- Un microservice cohérent implique des bases de données séparées, un serveur de logs centralisé (ELK, Loki) et une infrastructure réseau dédiée — overhead injustifié pour un projet de cette taille.
- Deux repos distincts offrent une séparation claire des responsabilités tout en conservant la simplicité opérationnelle d'un monolithe.

La stack **Laravel + Next.js** a été choisie car ce sont des technologies éprouvées que j'utilise au quotidien, avec un écosystème mature, une documentation exhaustive et des solutions robustes pour la mise en production.

---

## Stack technique

| Outil | Rôle | Justification |
|---|---|---|
| **Laravel 13** | Framework PHP | Conventions solides, injection de dépendances native, ORM Eloquent |
| **PostgreSQL 16** | Base de données | ACID, types natifs (enum, jsonb), adapté à la gestion de tickets |
| **Redis 7** | Cache | Sessions et cache applicatif rapides |
| **PHP-FPM 8.4** | Serveur applicatif | Performant, non-bloquant pour les workers Nginx |
| **Nginx** | Reverse proxy HTTP | Sert les assets statiques, forward FastCGI vers PHP-FPM |
| **Docker + Compose** | Conteneurisation | Environnement reproductible dev/prod |
| **GitHub Actions** | CI/CD | Natif GitHub, gratuit pour repos publics, parallélisme natif |
| **Trivy** | Scan de vulnérabilités | Open source, supporte Docker et dépendances — plus challengeant que Dependabot |
| **SonarCloud** | Analyse statique | Gratuit pour repos publics, Quality Gate intégré aux PRs |
| **Prometheus/Grafana** | Monitoring | Stack open source, métriques exposées via `/api/metrics` |

---

## Lancer le projet en local

> **Note** : Le Docker a été mis en place en fin de projet. Pour le développement quotidien, faire tourner l'application directement en local est préférable — cela évite de devoir reconstruire le conteneur et reset les volumes à chaque modification.

### Prérequis

- Docker + Docker Compose
- Copier `.env.example` en `.env` et renseigner les valeurs

```bash
cp .env.example .env
```

### Démarrage

```bash
docker compose up --build
```

L'application est disponible sur **http://localhost**.

### Migrations

```bash
docker compose exec app php artisan migrate
```

### Arrêt et reset complet

```bash
docker compose down -v   # supprime aussi les volumes (données)
```

---

## Lancer les tests

Les tests couvrent **89% du code** (seuil minimum requis : 70%). La couverture vise la qualité plutôt que la quantité — un test sans assertion pertinente n'apporte rien.

Des **factories** sont en place pour générer des jeux de données cohérents dans les tests d'intégration, sans dépendre de seeders fragiles.

```bash
# Tous les tests
composer test

# Tests unitaires uniquement
composer test:unit

# Tests d'intégration uniquement
composer test:feature

# Avec rapport de couverture (seuil minimum : 70%)
composer test:coverage
```

---

## Qualité de code automatisée

Un **pre-commit hook** (`.githooks/pre-commit`) lance automatiquement le linter et le formatter avant chaque commit. Cela garantit qu'aucune erreur de style ni d'analyse statique ne passe dans l'historique Git.

- **Laravel Pint** : formatter PHP (PSR-12)
- **Larastan** (PHPStan) : analyse statique niveau 5
- **SonarCloud** : Quality Gate dans le pipeline CI (bugs, code smells, duplication)

---

## Architecture

```
app/
├── Domain/              # Entités, interfaces, règles métier pures
│   ├── Event/           # EventModel, EventRepositoryInterface
│   ├── Ticket/          # TicketModel, TicketRepositoryInterface, TicketStatus, TicketType
│   └── Pricing/         # PricingStrategyInterface
│
├── Application/         # Cas d'usage (commandes, services, events)
│   ├── PurchaseTicket/  # PurchaseTicketService, PurchaseTicketCommand
│   ├── CancelTicket/    # CancelTicketService
│   ├── Events/          # TicketPurchased, TicketCancelled
│   └── Listeners/       # Handlers des domain events
│
├── Infrastructure/      # Implémentations concrètes
│   ├── Persistence/     # EloquentEventRepository, EloquentTicketRepository
│   └── Pricing/         # StandardPricingStrategy, EarlyBirdPricingStrategy, VIPPricingStrategy
│
└── Interfaces/          # Couche HTTP
    └── Http/
        ├── Controllers/ # AuthController, EventController, TicketController, HealthController, MetricsController
        └── Requests/    # Form Requests (validation)
```

L'architecture suit les principes de la **Clean Architecture** : le domaine ne dépend de rien, l'application dépend du domaine, l'infrastructure implémente les interfaces du domaine.

---

## Design Patterns

> Diagrammes UML complets : [`docs/design-patterns.md`](docs/design-patterns.md)

### 1. Repository Pattern

**Où** : `app/Domain/Event/EventRepositoryInterface.php`, `app/Domain/Ticket/TicketRepositoryInterface.php`  
**Implémentations** : `EloquentEventRepository`, `EloquentTicketRepository`

**Pourquoi** : les interfaces et les repositories vont de pair — ils permettent de ne jamais toucher directement la base de données dans les services. Le service dépend de l'interface, pas d'Eloquent. En test, on substitue un mock sans modifier le code métier. C'est plus propre et suit les bonnes pratiques SOLID (Dependency Inversion).

```php
// En prod : liaison dans AppServiceProvider
$this->app->bind(EventRepositoryInterface::class, EloquentEventRepository::class);

// En test : mock injecté directement
$repo = $this->createMock(EventRepositoryInterface::class);
$service = new PurchaseTicketService($repo, ...);
```

### 2. Strategy Pattern

**Où** : `app/Infrastructure/Pricing/`, `app/Domain/Pricing/PricingStrategyInterface.php`  
**Stratégies** : `StandardPricingStrategy`, `EarlyBirdPricingStrategy` (-20% si événement > 30j), `VIPPricingStrategy` (+50%)

**Pourquoi** : chaque algorithme de calcul de prix est isolé, testable indépendamment, extensible sans modifier le service. `PurchaseTicketService` sélectionne la stratégie selon le `TicketType` via une Factory.

```php
$strategy = PricingStrategyFactory::make($command->ticketType, $event);
$ticket->price_cents = $strategy->calculate($event->price_cents);
```

### 3. Observer Pattern (Domain Events)

**Où** : `app/Application/Events/TicketPurchased.php`, `app/Application/Events/TicketCancelled.php`  
**Listeners** : `app/Application/Listeners/`

**Pourquoi** : éviter la redondance de calls à chaque achat. Sans Observer, `PurchaseTicketService` devrait appeler explicitement l'envoi d'email, la génération de facture, la génération du QR code — et chaque nouveau besoin modifierait le service. Avec les domain events, le service dispatche un seul événement et les listeners s'en occupent indépendamment.

```php
event(new TicketPurchased($ticket)); // le service ne connaît pas les listeners
```

### 4. Command Pattern

**Où** : `app/Application/PurchaseTicket/PurchaseTicketCommand.php`

**Pourquoi** : encapsuler les paramètres d'un cas d'usage dans un objet immuable. Rend l'intention explicite, facilite la validation et le logging.

### 5. Middleware / Chain of Responsibility

**Où** : `routes/api.php`, `app/Http/Middleware/`

**Pourquoi** : chaîner auth → rate limiting → handler. Chaque middleware est testable indépendamment, modifiable sans toucher aux controllers.

---

## Pipeline CI/CD

```
Push / PR
    │
    ├── [Parallèle]
    │   ├── Lint & Static Analysis (Pint + Larastan)
    │   ├── Unit Tests + Coverage (seuil 70%)
    │   ├── Integration Tests (PostgreSQL container)
    │   ├── Security Scan (composer audit)
    │   └── SonarCloud Analysis
    │
    ├── [Séquentiel — needs: lint, tests]
    │   └── Build Application
    │
    ├── [Séquentiel — needs: build]
    │   └── Build Docker Image → push sur ghcr.io
    │
    └── [Séquentiel — needs: docker-build]
        └── Trivy vulnerability scan (CRITICAL/HIGH = échec)

Merge sur main → CD Staging (image :staging sur ghcr.io)
workflow_dispatch  → CD Production (image :latest sur ghcr.io)
```

---

## Monitoring

L'application expose deux endpoints de monitoring :

| Endpoint | Description |
|---|---|
| `GET /api/health` | État de l'app, de la DB et de Redis (200 healthy / 503 degraded) |
| `GET /api/metrics` | Métriques au format Prometheus (text/plain) |

La stack Prometheus + Grafana est disponible localement via :

```bash
docker compose -f docker-compose.monitoring.yml up
```

Dashboard Grafana sur http://localhost:3000 (admin/admin).

### Alerting

Deux alertes sont définies dans `monitoring/alerts.yml` et évaluées par Prometheus :

| Alerte | Condition | Sévérité |
|---|---|---|
| `AppDown` | API injoignable depuis > 1 min | critical |
| `HighErrorRate` | Aucun ticket créé depuis > 5 min | warning |

**Canal de notification** : la configuration d'un Alertmanager (email, Slack, webhook) n'a pas été mise en place car elle nécessite un serveur SMTP ou un token Slack actif. En production, l'Alertmanager serait configuré ainsi :

```yaml
# alertmanager.yml
receivers:
  - name: slack
    slack_configs:
      - api_url: ${{ secrets.SLACK_WEBHOOK }}
        channel: '#alerts'
        title: '{{ .GroupLabels.alertname }}'

route:
  receiver: slack
  group_wait: 30s
```

L'Alertmanager serait ajouté comme service dans `docker-compose.monitoring.yml` et le `prometheus.yml` pointerait vers lui via `alerting.alertmanagers`.

---

## Infrastructure as Code

### Pourquoi non réalisé

Terraform, Ansible et LocalStack n'ont pas été mis en place dans ce projet. Voici la justification honnête :

- **Projet solo** : Terraform et Ansible ont leur valeur dans un contexte d'équipe ou d'infrastructure partagée. Sur un projet solo, l'overhead de configuration et de maintenance dépasse largement le bénéfice.
- **Pas de serveur cible** : sans serveur cloud accessible (coût, carte bancaire requise même pour le free tier), Terraform n'a pas de cible concrète sur laquelle s'appliquer.
- **LocalStack** simule AWS localement mais reste complexe à configurer correctement — le temps investi n'était pas justifié pour ce projet.

Ce sont des découvertes intéressantes, mais ce ne sont pas des outils que j'utiliserais seul sur un projet personnel.

### Ce qui aurait été mis en place

**Terraform** (provider AWS, cible ECS Fargate + RDS + ElastiCache) :
```hcl
# Coût estimé : ~25$/mois (eu-west-3)
resource "aws_ecs_service" "billetterie" { ... }
resource "aws_db_instance" "postgres" { instance_class = "db.t4g.micro", ... }
```
- `terraform plan` sur chaque PR (preview des changements dans le pipeline CI)
- State distant dans S3 + DynamoDB pour le locking

**Ansible** :
- Playbook : pull image `ghcr.io`, `docker compose up`, migrations
- Rôles `nginx`, `app`, `monitoring` — idempotent par construction

### Workaround actuel

Le pipeline CD publie l'image sur GitHub Container Registry (`ghcr.io`). Sur un serveur cible, le déploiement se résume à :

```bash
docker pull ghcr.io/a-fevre/billetterie-api:staging
docker compose up -d
```

---

## Stratégie de rollback

En cas de déploiement défaillant :

```bash
# 1. Identifier le tag précédent
docker images ghcr.io/a-fevre/billetterie-api --format "{{.Tag}}"

# 2. Redéployer le tag précédent
docker pull ghcr.io/a-fevre/billetterie-api:staging-<sha-précédent>
docker tag ghcr.io/a-fevre/billetterie-api:staging-<sha-précédent> billetterie-api:current
docker compose up -d

# 3. Ou via GitHub Actions : re-déclencher le workflow sur le commit précédent
gh run rerun <run-id>
```

Chaque image est taguée avec le SHA du commit (`staging-abc1234`), ce qui garantit une traçabilité complète et un rollback à n'importe quel état précédent.

---

## Sécurité

- Utilisateur non-root dans le conteneur Docker
- Aucun secret dans le `Dockerfile` ou les fichiers commités
- `.env` gitignore, `.env.example` sans valeurs sensibles
- Rate limiting sur les routes auth (`throttle:auth`) et achat (`throttle:purchase`)
- `composer audit` dans le pipeline CI
- **Trivy** : choisi à la place de Dependabot (trop simple à mettre en place) pour le challenge — supporte le scan d'images Docker en plus des dépendances, bloquant sur CRITICAL/HIGH
- Dependabot activé en complément pour les alertes automatiques
