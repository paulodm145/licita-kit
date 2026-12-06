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

## Rodando localmente

Tudo roda em Docker: você não precisa de PHP, Composer, Node, PostgreSQL ou Python instalados na
máquina.

### 1. Pré-requisitos

- **Docker** com o plugin **Docker Compose v2** (`docker compose version` precisa funcionar).
  No Windows, use o Docker Desktop com WSL 2 e clone o projeto **dentro** do Linux do WSL
  (por exemplo em `~/projetos`), não em `C:\`: o acesso a arquivos fica muito mais rápido.
- **Git**.
- Cerca de 6 GB livres em disco para as imagens.
- Portas livres no host: **8000** (aplicação), **5173** (Vite) e **5434** (PostgreSQL, para
  clientes gráficos). Se alguma estiver ocupada, veja [Problemas comuns](#problemas-comuns).
- Para analisar editais: uma chave de API da OpenAI. Ela é cadastrada no sistema, não no `.env`.

### 2. Clonar

```bash
git clone git@github.com:paulodm145/licita-kit.git
cd licita-kit
```

### 3. Subir o ambiente

Escolha um dos dois caminhos.

**Caminho A: tudo de uma vez (recomendado na primeira vez)**

```bash
./bootstrap.sh
```

O script faz as perguntas no começo (organização, e-mail, chave da OpenAI, push no celular e
palavras-chave do radar) e depois roda sozinho: sobe os containers, instala as dependências, roda
as migrations, cria a organização e o seu usuário, salva a chave de IA, ativa o push e cria a
primeira busca do radar. No final ele mostra o endereço, o login e a **senha temporária** (anote,
ela não aparece de novo). Ele roda uma vez só; para repetir use `./bootstrap.sh --force`.

**Caminho B: passo a passo**

```bash
./setup.sh
```

O `setup.sh` cria o `.env`, constrói as imagens, sobe PostgreSQL e Redis, garante o banco de
testes, instala as dependências PHP e JavaScript, gera a `APP_KEY`, roda as migrations e sobe
todos os serviços. Pode ser executado de novo sempre que quiser.

| Opção | Efeito |
| --- | --- |
| `--update-deps` | Fixa a plataforma do Composer em PHP 8.3 e roda `composer update` |
| `--test` | Roda os testes e o Pint no final |

Depois crie seus dados iniciais (cada comando roda dentro do container `app`):

```bash
# Organização e primeiro usuário (mostra uma senha temporária)
docker compose exec app php artisan tenant:create "PRB Eventos" voce@exemplo.com

# Chave de IA da organização (pedida sem aparecer no terminal)
docker compose exec app php artisan ai:set-key --user=voce@exemplo.com

# Alertas no celular pelo app ntfy (também aceita telegram ou mail)
docker compose exec app php artisan notify:link voce@exemplo.com ntfy

# Busca de editais no PNCP: arbitragem no ES, às 8h e às 14h em dias úteis
docker compose exec app php artisan radar:add voce@exemplo.com "Arbitragem ES" \
  --keyword=arbitragem --keyword="árbitros" --uf=ES --schedule="0 8,14 * * 1-5"
