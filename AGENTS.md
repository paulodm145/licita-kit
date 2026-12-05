# Instruções do repositório

Os arquivos `AGENTS.md` e `CLAUDE.md` devem permanecer idênticos. Qualquer mudança nas instruções
precisa ser aplicada aos dois arquivos no mesmo commit.

## Projeto

licita-kit é um produto para empresas que participam de licitações públicas. A partir do CNPJ,
ele busca o cadastro da empresa, avalia o porte, lê o edital, monta a lista de documentos de
habilitação, confere a validade das certidões do cofre e ajuda a montar as planilhas de lote
com exportação em PDF, XLSX e CSV.

Começa como ferramenta interna e foi desenhado para virar SaaS multi-tenant. Cada tenant usa a
própria chave de IA (BYOK): o produto nunca paga a IA do cliente.

O projeto nasceu do [laravel-rag](https://github.com/paulodm145/laravel-rag), que continua
congelado como código dos artigos do [paulorb.dev](https://paulorb.dev). As decisões completas
ficam em [docs/architecture.md](docs/architecture.md) e as fases em [docs/roadmap.md](docs/roadmap.md).

## Prioridades

1. Isolamento entre tenants: nenhum dado, arquivo, cache, job ou chave de IA pode vazar de um
   tenant para outro. Na dúvida, filtrar por `tenant_id` explicitamente.
2. Correção: evitar perda silenciosa de dados, páginas incorretas, valores ou datas errados em
   certidões e planilhas. O usuário toma decisões com base nesses números.
3. Segurança: validar uploads, limitar tamanho, usar o disco privado, criptografar credenciais,
   não expor exceções internas e não versionar PDFs, credenciais ou dados processados.
4. Baixo custo e manutenção simples: preferir o que Laravel, PostgreSQL e Redis já resolvem antes
   de adicionar serviço ou dependência.
5. Consistência: comandos, README, `docs/` e implementação descrevem o mesmo fluxo.

## Arquitetura

Monólito modular em Laravel. Cada módulo fica em `app/Modules/<Nome>` e só se comunica com outro
por eventos ou pela interface pública (classes em `Actions/` ou `Contracts/`). **Um módulo nunca
consulta a tabela de outro módulo diretamente.**

| Módulo | Responsabilidade |
| --- | --- |
| `Tenancy` | Tenant, identificação pelo usuário logado, autenticação |
| `Ai` | Credenciais BYOK, resolução do provedor por tenant, log de uso |
| `Company` | Empresas do tenant, consulta de CNPJ, porte, CNAEs, QSA |
| `Edital` | Ingestão, embeddings, agentes, checklist de habilitação |
| `Pdf` | Cliente do `pdf-service` e DTOs (`PageAnalysis`, `PageInfo`) |
| `Vault` (Fase 2) | Cofre de certidões e documentos com validade |
| `Pricing` (Fase 4) | Lotes, itens, planilha e exportação |
| `Insight` (Fase 5) | Faixa de lance, exequibilidade, pontos de atenção e recursos |

Serviços auxiliares: `pdf-service` em Python (FastAPI) para tabelas, OCR e merge de PDF, acessível
só pela rede interna, sem acesso ao banco.

## Decisões técnicas

- PHP 8.3, Laravel 13, Laravel AI SDK, PostgreSQL 17 com pgvector, Redis.
- Multi-tenancy próprio em **single database**, no módulo `Tenancy`. O tenant é identificado pelo
  usuário autenticado (middleware `tenant`, depois do `auth`), não por domínio.
- Toda tabela do tenant tem `tenant_id` e o model usa o trait `BelongsToTenant`. Sem tenant ativo,
  consultas não devolvem nada e gravações lançam `MissingTenantException` (fail-closed).
- Fora de requisições (comandos, agendador), use `CurrentTenant::run($tenant, ...)`. Comandos de
  sistema que precisam de todos os tenants removem o escopo com `withoutGlobalScope(TenantScope::class)`.
- Jobs carregam o tenant de quem os despachou e rodam nesse tenant. Dentro de `run()`, despache
  com um bloco `function () { ... }`, não arrow fn: `PendingDispatch` só enfileira no destrutor.
- `User` não usa `BelongsToTenant`: o login acontece antes do tenant ser definido.
- BYOK: `ai_credentials.api_key` usa o cast `encrypted`. O provedor é registrado com nome próprio
  por tenant (`tenant_{id}_{provider}`) e passado em `prompt(provider:)` e `generate(provider:)`.
  Nunca sobrescrever `ai.providers.openai` em tempo de execução.
- Embeddings com 1536 dimensões (`vector(1536)`) enquanto houver um único modelo suportado.
- Extração por `pdftotext -layout`; o form feed identifica as páginas.
- Trabalho pesado (ingestão, OCR, análise, exportação) roda em fila Redis, com filas separadas.
- React montado pelo Vite em um Blade, sem Inertia. Requisições Axios em hooks próprios.
- CSS escrito à mão, sem framework visual.
- Hospedagem em VPS com Docker Compose.

## Convenções

- Nomes de arquivos, classes, funções e variáveis em inglês.
- Comentários e mensagens ao usuário em português.
- Endpoints paginados usam `skip` e `take`, não `page`.
- Índices únicos de tabelas do tenant incluem `tenant_id`, por exemplo `unique(['tenant_id', 'cnpj'])`.
- Regras `unique` e `exists` de validação recebem o filtro de `tenant_id` explicitamente.
- Consultas com `DB::` ou SQL cru filtram `tenant_id` à mão: o escopo global só vale para Eloquent.
- Arquivos do tenant ficam em `tenants/{tenant_id}/...` no disco privado. Caminhos absolutos são
  obtidos com `Storage::disk('local')->path()`.
- Migrations usam o Blueprint quando houver método equivalente. SQL cru só para o que o Blueprint
  não cobre, como a coluna gerada `tsvector`.
- O campo `embedding` permanece em `$hidden` no `DocumentChunk`.
- Não usar o atributo `Temperature` nos agentes.
- Evitar dependências novas quando Laravel, PostgreSQL ou APIs do navegador resolverem bem.

## Commits e Git

- Todo commit é **semântico** (Conventional Commits): `feat:`, `fix:`, `docs:`, `refactor:`,
  `test:`, `chore:` ou `build:`.
- Todo commit é **atômico**: uma mudança coerente, fácil de revisar e reverter.
- Mensagem curta, no imperativo, explicando o resultado. Exemplo:
  `feat: scope documents to the current tenant`.
- Antes de commitar, revisar `git diff --staged` e confirmar que não há `.env`, PDFs, uploads,
  logs, dependências instaladas ou artefatos de build.
- Não reescrever histórico compartilhado nem usar push forçado sem autorização explícita.
- Pull requests explicam objetivo, mudanças e validações executadas.

## Verificação

```bash
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint --test
docker compose exec app npm run build
```

Os testes rodam em PostgreSQL (banco `licita_test`), porque dependem de pgvector e do escopo de
tenancy. Todo recurso novo com dados do tenant ganha um caso no teste de isolamento.

Chamadas reais à IA custam dinheiro do tenant. Nos testes, usar os fakes do Laravel AI SDK.

## Arquivos principais

```text
app/Modules/Tenancy/
app/Modules/Ai/
app/Modules/Company/
app/Modules/Edital/
app/Modules/Pdf/
pdf-service/
docs/architecture.md
docs/roadmap.md
tests/Feature/
```
