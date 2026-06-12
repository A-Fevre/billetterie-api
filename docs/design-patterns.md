# Design Patterns

---

## 1. Repository Pattern

**Fichiers** :
- `app/Domain/Event/EventRepositoryInterface.php`
- `app/Domain/Ticket/TicketRepositoryInterface.php`
- `app/Infrastructure/Persistence/EloquentEventRepository.php`
- `app/Infrastructure/Persistence/EloquentTicketRepository.php`

**Problème résolu** : `PurchaseTicketService` ne doit pas dépendre d'Eloquent directement — sinon tout test unitaire nécessite une vraie base de données, et tout changement d'ORM casse le service.

**Facilite les tests** : en test unitaire, on injecte un mock de `EventRepositoryInterface` au lieu de l'implémentation Eloquent. Le service est testable sans base de données.

```php
// AppServiceProvider — liaison prod
$this->app->bind(EventRepositoryInterface::class, EloquentEventRepository::class);

// Test unitaire — mock injecté
$repo = $this->createMock(EventRepositoryInterface::class);
$service = new PurchaseTicketService($repo, $ticketRepo);
```

```mermaid
classDiagram
    class EventRepositoryInterface {
        <<interface>>
        +findById(id: int) ?EventModel
        +findAvailableById(id: int) ?EventModel
        +paginate(perPage: int) LengthAwarePaginator
        +save(event: EventModel) EventModel
        +delete(id: int) void
    }

    class TicketRepositoryInterface {
        <<interface>>
        +findById(id: int) ?TicketModel
        +findByUser(userId: int) array
        +save(ticket: TicketModel) TicketModel
        +countConfirmedByEvent(eventId: int) int
    }

    class EloquentEventRepository {
        +findById(id: int) ?EventModel
        +findAvailableById(id: int) ?EventModel
        +paginate(perPage: int) LengthAwarePaginator
        +save(event: EventModel) EventModel
        +delete(id: int) void
    }

    class EloquentTicketRepository {
        +findById(id: int) ?TicketModel
        +findByUser(userId: int) array
        +save(ticket: TicketModel) TicketModel
        +countConfirmedByEvent(eventId: int) int
    }

    class PurchaseTicketService {
        -eventRepository: EventRepositoryInterface
        -ticketRepository: TicketRepositoryInterface
        +execute(command: PurchaseTicketCommand) TicketModel
    }

    EventRepositoryInterface <|.. EloquentEventRepository : implements
    TicketRepositoryInterface <|.. EloquentTicketRepository : implements
    PurchaseTicketService --> EventRepositoryInterface : depends on
    PurchaseTicketService --> TicketRepositoryInterface : depends on
```

---

## 2. Strategy Pattern

**Fichiers** :
- `app/Domain/Pricing/PricingStrategyInterface.php`
- `app/Domain/Pricing/PricingContext.php`
- `app/Infrastructure/Pricing/StandardPricingStrategy.php`
- `app/Infrastructure/Pricing/EarlyBirdPricingStrategy.php`
- `app/Infrastructure/Pricing/VIPPricingStrategy.php`

**Problème résolu** : trois algorithmes de calcul de prix (standard, -20% early bird, x2.5 VIP). Sans Strategy, `PurchaseTicketService` contiendrait un `if/elseif` croissant — illisible et non testable isolément.

**Facilite les tests** : chaque stratégie est une classe indépendante avec une seule méthode publique — testable avec un seul `EventModel` mocké, sans instancier le service entier.

```php
// PurchaseTicketService
$pricing = PricingContext::forTicketType($type);
$ticket->price_cents = $pricing->calculate($event, $command->quantity);
```

```mermaid
classDiagram
    class PricingStrategyInterface {
        <<interface>>
        +calculate(event: EventModel, quantity: int) int
    }

    class PricingContext {
        -strategy: PricingStrategyInterface
        +forTicketType(type: TicketType)$ PricingContext
        +calculate(event: EventModel, quantity: int) int
    }

    class StandardPricingStrategy {
        +calculate(event: EventModel, quantity: int) int
    }

    class EarlyBirdPricingStrategy {
        -DISCOUNT_RATE: float = 0.80
        -DAYS_BEFORE_EVENT: int = 30
        +calculate(event: EventModel, quantity: int) int
        -isEligible(event: EventModel) bool
    }

    class VIPPricingStrategy {
        -MULTIPLIER: float = 2.5
        +calculate(event: EventModel, quantity: int) int
    }

    class TicketType {
        <<enumeration>>
        STANDARD
        EARLY_BIRD
        VIP
    }

    PricingStrategyInterface <|.. StandardPricingStrategy : implements
    PricingStrategyInterface <|.. EarlyBirdPricingStrategy : implements
    PricingStrategyInterface <|.. VIPPricingStrategy : implements
    PricingContext --> PricingStrategyInterface : delegates to
    PricingContext ..> TicketType : selects strategy via
```

