<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: 'd9a4f026-6022-4910-a90d-4423e5f3ec0f'),
        new OA\Property(property: 'name', type: 'string', example: 'Maria Silva'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'maria@empresa.com'),
        new OA\Property(property: 'is_admin', type: 'boolean', example: false),
    ]
)]
#[OA\Schema(
    schema: 'TravelOrder',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: '6d3c1978-b3c6-4f24-bdcb-c1c42ec55fc0'),
        new OA\Property(property: 'reference_code', type: 'string', example: 'PV-8F3KQ9L2'),
        new OA\Property(property: 'user_id', type: 'string', format: 'uuid', example: 'd9a4f026-6022-4910-a90d-4423e5f3ec0f'),
        new OA\Property(property: 'requester_name', type: 'string', example: 'Maria Silva'),
        new OA\Property(property: 'destination', type: 'string', example: 'Sao Paulo'),
        new OA\Property(property: 'departure_date', type: 'string', format: 'date', example: '2026-03-20'),
        new OA\Property(property: 'return_date', type: 'string', format: 'date', example: '2026-03-25'),
        new OA\Property(property: 'status', type: 'string', example: 'solicitado'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'AuthResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Login realizado com sucesso.'),
        new OA\Property(property: 'token', type: 'string', example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
    ]
)]
#[OA\Schema(
    schema: 'MessageResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Operacao concluida com sucesso.'),
    ]
)]
#[OA\Schema(
    schema: 'StatusUpdateResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Status atualizado com sucesso.'),
        new OA\Property(property: 'data', ref: '#/components/schemas/TravelOrder'),
    ]
)]
#[OA\Schema(
    schema: 'NotificationItem',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'string', example: 'd4f2a0f0-1d2b-4d56-a9f6-b2f833709abc'),
        new OA\Property(property: 'type', type: 'string', example: 'App\\Notifications\\TravelOrderStatusChanged'),
        new OA\Property(property: 'data', type: 'object'),
        new OA\Property(property: 'read_at', type: 'string', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'PromoteAdminResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Usuario promovido para administrador com sucesso.'),
        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
    ]
)]
class Schemas
{
}