```

> **Primeira execução e o `composer.lock`.** O lock herdado do projeto original foi gerado em
> PHP 8.4. Se o `composer install` reclamar da versão do PHP, rode `./setup.sh --update-deps`
> (o `bootstrap.sh` faz isso sozinho) e faça o commit do `composer.json` e do `composer.lock`.

### 4. Acessar

| O quê | Onde |
| --- | --- |
| Aplicação | [http://localhost:8000](http://localhost:8000) (redireciona para o login) |
| Vite (recarga automática do React) | `docker compose exec app npm run dev -- --host 0.0.0.0` |
| PostgreSQL (DBeaver, TablePlus, pgAdmin) | `127.0.0.1:5434`, usuário `licita`, senha `secret`, bancos `licita` e `licita_test` |
| Logs da aplicação | `storage/logs/laravel.log` ou `docker compose logs -f app` |
| E-mails enviados | No ambiente local vão para o log (`MAIL_MAILER=log`) |

Sem o Vite rodando, a página usa os arquivos de `public/build`. Gere com
`docker compose exec app npm run build` se a tela aparecer sem estilo ou sem script.

### 5. O que está rodando

| Serviço | Para quê | Porta no host |
| --- | --- | --- |
| `app` | Laravel (`artisan serve`) e Node para o Vite | 8000 e 5173 |
| `worker` | Fila Redis: análises de IA (`ai`), tarefas gerais (`default`) e OCR (`ocr`) | não |
| `scheduler` | Agendador do Laravel: dispara o radar de editais a cada 5 minutos | não |
| `pdf-service` | Python/FastAPI: classifica páginas de PDF (texto, escaneada, em branco) | não |
| `db` | PostgreSQL 17 com pgvector | 5434 |
| `redis` | Fila, cache e locks | não |

O código é montado como volume: o que você edita no projeto vale na hora no `app`. O `worker`
mantém o código em memória, então depois de mudar jobs, notificações ou o radar rode
`docker compose restart worker`.

### 6. Testando o sistema de ponta a ponta

1. Entre em [http://localhost:8000/login](http://localhost:8000/login) com o usuário criado.
2. Envie um edital em PDF na tela inicial. A ingestão e a análise usam a **chave de IA da
   organização** e custam alguns centavos por edital.
3. Rode o radar na hora, sem esperar a agenda:
   `docker compose exec app php artisan radar:run 1`
   (a API do PNCP é pública e funciona do seu computador).
4. Mande um alerta de teste para os seus canais:
   `docker compose exec app php artisan notify:test voce@exemplo.com`
   No celular, instale o app **ntfy** e assine o tópico mostrado pelo `notify:link`.

Os endpoints JSON (`/radar/searches`, `/radar/matches`, `/notification-routes`,
`/ai-credentials`, `/insight/bid-range`, `/insight/deadlines` e
`/insight/editais/{id}/risk-analysis`) usam a sessão do login e proteção CSRF: são feitos para a
interface. Para testar à mão, prefira os comandos `artisan` acima.

### 7. Comandos úteis

| Comando | Para quê |
| --- | --- |
| `docker compose ps` | Ver o estado dos containers |
| `docker compose logs -f app worker scheduler` | Acompanhar os logs |
| `docker compose exec app php artisan tinker` | Console interativo do Laravel |
| `docker compose exec app php artisan migrate:fresh` | Recriar o banco do zero (apaga tudo) |
| `docker compose exec app php artisan route:list` | Listar as rotas |
| `docker compose exec app php artisan schedule:list` | Ver as tarefas agendadas |
| `docker compose exec app php artisan radar:dispatch-due` | Enfileirar agora as buscas vencidas |
| `docker compose exec app php artisan list edital` | Comandos de ingestão, busca e análise de editais pelo terminal (use `--user=email`) |
| `docker compose restart worker` | Recarregar o worker depois de mudar código de jobs |
| `docker compose build --no-cache` | Reconstruir as imagens (depois de mudar Dockerfiles) |
| `docker compose down` | Parar tudo (mantém o banco) |
| `docker compose down -v` | Parar e **apagar** o banco e os volumes |

### 8. Variáveis de ambiente que importam

O `.env` local vem pronto do `.env.example`. Você só mexe nele para os alertas por Telegram ou
e-mail.

| Variável | Uso |
| --- | --- |
| `DB_*`, `REDIS_HOST` | Já apontam para os containers `db` e `redis` |
| `QUEUE_CONNECTION=redis` | Jobs vão para o `worker`. Use `sync` para depurar um job na própria requisição |
| `PDF_SERVICE_URL` | Endereço interno do `pdf-service` |
| `NTFY_URL`, `NTFY_TOKEN` | Servidor do push. O padrão (ntfy.sh) funciona sem conta |
| `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET` | Bot do Telegram. O webhook exige um endereço HTTPS público, então localmente só funciona com um túnel (ngrok, Cloudflare Tunnel) |
| `MAIL_*` | Local: `log`. Para testar e-mail de verdade, aponte para um SMTP |
| `RADAR_MIN_INTERVAL_MINUTES` | Menor intervalo entre execuções de uma busca (padrão 60) |

Não existe `OPENAI_API_KEY` no `.env`: cada organização cadastra a própria chave (BYOK), e ela é
guardada criptografada com a `APP_KEY`.

### 9. Testes e qualidade

```bash
# Laravel (PHPUnit no banco licita_test, com fakes de IA e HTTP: nada chama serviço real)
docker compose exec app php artisan test

