<?php

namespace App\Http\Controllers\Api;

use App\Application\Auth\DTO\LoginCredentialsData;
use App\Application\Auth\DTO\RegisterUserData;
use App\Application\Auth\UseCases\GetAuthenticatedUserUseCase;
use App\Application\Auth\UseCases\LoginUserUseCase;
use App\Application\Auth\UseCases\LogoutUseCase;
use App\Application\Auth\UseCases\PromoteUserToAdminUseCase;
use App\Application\Auth\UseCases\RegisterUserUseCase;
use App\Domain\Auth\Exceptions\AuthDomainException;
use App\Http\Controllers\Controller;
use App\OpenApi\OpenApiSchemaRefs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    public function __construct(
        private readonly RegisterUserUseCase $registerUserUseCase,
        private readonly LoginUserUseCase $loginUserUseCase,
        private readonly GetAuthenticatedUserUseCase $getAuthenticatedUserUseCase,
        private readonly LogoutUseCase $logoutUseCase,
        private readonly PromoteUserToAdminUseCase $promoteUserToAdminUseCase,
    ) {
    }

    #[OA\Post(
        path: '/api/auth/register',
        tags: ['Auth'],
        summary: 'Registrar novo usuario',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Joao Souza'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'joao@empresa.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'secret123'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Usuario criado', content: new OA\JsonContent(ref: '#/components/schemas/AuthResponse')),
            new OA\Response(response: 422, description: 'Erro de validacao'),
        ]
    )]
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $result = $this->registerUserUseCase->execute(
            RegisterUserData::fromValidated($validated)
        );

        return response()->json([
            'message' => 'Usuario criado com sucesso.',
            'token' => $result['token'],
            'user' => $result['user']->fresh(),
        ], 201);
    }

    #[OA\Post(
        path: '/api/auth/login',
        tags: ['Auth'],
        summary: 'Autenticar usuario',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'joao@empresa.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'secret123'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Login efetuado', content: new OA\JsonContent(ref: '#/components/schemas/AuthResponse')),
            new OA\Response(response: 401, description: 'Credenciais invalidas', content: new OA\JsonContent(ref: OpenApiSchemaRefs::MESSAGE_RESPONSE)),
        ]
    )]
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            $result = $this->loginUserUseCase->execute(
                LoginCredentialsData::fromValidated($credentials)
            );
        } catch (AuthDomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->statusCode());
        }

        return response()->json([
            'message' => 'Login realizado com sucesso.',
            'token' => $result['token'],
            'user' => $result['user'],
        ]);
    }

    #[OA\Get(
        path: '/api/auth/me',
        tags: ['Auth'],
        summary: 'Retorna usuario autenticado',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Usuario autenticado', content: new OA\JsonContent(ref: '#/components/schemas/User')),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ]
    )]
    public function me(): JsonResponse
    {
        try {
            return response()->json($this->getAuthenticatedUserUseCase->execute());
        } catch (AuthDomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->statusCode());
        }
    }

    #[OA\Post(
        path: '/api/auth/logout',
        tags: ['Auth'],
        summary: 'Encerrar sessao',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Logout efetuado', content: new OA\JsonContent(ref: OpenApiSchemaRefs::MESSAGE_RESPONSE)),
            new OA\Response(response: 401, description: 'Nao autenticado', content: new OA\JsonContent(ref: OpenApiSchemaRefs::MESSAGE_RESPONSE)),
        ]
    )]
    public function logout(): JsonResponse
    {
        $this->logoutUseCase->execute();

        return response()->json([
            'message' => 'Logout realizado com sucesso.',
        ]);
    }

    #[OA\Patch(
        path: '/api/auth/users/{userId}/promote-admin',
        tags: ['Auth'],
        summary: 'Promover usuario para administrador',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'userId', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Usuario promovido', content: new OA\JsonContent(ref: '#/components/schemas/PromoteAdminResponse')),
            new OA\Response(response: 403, description: 'Sem permissao', content: new OA\JsonContent(ref: OpenApiSchemaRefs::MESSAGE_RESPONSE)),
            new OA\Response(response: 404, description: 'Usuario nao encontrado', content: new OA\JsonContent(ref: OpenApiSchemaRefs::MESSAGE_RESPONSE)),
        ]
    )]
    public function promoteToAdmin(string $userId): JsonResponse
    {
        try {
            $actor = $this->getAuthenticatedUserUseCase->execute();
            $user = $this->promoteUserToAdminUseCase->execute($actor, $userId);

            return response()->json([
                'message' => 'Usuario promovido para administrador com sucesso.',
                'user' => $user,
            ]);
        } catch (AuthDomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->statusCode());
        }
    }
}
