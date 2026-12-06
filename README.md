# licita-kit

Ferramenta para empresas que participam de licitações públicas: do CNPJ à proposta pronta.

- busca o cadastro da empresa pelo CNPJ e avalia o porte;
- lê o edital e monta a lista de documentos de habilitação, com trecho e página de origem;
- confere a validade das certidões guardadas no cofre na data da sessão;
- extrai lotes e itens e ajuda a montar a planilha da proposta;
- exporta proposta e pacote de habilitação em PDF, XLSX e CSV;
- vigia o PNCP com buscas programadas e avisa de editais novos por e-mail, Telegram ou push;
- calcula a faixa de lance segura e os prazos de impugnação e recurso em dias úteis;
- aponta os pontos de atenção do edital, com o trecho, o item e a página conferidos no texto.

Multi-tenant e BYOK: cada cliente usa a própria chave de IA.

> A análise é um apoio. Ela não substitui a leitura integral do edital nem a conferência das
> cláusulas citadas.

## Stack

| Camada | Tecnologia |
| --- | --- |
| Backend | PHP 8.3, Laravel 13, Laravel AI SDK |
| Multi-tenancy | Camada própria, single database |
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

## Instalação em um comando

```bash
./bootstrap.sh                # no seu computador
./bootstrap.sh --production   # no VPS (Ubuntu 24.04)
```

O `bootstrap.sh` faz as perguntas no começo (organização, e-mail, chave de IA, push e radar) e
depois roda sozinho: sobe o ambiente, cria a organização e o seu usuário, salva a chave de IA,
ativa o push no celular e cria a primeira busca do radar. Em produção também prepara o servidor
(se o Docker ainda não estiver instalado), gera os segredos, configura o Telegram e agenda o
backup. Ele roda uma vez só: na segunda execução apenas avisa, a menos que receba `--force`.
Variáveis `LK_*` permitem rodar sem perguntas (veja `./bootstrap.sh --help`).

## Primeiros passos (manual)

Se preferir fazer cada etapa, depois do `./setup.sh`, dentro do container (`docker compose exec app ...`):

```bash
# Organização e primeiro usuário (mostra uma senha temporária)
php artisan tenant:create "PRB Eventos" voce@exemplo.com

# Chave de IA da organização (pedida sem eco no terminal)
php artisan ai:set-key --user=voce@exemplo.com

# Alertas no celular: push pelo app ntfy (ou telegram, ou mail)
php artisan notify:link voce@exemplo.com ntfy
php artisan notify:test voce@exemplo.com

# Busca de editais: arbitragem no ES, às 8h e às 14h em dias úteis
php artisan radar:add voce@exemplo.com "Arbitragem ES" \
  --keyword=arbitragem --keyword="árbitros" --uf=ES --schedule="0 8,14 * * 1-5"
php artisan radar:run 1
```

Endpoints JSON (com login): `/radar/searches`, `/radar/matches`, `/notification-routes`,
`/ai-credentials`, `/insight/bid-range`, `/insight/deadlines` e
`/insight/editais/{id}/risk-analysis`.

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
