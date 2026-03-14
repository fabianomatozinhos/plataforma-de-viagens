# Politica de Compatibilidade de Contrato (API)

## Objetivo
Garantir evolucao backward-compatible da API versionada em `/api/v1`.

## Regras
1. Nao remover endpoints existentes em uma mesma versao.
2. Nao remover campos de resposta ja publicados.
3. Nao alterar tipo de campo de forma incompativel.
4. Novos campos de resposta devem ser opcionais por padrao.
5. Mudancas breaking exigem nova versao de API (ex.: `/api/v2`).
6. Toda mudanca de contrato deve atualizar OpenAPI antes do merge.

## Checklist de Merge
1. `php artisan docs:generate` executado.
2. Rotas legadas e `/api/v1` continuam funcionais.
3. Testes de feature da API passaram.
4. Mudanca de contrato documentada no PR.