---

## 3. Observer Pattern (Domain Events)

**Fichiers** :
- `app/Application/Events/TicketPurchased.php`
- `app/Application/Events/TicketCancelled.php`
- `app/Application/Listeners/SendTicketConfirmationEmail.php`
- `app/Application/Listeners/GenerateTicketQrCode.php`
- `app/Application/Listeners/DecrementEventCapacity.php`
- `app/Providers/AppServiceProvider.php` (enregistrement)

**Problème résolu** : après un achat, plusieurs actions doivent se déclencher (email, QR code, décrémentation de capacité). Sans Observer, `PurchaseTicketService` les appellerait toutes explicitement — couplage fort, difficile à étendre.

**Facilite les tests** : le service ne connaît pas les listeners. On peut tester le service sans que les listeners s'exécutent (`Event::fake()`), et tester chaque listener indépendamment.

```php
// PurchaseTicketService — dispatche un seul événement
event(new TicketPurchased($ticket));

// AppServiceProvider — les listeners sont découplés
Event::listen(TicketPurchased::class, SendTicketConfirmationEmail::class);
Event::listen(TicketPurchased::class, GenerateTicketQrCode::class);
Event::listen(TicketPurchased::class, DecrementEventCapacity::class);
```

```mermaid
classDiagram
    class TicketPurchased {
        +ticket: TicketModel
    }

    class TicketCancelled {
        +ticket: TicketModel
    }

    class SendTicketConfirmationEmail {
        +queue: string = "notifications"
        +handle(event: TicketPurchased) void
    }

    class GenerateTicketQrCode {
        +queue: string = "notifications"
        -ticketRepository: TicketRepositoryInterface
        +handle(event: TicketPurchased) void
    }

    class DecrementEventCapacity {
        -eventRepository: EventRepositoryInterface
        +handle(event: TicketPurchased) void
    }

    class PurchaseTicketService {
        +execute(command: PurchaseTicketCommand) TicketModel
    }

    PurchaseTicketService ..> TicketPurchased : dispatches
    TicketPurchased <.. SendTicketConfirmationEmail : listens
    TicketPurchased <.. GenerateTicketQrCode : listens
    TicketPurchased <.. DecrementEventCapacity : listens
```

---

## 4. Command Pattern

**Fichier** : `app/Application/PurchaseTicket/PurchaseTicketCommand.php`

**Problème résolu** : `PurchaseTicketService::execute()` recevait initialement plusieurs paramètres scalaires. Avec le Command, l'intention est explicite, les paramètres sont typés et immuables (`readonly`), et l'objet peut être validé ou loggué avant exécution.

**Facilite les tests** : on instancie un `PurchaseTicketCommand` avec des valeurs fixes dans chaque test — lisible et sans ambiguïté sur l'ordre des arguments.

```php
$command = new PurchaseTicketCommand(
    eventId: 1,
    userId: 42,
    ticketType: 'early_bird',
    quantity: 2,
    paymentIntentId: 'pi_abc123',
);
$service->execute($command);
```

```mermaid
classDiagram
    class PurchaseTicketCommand {
        +eventId: int
        +userId: int
        +ticketType: string
        +quantity: int
        +paymentIntentId: string
    }

    class PurchaseTicketService {
        -eventRepository: EventRepositoryInterface
        -ticketRepository: TicketRepositoryInterface
        +execute(command: PurchaseTicketCommand) TicketModel
    }

    class TicketController {
        +store(request: PurchaseTicketRequest) JsonResponse
    }

    TicketController ..> PurchaseTicketCommand : creates
    PurchaseTicketService ..> PurchaseTicketCommand : consumes
```

---

## 5. Chain of Responsibility (Middleware)

**Fichiers** :
- `app/Http/Middleware/InjectTokenFromCookie.php`
- `routes/api.php`
- `app/Providers/AppServiceProvider.php` (rate limiters)

**Problème résolu** : plusieurs préoccupations transversales (injection du token, authentification, rate limiting) doivent s'appliquer avant le controller. Les chaîner dans le controller serait répétitif et non réutilisable.

**Facilite les tests** : chaque middleware est testable indépendamment avec une `Request` et un `Closure` mocké. Les tests feature Laravel traversent la chaîne complète en integration.

```mermaid
flowchart LR
    A[HTTP Request] --> B[InjectTokenFromCookie\nInjecte le Bearer token\ndepuis le cookie]
    B --> C[auth:sanctum\nVérifie le token\nLaravel Sanctum]
    C --> D[throttle:purchase\n5 req/min par user]
    D --> E[TicketController\nLogique métier]
    E --> F[HTTP Response]

    style A fill:#e8f4f8
    style F fill:#e8f4f8
    style B fill:#fff3cd
    style C fill:#fff3cd
    style D fill:#fff3cd
    style E fill:#d4edda
```