# Estilo de código (PSR-12 via Pint)
docker compose exec app vendor/bin/pint --test

# Build do front-end
docker compose exec app npm run build

# pdf-service (pytest)
docker compose run --rm --user root -v "$PWD/pdf-service:/srv" pdf-service \
  sh -c "pip install -q -r requirements-dev.txt && python -m pytest"
```

Ou tudo de uma vez no fim do setup: `./setup.sh --test`.

### Problemas comuns

- **`composer install` falha citando a versão do PHP:** rode `./setup.sh --update-deps` e faça o
  commit do lock gerado.
- **Porta 8000, 5173 ou 5434 ocupada:** troque o lado esquerdo do mapeamento em
  `docker-compose.yml` (por exemplo `"8080:8000"`) e ajuste o `APP_URL` no `.env`.
- **Erro na migration `add_tenant_id_to_documents_tables`:** o banco tem editais antigos, sem
  organização. Rode `docker compose exec app php artisan migrate:fresh`.
- **Banco `licita_test` não existe:** o script de criação só roda na primeira vez que o volume do
  Postgres é criado. Rode `./setup.sh` de novo, que ele cria o banco.
- **"Cadastre a chave de IA da sua organização":** rode
  `docker compose exec app php artisan ai:set-key --user=voce@exemplo.com`.
- **Alerta não chegou:** confira `docker compose logs worker`, os canais com `notify:test` e se o
  app ntfy assinou exatamente o tópico mostrado.
- **Radar não traz nada:** rode `radar:run` e veja o campo `last_error` da busca. Busca sem
  resultado pode ser filtro estreito demais: tente menos palavras-chave ou mais UFs.
- **Página sem estilo:** rode `npm run build` ou deixe o `npm run dev` ligado.

## Estrutura do projeto

```text
app/Modules/
├── Tenancy/        organização, login, escopo por tenant, fila por tenant
├── Ai/             chave de IA por organização (BYOK) e TenantAi
├── Notifications/  alertas por e-mail, Telegram e ntfy
├── Radar/          buscas salvas no PNCP com agenda
├── Edital/         ingestão do PDF, trechos com item e página, agentes
├── Insight/        faixa de lance, prazos e pontos de atenção verificados
└── Pdf/            cliente do pdf-service
pdf-service/        serviço Python (FastAPI)
docker/             imagens de desenvolvimento e produção
docs/               arquitetura, roadmap, deploy e especificações
setup.sh            ambiente de desenvolvimento (idempotente)
bootstrap.sh        primeira instalação completa, de uma vez só
deploy.sh           produção no VPS
```

As regras do repositório (convenções, commits semânticos e atômicos, isolamento entre tenants)
estão no [CLAUDE.md](CLAUDE.md), que é idêntico ao `AGENTS.md`.

## Produção

Deploy em VPS com Docker. O caminho curto é `./bootstrap.sh --production`; o passo a passo e o
uso do `deploy.sh` estão em [docs/deploy.md](docs/deploy.md).

## Origem

O projeto começou a partir do [laravel-rag](https://github.com/paulodm145/laravel-rag), código
de uma série de artigos sobre RAG com Laravel publicada no [paulorb.dev](https://paulorb.dev).

## Licença

Proprietária. Todos os direitos reservados.
