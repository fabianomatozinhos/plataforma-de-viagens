<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Corporate Travel API',
    description: 'API para gerenciamento de pedidos de viagem corporativa.'
)]
#[OA\Server(url: 'http://localhost:18000', description: 'Ambiente local')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT'
)]
#[OA\Tag(name: 'Auth', description: 'Autenticacao de usuarios')]
#[OA\Tag(name: 'Travel Orders', description: 'Pedidos de viagem')]
#[OA\Tag(name: 'Notifications', description: 'Notificacoes de status')]
class OpenApiSpec
{
}
