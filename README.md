# Desafio Full Stack - Pedidos de Viagem Corporativa

Aplicacao Full Stack com:
- API REST em Laravel 12
- Front-end em Vue 3 + Vite
- Autenticacao com JWT
- Banco PostgreSQL dedicado
- Broker RabbitMQ para eventos de dominio
- Docker Compose para subir todo o ambiente

## Arquitetura

- `travel-api/`: API Laravel
- `travel-web/`: interface Vue
- `docker-compose.yml`: sobe API e front-end em containers

## Funcionalidades Implementadas

### Back-end (Laravel)

- Cadastro e login com JWT.
- Criacao de pedido de viagem com:
  - id
  - nome do solicitante
  - destino
  - data de ida
  - data de volta
  - status (`solicitado`, `aprovado`, `cancelado`)
- Consulta de pedido por ID.
- Listagem de pedidos com filtros por:
  - status
  - destino
  - periodo de criacao (`created_from`, `created_to`)
  - periodo de viagem (`travel_from`, `travel_to`)
- Atualizacao de status para `aprovado` ou `cancelado`.
- Regra de negocio: nao permite cancelar pedido ja aprovado.
- Regra de autorizacao:
  - usuario comum ve apenas os proprios pedidos
  - somente admin altera status
  - admin nao pode alterar status de pedido criado por ele mesmo
- Notificacao (canal `database`) quando pedido e aprovado/cancelado.
- Publicacao de eventos de dominio no broker:
  - `travel_order_requested`
  - `travel_order_approved`
  - `travel_order_canceled`
- Health checks operacionais:
  - `GET /health/live`
  - `GET /health/ready`
- Versionamento de API com compatibilidade:
  - rotas legadas em `/api/*`
  - rotas versionadas em `/api/v1/*`

### Front-end (Vue)

- Tela de login com JWT.
- Rotas protegidas.
- Dashboard com tabela de pedidos.
- Filtros por status e destino.
- Formulario de criacao de pedido.
- Atualizacao de status direto na tabela (apenas admin, respeitando regras).
- Feedback visual de sucesso/erro e loading spinner.

## Como Executar com Docker

Na raiz do projeto:

```bash
docker compose up
```

Acessos:
- Front-end: http://localhost:15173
- API: http://localhost:18000

Servicos adicionais:
- Worker de fila (`travel_queue`) para processar listeners assincromos.
- Banco PostgreSQL dedicado (`travel_db`) para o servico.
- Broker RabbitMQ (`travel_broker`) para eventos de dominio.
- Consumer basico de eventos (`travel_broker_consumer`).

### Observacoes de inicializacao

No container do back-end, o comando de startup:
1. Cria `.env` se nao existir.
2. Instala dependencias (`composer install`).
3. Gera `APP_KEY` e `JWT_SECRET`.
4. Executa migracoes no PostgreSQL dedicado.
5. Sobe servidor Laravel em `0.0.0.0:8000`.

## Dados de Usuario para Teste

Para criar usuarios de teste (admin e solicitante), rode:

```bash
docker compose exec travel_api php artisan db:seed
```

Usuarios criados pelo seeder:
- Admin:
  - email: `admin@empresa.com`
  - senha: `password`
- Solicitante:
  - email: `user@empresa.com`
  - senha: `password`

## Variaveis de Ambiente

### Back-end (`travel-api/.env`)

Base principal:
- `APP_ENV=local`
- `APP_URL=http://localhost`
- `DB_CONNECTION=pgsql` (no Docker Compose)
- `JWT_SECRET=<gerado automaticamente no startup>`

Configuracao operacional de resiliencia:
- `HTTP_CLIENT_TIMEOUT_SECONDS`
- `HTTP_CLIENT_CONNECT_TIMEOUT_SECONDS`
- `HTTP_CLIENT_RETRIES`
- `HTTP_CLIENT_RETRY_SLEEP_MS`
- `HTTP_CIRCUIT_FAILURE_THRESHOLD`
- `HTTP_CIRCUIT_COOLDOWN_SECONDS`

