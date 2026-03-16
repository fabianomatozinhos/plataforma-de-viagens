# Desafio Full Stack - Pedidos de Viagem Corporativa

Aplicação full stack para gerenciamento de pedidos de viagem corporativa.

Stack principal:
- API REST em Laravel 12
- Front-end em Vue 3 + Vite
- Autenticação com JWT
- Banco PostgreSQL dedicado
- Broker RabbitMQ para eventos de domínio
- Docker Compose para subir todo o ambiente

## Visão Geral

Este projeto implementa um fluxo completo de pedidos de viagem corporativa com separação clara entre API, interface web, persistência, notificações e publicação de eventos.

Pontos de destaque da entrega:
- autenticação com JWT e rotas protegidas
- controle de acesso entre solicitante e administrador
- regras de negócio para aprovação e cancelamento
- código curto de referência para atendimento humano
- notificações persistidas em banco
- publicação de eventos de domínio via RabbitMQ
- interface com filtros, modal de detalhes e feedback visual ao usuário

## Como Avaliar Rapidamente

Se o objetivo for validar a entrega de ponta a ponta em poucos minutos, este é o roteiro mais direto:

1. Suba o ambiente com `docker compose up --build`.
2. Acesse o front-end em `http://localhost:15173`.
3. Entre com um usuário solicitante e crie um pedido.
4. Verifique o código curto de referência na listagem e no modal de detalhes.
5. Entre com o usuário administrador e aprove ou cancele o pedido.
6. Confirme a atualização automática da listagem e as regras de permissão.
7. Consulte a documentação da API em `http://localhost:18000/docs`.

## Arquitetura

- `travel-api/`: API Laravel
- `travel-web/`: interface web em Vue
- `docker-compose.yml`: orquestra API, front-end, PostgreSQL, RabbitMQ, worker de fila e consumidor de eventos

## Funcionalidades Implementadas

### Back-end (Laravel)

- Cadastro e login com JWT.
- Criação de pedido de viagem com:
  - ID técnico (UUID)
  - código de referência (`reference_code`) para uso humano
  - nome do solicitante
  - destino
  - data de ida
  - data de volta
  - status (`solicitado`, `aprovado`, `cancelado`)
- Consulta de pedido por ID técnico.
- Listagem de pedidos com filtros por:
  - status
  - destino
  - período de criação (`created_from`, `created_to`)
  - período de viagem (`travel_from`, `travel_to`)
- Atualização de status para `aprovado` ou `cancelado`.
- Regra de negócio: não permite cancelar pedido já aprovado.
- Regra de autorização:
  - usuário comum vê apenas os próprios pedidos
  - somente o administrador altera status
  - o administrador não pode alterar o status de pedido criado por ele mesmo
- Notificação (canal `database`) quando o pedido é aprovado ou cancelado.
- Publicação de eventos de domínio no broker:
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
- Dashboard com listagem tabular de pedidos.
- Filtros por status, destino, período do pedido e período da viagem.
- Formulário de criação de pedido com origem, destino e período da viagem.
- Sugestão de locais em origem e destino com lista controlada para evitar valores inválidos.
- Atualização automática da listagem por polling leve.
- Atualização de status direto na tabela, apenas para administradores e respeitando as regras de negócio, com ações por ícone.
- Modal detalhado ao clicar na linha do pedido.
- Exibição condicional do solicitante apenas para administradores.
- Feedback visual de sucesso e erro com auto-hide e loading spinner.

## Como Executar com Docker

Na raiz do projeto, execute:

```bash
docker compose up --build
```

Após a subida dos containers, os acessos principais são:
- Front-end: http://localhost:15173
- API: http://localhost:18000

Para uma reinicialização limpa do ambiente local, incluindo banco e filas, você pode usar:

```bash
docker compose down -v
docker compose up --build
```

Serviços adicionais:
- Worker de fila (`travel_queue`) para processar listeners assíncronos.
- Banco PostgreSQL dedicado (`travel_db`) para o serviço.
- Broker RabbitMQ (`travel_broker`) para eventos de domínio.
- Consumidor básico de eventos (`travel_broker_consumer`).

### Observações de Inicialização

No container do back-end, o comando de startup:
1. Cria `.env` se não existir.
2. Instala dependências (`composer install`).
3. Gera `APP_KEY` e `JWT_SECRET`.
4. Executa migrações no PostgreSQL dedicado.
5. Executa o seeder padrão automaticamente.
6. Sobe o servidor Laravel em `0.0.0.0:8000`.

## Dados de Usuário para Teste

Usuários criados automaticamente na inicialização pelo seeder padrão:
- Administrador:
  - email: `admin@empresa.com`
  - senha: `password`
- Solicitante:
  - email: `user@empresa.com`
  - senha: `password`
- Solicitante 2:
  - email: `user2@empresa.com`
  - senha: `password`

Se precisar reaplicar manualmente os dados de teste:

```bash
docker compose exec travel_api php artisan db:seed --force
```

Credenciais para validação rápida de perfis:
- Administrador: `admin@empresa.com` / `password`
- Solicitante 1: `user@empresa.com` / `password`
- Solicitante 2: `user2@empresa.com` / `password`

## Variáveis de Ambiente

### Back-end (`travel-api/.env`)

