<?php

namespace App\Http\Controllers\Api;

use App\Application\TravelOrders\DTO\CreateTravelOrderData;
use App\Application\TravelOrders\DTO\FilterTravelOrdersData;
use App\Application\TravelOrders\DTO\UpdateTravelOrderStatusData;
use App\Application\TravelOrders\UseCases\CreateTravelOrderUseCase;
use App\Application\TravelOrders\UseCases\GetTravelOrderUseCase;
use App\Application\TravelOrders\UseCases\ListNotificationsUseCase;
use App\Application\TravelOrders\UseCases\ListTravelOrdersUseCase;
use App\Application\TravelOrders\UseCases\UpdateTravelOrderStatusUseCase;
use App\Domain\TravelOrders\Exceptions\TravelOrderDomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTravelOrderRequest;
use App\Http\Requests\UpdateTravelOrderStatusRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class TravelOrderController extends Controller
{
    private const TAG_TRAVEL_ORDERS = 'Travel Orders';
    private const TRAVEL_ORDER_SCHEMA_REF = '#/components/schemas/TravelOrder';

    public function __construct(
        private readonly ListTravelOrdersUseCase $listTravelOrdersUseCase,
        private readonly CreateTravelOrderUseCase $createTravelOrderUseCase,
        private readonly GetTravelOrderUseCase $getTravelOrderUseCase,
        private readonly UpdateTravelOrderStatusUseCase $updateTravelOrderStatusUseCase,
        private readonly ListNotificationsUseCase $listNotificationsUseCase,
    ) {
    }

    #[OA\Get(
        path: '/api/travel-orders',
        tags: [self::TAG_TRAVEL_ORDERS],
        summary: 'Listar pedidos de viagem',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'destination', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'created_from', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'created_to', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'travel_from', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'travel_to', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de pedidos',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: self::TRAVEL_ORDER_SCHEMA_REF))
            ),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $travelOrders = $this->listTravelOrdersUseCase->execute(
            $request->user(),
            FilterTravelOrdersData::fromRequest($request)
        );

        return response()->json($travelOrders);
    }

    #[OA\Post(
        path: '/api/travel-orders',
        tags: [self::TAG_TRAVEL_ORDERS],
        summary: 'Criar pedido de viagem',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['destination', 'departure_date', 'return_date'],
                properties: [
                    new OA\Property(property: 'destination', type: 'string', example: 'Rio de Janeiro'),
                    new OA\Property(property: 'departure_date', type: 'string', format: 'date', example: '2026-03-20'),
                    new OA\Property(property: 'return_date', type: 'string', format: 'date', example: '2026-03-24'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Pedido criado', content: new OA\JsonContent(ref: self::TRAVEL_ORDER_SCHEMA_REF)),
            new OA\Response(response: 422, description: 'Erro de validacao'),
        ]
    )]
    public function store(StoreTravelOrderRequest $request): JsonResponse
    {
        $travelOrder = $this->createTravelOrderUseCase->execute(
            $request->user(),
            CreateTravelOrderData::fromValidated($request->validated())
        );

        return response()->json($travelOrder, 201);
    }

    #[OA\Get(
        path: '/api/travel-orders/{travelOrder}',
        tags: [self::TAG_TRAVEL_ORDERS],
        summary: 'Consultar pedido por ID',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'travelOrder', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Pedido encontrado', content: new OA\JsonContent(ref: self::TRAVEL_ORDER_SCHEMA_REF)),
            new OA\Response(response: 403, description: 'Sem permissao'),
            new OA\Response(response: 404, description: 'Nao encontrado'),
        ]
    )]
    public function show(Request $request, string $travelOrder): JsonResponse
    {
        try {
            $order = $this->getTravelOrderUseCase->execute($request->user(), $travelOrder);

            return response()->json($order);
        } catch (TravelOrderDomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->statusCode());
        }
    }

    #[OA\Patch(
        path: '/api/travel-orders/{travelOrder}/status',
        tags: [self::TAG_TRAVEL_ORDERS],
        summary: 'Atualizar status do pedido',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'travelOrder', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['status'],
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['aprovado', 'cancelado'], example: 'aprovado'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Status atualizado', content: new OA\JsonContent(ref: '#/components/schemas/StatusUpdateResponse')),
            new OA\Response(response: 403, description: 'Sem permissao'),
            new OA\Response(response: 422, description: 'Regra de negocio violada'),
        ]
    )]
    public function updateStatus(UpdateTravelOrderStatusRequest $request, string $travelOrder): JsonResponse
    {
        try {
            $updated = $this->updateTravelOrderStatusUseCase->execute(
                $request->user(),
                $travelOrder,
                UpdateTravelOrderStatusData::fromValidated($request->validated())
            );

            return response()->json([
                'message' => 'Status atualizado com sucesso.',
                'data' => $updated,
            ]);
        } catch (TravelOrderDomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->statusCode());
        }
    }

    #[OA\Get(
        path: '/api/notifications',
        tags: ['Notifications'],
        summary: 'Listar notificacoes do usuario autenticado',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de notificacoes',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/NotificationItem'))
            ),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ]
    )]
    public function notifications(Request $request): JsonResponse
    {
        return response()->json(
            $this->listNotificationsUseCase->execute($request->user())
        );
    }
}