Arquivo de exemplo: `travel-api/.env.example`.

### Front-end

- `VITE_API_URL` (opcional): URL base da API (por padrao, usa `/api`).
- `VITE_PROXY_TARGET` (usado no compose): alvo do proxy de desenvolvimento (`http://travel_api:8000`).

## Endpoints Principais

Base URL: `http://localhost:18000/api`

Autenticacao:
- `POST /auth/register`
- `POST /auth/login`
- `GET /auth/me` (Bearer token)
- `POST /auth/logout` (Bearer token)

Pedidos de viagem:
- `GET /travel-orders`
- `POST /travel-orders`
- `GET /travel-orders/{id}`
- `PATCH /travel-orders/{id}/status`

Notificacoes:
- `GET /notifications`

Versionamento v1 :
- `POST /v1/auth/register`
- `POST /v1/auth/login`
- `GET /v1/auth/me` (Bearer token)
- `POST /v1/auth/logout` (Bearer token)
- `GET /v1/travel-orders`
- `POST /v1/travel-orders`
- `GET /v1/travel-orders/{id}`
- `PATCH /v1/travel-orders/{id}/status`
- `GET /v1/notifications`

Health checks:
- `GET /health/live`
- `GET /health/ready`

Eventos de dominio publicados no broker (fase 2):
- `travel_order_requested`
- `travel_order_approved`
- `travel_order_canceled`

Comando do consumer local de broker:
- `php artisan broker:consume`

Painel local do RabbitMQ:
- `http://localhost:15672` (usuario `guest`, senha `guest`)

## Documentacao Swagger

- URL da interface: `http://localhost:18000/docs`
- Arquivo OpenAPI JSON: `http://localhost:18000/docs/openapi.json`

Para regenerar manualmente a documentacao:

```bash
docker compose exec travel_api php artisan docs:generate
```

Politica de compatibilidade de contrato:
- `travel-api/docs/API_CONTRACT_POLICY.md`

## Como Rodar Testes do Back-end

```bash
docker compose exec travel_api php artisan test
```

## Analise com SonarQube Local

O backend foi preparado para publicar analise em um SonarQube local na URL `http://localhost:9000`.

1. Gere os relatórios que o SonarQube usa:

```bash
docker compose exec travel_api composer test:sonar
```

2. Gere um token no seu SonarQube local.

3. Envie a analise usando o scanner em container:

```bash
cd travel-api
docker run --rm --network host \
  -e SONAR_HOST_URL=http://127.0.0.1:9000 \
  -e SONAR_TOKEN=seu_token_aqui \
  -v "$(pwd):/usr/src" \
  sonarsource/sonar-scanner-cli
```

Observacoes:
- Em Linux, `--network host` permite que o scanner em container alcance o SonarQube local em `127.0.0.1:9000`.
- A configuracao do projeto esta em `travel-api/sonar-project.properties`.
- Os relatórios gerados ficam em `travel-api/build/logs`.

Cobertura implementada nas funcionalidades principais:
- autenticacao (cadastro/login)
- listagem escopada por usuario
- criacao de pedido
- restricao de atualizacao por nao-admin
- restricao de admin no proprio pedido
- notificacao em aprovacao
- bloqueio de cancelamento apos aprovacao
- publicacao de evento `travel_order_requested` validada em teste de integracao de broker

## Decisoes Tecnicas

- JWT via `tymon/jwt-auth`.
- Banco PostgreSQL dedicado para operacao do servico.
- Notificacoes no banco (`notifications`) para rastreabilidade.
- Eventos de dominio publicados em RabbitMQ via camada de infraestrutura.
- Front-end em Vue 3 com Composition API + Axios + Vue Router.

## Melhorias Futuras

- Endpoints de refresh token e revogacao mais granular.
- Paginacao na listagem de pedidos.
- Tela dedicada de notificacoes com marcar como lida.
- Testes de integracao no front-end (Vitest/Cypress).
