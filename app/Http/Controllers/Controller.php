<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    description: 'API de gestion de billetterie avec paiement Stripe',
    title: 'Billetterie API',
    contact: new OA\Contact(email: 'contact@billetterie.dev')
)]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'token'
)]
#[OA\Server(url: '/api', description: 'API Server')]
abstract class Controller
{
    //
}
