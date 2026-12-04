# licita-kit

Ferramenta para empresas que participam de licitações públicas: do CNPJ à proposta pronta.

- busca o cadastro da empresa pelo CNPJ e avalia o porte;
- lê o edital e monta a lista de documentos de habilitação, com trecho e página de origem;
- confere a validade das certidões guardadas no cofre na data da sessão;
- extrai lotes e itens e ajuda a montar a planilha da proposta;
- exporta proposta e pacote de habilitação em PDF, XLSX e CSV.

Multi-tenant e BYOK: cada cliente usa a própria chave de IA.

> A análise é um apoio. Ela não substitui a leitura integral do edital nem a conferência das
> cláusulas citadas.

## Stack

| Camada | Tecnologia |
| --- | --- |
| Backend | PHP 8.4, Laravel 13, Laravel AI SDK |
| Multi-tenancy | stancl/tenancy 3.x, single database |
| Banco | PostgreSQL 17 com pgvector |
| Fila e cache | Redis |
| PDF | Poppler (`pdftotext`) e `pdf-service` em Python |
| Front-end | React 19, Axios e Vite |
| Ambiente | Docker Compose |

Detalhes e motivos de cada escolha: [docs/architecture.md](docs/architecture.md).
Fases do projeto: [docs/roadmap.md](docs/roadmap.md).

## Ambiente de desenvolvimento

```bash
git clone git@github.com:paulodm145/licita-kit.git
cd licita-kit
cp .env.example .env

docker compose build
docker compose run --rm app composer install
docker compose run --rm app npm ci
docker compose up -d

docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app npm run dev -- --host 0.0.0.0
```

Aplicação em [http://localhost:8000](http://localhost:8000).

A chave de IA não fica no `.env`: cada tenant cadastra a sua dentro do sistema.

## Testes

```bash
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint --test
```

Os testes rodam no banco `licita_test` do PostgreSQL do Compose.

## Origem

O projeto começou a partir do [laravel-rag](https://github.com/paulodm145/laravel-rag), código
de uma série de artigos sobre RAG com Laravel publicada no [paulorb.dev](https://paulorb.dev).

## Licença

Proprietária. Todos os direitos reservados.