Base principal:
- `APP_ENV=local`
- `APP_URL=http://localhost`
- `DB_CONNECTION=pgsql` (no Docker Compose)
- `JWT_SECRET=<gerado automaticamente no startup>`
- `DB_HOST=travel_db`
- `RABBITMQ_HOST=travel_broker`

Configuracao operacional de resiliencia:
- `HTTP_CLIENT_TIMEOUT_SECONDS`
- `HTTP_CLIENT_CONNECT_TIMEOUT_SECONDS`
- `HTTP_CLIENT_RETRIES`
- `HTTP_CLIENT_RETRY_SLEEP_MS`
- `HTTP_CIRCUIT_FAILURE_THRESHOLD`
- `HTTP_CIRCUIT_COOLDOWN_SECONDS`

Arquivo de exemplo: `travel-api/.env.example`.

### Front-end

- `VITE_API_URL` (opcional): URL base da API (por padrão, usa `/api`).
- `VITE_PROXY_TARGET` (usado no compose): alvo do proxy de desenvolvimento (`http://travel_api:8000`).

## Endpoints Principais

Base URL: `http://localhost:18000/api`

Autenticação:
- `POST /auth/register`
- `POST /auth/login`
- `GET /auth/me` (Bearer token)
- `POST /auth/logout` (Bearer token)

Pedidos de viagem:
- `GET /travel-orders`
- `POST /travel-orders`
- `GET /travel-orders/{id}`
- `PATCH /travel-orders/{id}/status`

Observação:
- o campo `id` continua sendo o identificador técnico (UUID)
- o campo `reference_code` é o identificador curto para uso humano na interface e no atendimento

Notificações:
- `GET /notifications`

Versionamento v1:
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

Eventos de domínio publicados no broker (fase 2):
- `travel_order_requested`
- `travel_order_approved`
- `travel_order_canceled`

Comando do consumidor local de broker:
- `php artisan broker:consume`

Painel local do RabbitMQ:
- `http://localhost:15672` (usuário `guest`, senha `guest`)

## Diferenciais da Implementação

- separação de responsabilidades entre camada de aplicação, domínio e infraestrutura no back-end
- uso de PostgreSQL dedicado em vez de banco embarcado de desenvolvimento
- worker de fila e consumidor de broker em serviços separados no Docker Compose
- suporte simultâneo a identificador técnico (UUID) e identificador humano (`reference_code`)
- interface com ações condicionais por perfil e detalhamento em modal
- validação de origem e destino com sugestão assistida no formulário

## Documentação Swagger

- URL da interface: `http://localhost:18000/docs`
- Arquivo OpenAPI JSON: `http://localhost:18000/docs/openapi.json`

Para regenerar manualmente a documentação:

```bash
docker compose exec travel_api php artisan docs:generate
```

Política de compatibilidade de contrato:
- `travel-api/docs/API_CONTRACT_POLICY.md`

## Como Rodar Testes do Back-end

```bash
docker compose exec travel_api php artisan test
```

Se quiser executar apenas o conjunto de testes com cobertura para SonarQube, use o comando da seção abaixo.

## Análise com SonarQube Local

O back-end foi preparado para publicar análise em um SonarQube local na URL `http://localhost:9000`.

1. Gere os relatórios que o SonarQube usa:

```bash
docker compose exec travel_api composer test:sonar
```

2. Gere um token no seu SonarQube local.

3. Envie a análise usando o scanner em container:

```bash
cd travel-api
docker run --rm --network host \
  -e SONAR_HOST_URL=http://127.0.0.1:9000 \
  -e SONAR_TOKEN=seu_token_aqui \
  -v "$(pwd):/usr/src" \
  sonarsource/sonar-scanner-cli
```

Observações:
- Em Linux, `--network host` permite que o scanner em container alcance o SonarQube local em `127.0.0.1:9000`.
- A configuração do projeto está em `travel-api/sonar-project.properties`.
- Os relatórios gerados ficam em `travel-api/build/logs`.

Cobertura implementada nas funcionalidades principais:
- autenticação (cadastro e login)
- listagem escopada por usuário
- criação de pedido
- restrição de atualização por não administrador
- restrição de administrador no próprio pedido
- notificação em aprovação
- bloqueio de cancelamento após aprovação
- publicação do evento `travel_order_requested` validada em teste de integração com broker

## Decisões Técnicas

- JWT via `tymon/jwt-auth`.
- Banco PostgreSQL dedicado para operação do serviço.
- Notificações no banco (`notifications`) para rastreabilidade.
- `reference_code` como identificador curto para interação humana, mantendo UUID como identificador técnico.
- Eventos de domínio publicados em RabbitMQ via camada de infraestrutura.
- Front-end em Vue 3 com Composition API, Axios e Vue Router.

## Resumo do Fluxo

1. O usuário autentica com JWT.
2. Cria um pedido informando origem, destino e período da viagem.
3. O pedido nasce com status `solicitado` e recebe um código curto de referência.
4. O administrador visualiza os pedidos, consulta os detalhes e aprova ou cancela quando permitido.
5. A aplicação registra notificações no banco e publica eventos de domínio no RabbitMQ.

## Melhorias Futuras

- Endpoints de refresh token e revogação mais granular.
- Paginação na listagem de pedidos.
- Tela dedicada de notificações com opção de marcar como lida.
- Testes de integração no front-end (Vitest/Cypress).
