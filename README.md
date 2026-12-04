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
| Backend | PHP 8.3, Laravel 13, Laravel AI SDK |
| Multi-tenancy | stancl/tenancy 3.x, single database |
| Banco | PostgreSQL 17 com pgvector |
| Fila e cache | Redis |
| PDF | Poppler (`pdftotext`) e `pdf-service` em Python |
| Front-end | React 19, Axios e Vite |
| Ambiente | Docker Compose |

Detalhes e motivos de cada escolha: [docs/architecture.md](docs/architecture.md).
Fases do projeto: [docs/roadmap.md](docs/roadmap.md).

## Ambiente de desenvolvimento

Pré-requisito: Docker com o plugin Docker Compose.

```bash
git clone git@github.com:paulodm145/licita-kit.git
cd licita-kit
./setup.sh
```

O script cria o `.env`, constrói as imagens, sobe PostgreSQL e Redis, garante o banco
`licita_test`, instala as dependências, gera a `APP_KEY`, roda as migrations e sobe todos os
serviços. Pode ser executado de novo sem problema.

| Opção | Efeito |
| --- | --- |
| `--update-deps` | Fixa a plataforma do Composer em PHP 8.3 e roda `composer update` |
| `--test` | Roda os testes e o Pint no final |

Aplicação em [http://localhost:8000](http://localhost:8000). Para o Vite com recarga automática:

```bash
docker compose exec app npm run dev -- --host 0.0.0.0
```

A chave de IA não fica no `.env`: cada tenant cadastra a sua dentro do sistema.

## Produção

Deploy em VPS com Docker pelo `deploy.sh`. Passo a passo em [docs/deploy.md](docs/deploy.md).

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
