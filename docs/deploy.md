# Deploy em VPS

Guia para colocar o licita-kit em produção num VPS com Docker. Tudo passa pelo `deploy.sh`,
na raiz do repositório.

## O que sobe

| Serviço | Função | Porta pública |
| --- | --- | --- |
| `web` | Caddy: HTTPS automático, arquivos estáticos e repasse ao PHP | 80 e 443 |
| `app` | PHP-FPM 8.3 com o Laravel | não |
| `worker` | Filas `ai`, `default` e `ocr` | não |
| `scheduler` | Tarefas agendadas do Laravel | não |
| `pdf-service` | Python: páginas, tabelas e OCR | não |
| `db` | PostgreSQL 17 com pgvector | não |
| `redis` | Fila, cache e sessão, com senha | não |

Arquivos de configuração: `docker-compose.prod.yml`, `docker/production/` e
`.env.production.example`.

## Antes de começar

- VPS com Ubuntu 24.04, 2 vCPU e 4 GB de RAM no mínimo (4 vCPU e 8 GB é o ideal).
- Um domínio ou subdomínio com registro **A** apontando para o IP do VPS. O Caddy só consegue
  emitir o certificado HTTPS depois que o DNS propagar.
- Acesso SSH com chave.

## 1. Preparar o servidor (uma vez)

Como root, num servidor novo:

```bash
git clone https://github.com/paulodm145/licita-kit.git /tmp/licita-kit
sudo /tmp/licita-kit/deploy.sh server-setup --user deploy
```

O comando atualiza o sistema, instala o Docker do repositório oficial, ativa o firewall (só
SSH, 80 e 443), o fail2ban e as atualizações automáticas de segurança, cria 2 GB de swap,
configura a rotação de logs do Docker e cria o usuário `deploy` no grupo `docker`, com as
chaves SSH do root.

## 2. Primeira instalação

Entre como `deploy`:

```bash
git clone https://github.com/paulodm145/licita-kit.git ~/licita-kit
cd ~/licita-kit
./deploy.sh init        # cria o .env e para
nano .env               # preencha APP_URL e DOMAIN
./deploy.sh init        # gera segredos, constrói, migra e sobe
./deploy.sh install-cron
```

O `init` gera `APP_KEY`, `DB_PASSWORD` e `REDIS_PASSWORD` quando estão vazios.

> **Guarde uma cópia do `.env` fora do servidor.** A `APP_KEY` decifra as chaves de IA dos
> clientes. Se ela se perder, todas as credenciais cadastradas viram lixo.

## 3. Atualizar

```bash
./deploy.sh deploy
```

O comando faz `git pull --ff-only`, reconstrói as imagens, roda as migrations, recria os
containers e confere `https://DOMAIN/up`. Para reconstruir sem puxar código, use
`./deploy.sh deploy --no-pull`.

## Backup e restauração

```bash
./deploy.sh backup                      # manual
./deploy.sh restore 20261204-031700     # pede confirmação
```

Cada backup gera três arquivos em `BACKUP_DIR` (padrão `./backups`): o dump do banco, um
`.tar.gz` dos arquivos enviados (editais e cofre) e uma cópia do `.env`. O `install-cron`
agenda o backup diário às 03:17, e arquivos mais antigos que `BACKUP_KEEP_DAYS` são removidos.

Backup só no próprio VPS não protege contra a perda do servidor. Copie a pasta para fora
(rclone para um bucket S3 compatível, rsync para outra máquina) e teste uma restauração antes de
colocar dados de clientes.

## Dia a dia

| Comando | Para quê |
| --- | --- |
| `./deploy.sh status` | Containers e saúde da aplicação |
| `./deploy.sh logs` | Logs de todos os serviços |
| `./deploy.sh logs worker` | Logs de um serviço |
| `./deploy.sh artisan migrate:status` | Qualquer comando artisan |
| `./deploy.sh shell` | Shell no container app |
| `./deploy.sh down` / `up` | Derruba ou sobe a stack |

## Problemas comuns

- **Certificado não emitido:** confira o DNS (`dig +short SEU_DOMINIO`) e se as portas 80 e
  443 estão livres. Veja `./deploy.sh logs web`.
- **Erro 502:** o `app` não subiu. Veja `./deploy.sh logs app`. Mudanças no `.env` só valem
  depois de `./deploy.sh deploy --no-pull`, porque a configuração fica em cache.
- **Jobs parados:** veja `./deploy.sh logs worker`. O worker se recicla a cada hora, e o Docker
  o sobe de novo sozinho.
