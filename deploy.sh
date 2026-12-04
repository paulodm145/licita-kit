#!/usr/bin/env bash
#
# Ferramenta de produção do licita-kit para um VPS com Docker.
#
# Uso: ./deploy.sh <comando> [opções]
#
#   server-setup [--user NOME]   prepara um Ubuntu 24.04 novo (rodar como root)
#   init                         primeira instalação: segredos, build, migrations, sobe tudo
#   deploy [--no-pull]           atualiza o código, reconstrói, migra e reinicia
#   backup                       banco, arquivos e .env em BACKUP_DIR, com retenção
#   restore <TIMESTAMP>          restaura um backup (pede confirmação)
#   install-cron                 agenda o backup diário às 03:17
#   status                       containers e saúde da aplicação
#   logs [serviço]               acompanha os logs (todos ou de um serviço)
#   artisan <args>               executa php artisan no container app
#   shell                        abre um shell no container app
#   up | down                    sobe ou derruba a stack
#   help                         mostra esta ajuda

set -euo pipefail

cd "$(dirname "$(readlink -f "$0")")"

COMPOSE=(docker compose -f docker-compose.prod.yml)
APP_SERVICES=(app worker scheduler web pdf-service)

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }
info() { printf '    %s\n' "$1"; }
warn() { printf '\033[1;33mAviso: %s\033[0m\n' "$1" >&2; }
fail() { printf '\033[1;31mErro: %s\033[0m\n' "$1" >&2; exit 1; }

usage() { sed -n '3,19p' "$0" | sed 's/^# \{0,1\}//'; }

# ------------------------------------------------------------------ .env

env_get() {
    grep -E "^$1=" .env 2>/dev/null | tail -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'
}

env_set() {
    local key=$1 value=$2
    if grep -qE "^${key}=" .env; then
        # O delimitador | evita conflito com / e + de valores base64.
        sed -i "s|^${key}=.*|${key}=${value}|" .env
    else
        printf '%s=%s\n' "$key" "$value" >>.env
    fi
}

require_env_file() {
    [ -f .env ] || fail "Arquivo .env não encontrado. Rode ./deploy.sh init."
}

require_docker() {
    command -v docker >/dev/null || fail "Docker não encontrado. Rode ./deploy.sh server-setup como root."
    docker compose version >/dev/null 2>&1 || fail "Plugin Docker Compose não encontrado."
    docker info >/dev/null 2>&1 || fail "Sem acesso ao Docker. Use um usuário do grupo docker ou sudo."
}

wait_for_db() {
    echo -n "    aguardando o PostgreSQL"
    for _ in $(seq 1 30); do
        if "${COMPOSE[@]}" exec -T db pg_isready -U "$(env_get DB_USERNAME)" >/dev/null 2>&1; then
            echo " pronto"
            return 0
        fi
        echo -n "."
        sleep 2
    done
    echo
    fail "O PostgreSQL não respondeu. Veja: ./deploy.sh logs db"
}

health_check() {
    local domain
    domain=$(env_get DOMAIN)
    step "Verificando a aplicação em https://${domain}/up"
    for _ in $(seq 1 15); do
        if curl -fsS --max-time 5 --resolve "${domain}:443:127.0.0.1" "https://${domain}/up" >/dev/null 2>&1; then
            info "aplicação respondendo"
            return 0
        fi
        sleep 4
    done
    warn "A aplicação não respondeu em https://${domain}/up."
    warn "Confira se o DNS aponta para este servidor e veja: ./deploy.sh logs web app"
    return 1
}

# ------------------------------------------------------------------ comandos

cmd_server_setup() {
    local deploy_user=""
    while [ $# -gt 0 ]; do
        case "$1" in
            --user) deploy_user=${2:-}; shift 2 ;;
            *) fail "Opção desconhecida: $1" ;;
        esac
    done

    [ "$(id -u)" -eq 0 ] || fail "server-setup precisa rodar como root (sudo ./deploy.sh server-setup)."
    grep -q 'VERSION_ID="24.04"' /etc/os-release 2>/dev/null \
        || warn "Testado no Ubuntu 24.04. Outras versões podem precisar de ajustes."

    step "Atualizando o sistema"
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -q
    apt-get upgrade -yq
    apt-get install -yq ca-certificates curl git ufw fail2ban unattended-upgrades openssl

    step "Instalando o Docker (repositório oficial)"
    if ! command -v docker >/dev/null; then
        install -m 0755 -d /etc/apt/keyrings
        curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
        chmod a+r /etc/apt/keyrings/docker.asc
        # shellcheck disable=SC1091
        . /etc/os-release
        echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu ${VERSION_CODENAME} stable" \
            >/etc/apt/sources.list.d/docker.list
        apt-get update -q
        apt-get install -yq docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
    else
        info "Docker já instalado"
    fi
    systemctl enable --now docker

    # Logs dos containers com rotação, para não encher o disco.
    if [ ! -f /etc/docker/daemon.json ]; then
        cat >/etc/docker/daemon.json <<'JSON'
{
  "log-driver": "json-file",
  "log-opts": { "max-size": "10m", "max-file": "5" }
}
JSON
        systemctl restart docker
    fi

    step "Configurando o firewall"
    ufw default deny incoming
    ufw default allow outgoing
    ufw allow OpenSSH
    ufw allow 80/tcp
    ufw allow 443/tcp
    ufw allow 443/udp
    ufw --force enable
    info "Banco e Redis não publicam portas: ficam só na rede interna do Docker."

    step "Ativando fail2ban e atualizações automáticas de segurança"
    systemctl enable --now fail2ban
    dpkg-reconfigure -f noninteractive unattended-upgrades

    step "Swap"
    if [ "$(swapon --show --noheadings | wc -l)" -eq 0 ]; then
        fallocate -l 2G /swapfile
        chmod 600 /swapfile
        mkswap /swapfile >/dev/null
        swapon /swapfile
        grep -q '/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >>/etc/fstab
        sysctl -w vm.swappiness=10 >/dev/null
        echo 'vm.swappiness=10' >/etc/sysctl.d/99-licita.conf
        info "swap de 2 GB criado"
    else
        info "swap já existe"
    fi

    if [ -n "$deploy_user" ]; then
        step "Usuário de deploy: ${deploy_user}"
        id "$deploy_user" >/dev/null 2>&1 || adduser --disabled-password --gecos "" "$deploy_user"
        usermod -aG docker "$deploy_user"
        if [ -f /root/.ssh/authorized_keys ]; then
            install -d -m 700 -o "$deploy_user" -g "$deploy_user" "/home/${deploy_user}/.ssh"
            install -m 600 -o "$deploy_user" -g "$deploy_user" /root/.ssh/authorized_keys "/home/${deploy_user}/.ssh/authorized_keys"
            info "chaves SSH do root copiadas"
        fi
        info "entre como ${deploy_user}, clone o repositório e rode ./deploy.sh init"
    fi

    step "Servidor pronto"
    info "Recomendado: SSH só com chave (PasswordAuthentication no em /etc/ssh/sshd_config.d/),"
    info "depois de confirmar que você entra com a chave do usuário de deploy."
}

cmd_init() {
    require_docker

    step "Configurando o .env"
    if [ ! -f .env ]; then
        cp .env.production.example .env
        chmod 600 .env
        warn ".env criado. Preencha APP_URL e DOMAIN e rode ./deploy.sh init de novo."
        exit 1
    fi
    chmod 600 .env

    [ "$(env_get APP_ENV)" = "production" ] || fail "APP_ENV no .env não é production. Use o .env.production.example."
    local domain
    domain=$(env_get DOMAIN)
    if [ -z "$domain" ] || [[ "$domain" == *exemplo.com.br ]]; then
        fail "Defina DOMAIN (e APP_URL) no .env com o seu domínio."
    fi

    if [ -z "$(env_get APP_KEY)" ]; then
        env_set APP_KEY "base64:$(openssl rand -base64 32)"
        info "APP_KEY gerada. Guarde uma cópia do .env fora do servidor: sem ela as chaves de IA dos clientes não abrem."
    fi
    if [ -z "$(env_get DB_PASSWORD)" ]; then
        env_set DB_PASSWORD "$(openssl rand -hex 24)"
        info "DB_PASSWORD gerada"
    fi
    if [ -z "$(env_get REDIS_PASSWORD)" ]; then
        env_set REDIS_PASSWORD "$(openssl rand -hex 24)"
        info "REDIS_PASSWORD gerada"
    fi

    step "Construindo as imagens"
    "${COMPOSE[@]}" build

    step "Subindo banco e Redis"
    "${COMPOSE[@]}" up -d db redis
    wait_for_db

    step "Rodando as migrations"
    "${COMPOSE[@]}" run --rm app php artisan migrate --force

    step "Subindo a aplicação"
    "${COMPOSE[@]}" up -d --remove-orphans

    health_check || true

    step "Próximos passos"
    info "./deploy.sh install-cron   agenda o backup diário"
    info "./deploy.sh status         confere os containers"
}

cmd_deploy() {
    local pull=true
    [ "${1:-}" = "--no-pull" ] && pull=false

    require_docker
    require_env_file

    if [ "$pull" = true ]; then
        step "Atualizando o código"
        [ -z "$(git status --porcelain --untracked-files=no)" ] \
            || fail "Há alterações locais em arquivos versionados. Resolva antes do deploy."
        git pull --ff-only
        info "versão: $(git log -1 --format='%h %s')"
    fi

    step "Construindo as imagens"
    "${COMPOSE[@]}" build

    step "Rodando as migrations"
    "${COMPOSE[@]}" up -d db redis
    wait_for_db
    "${COMPOSE[@]}" run --rm app php artisan migrate --force

    step "Reiniciando os serviços com a nova versão"
    "${COMPOSE[@]}" up -d --remove-orphans

    step "Limpando imagens antigas"
    docker image prune -f >/dev/null
    info "ok"

    health_check
}

cmd_backup() {
    require_docker
    require_env_file

    local dir keep stamp project
    dir=$(env_get BACKUP_DIR); dir=${dir:-./backups}
    keep=$(env_get BACKUP_KEEP_DAYS); keep=${keep:-14}
    stamp=$(date +%Y%m%d-%H%M%S)
    project=licita-kit

    mkdir -p "$dir"
    chmod 700 "$dir"
    dir=$(cd "$dir" && pwd)

    step "Backup ${stamp}"

    info "banco"
    "${COMPOSE[@]}" exec -T db pg_dump -U "$(env_get DB_USERNAME)" -d "$(env_get DB_DATABASE)" -Fc \
        >"${dir}/db-${stamp}.dump"

    info "arquivos (editais e cofre)"
    docker run --rm -v "${project}_storage:/data:ro" -v "${dir}:/backup" alpine \
        tar czf "/backup/storage-${stamp}.tar.gz" -C /data .

    info ".env (contém APP_KEY e senhas)"
    install -m 600 .env "${dir}/env-${stamp}"

    info "removendo backups com mais de ${keep} dias"
    find "$dir" -maxdepth 1 -type f \( -name 'db-*.dump' -o -name 'storage-*.tar.gz' -o -name 'env-*' \) \
        -mtime +"$keep" -delete

    du -sh "${dir}"/*"${stamp}"* | sed 's/^/    /'
    warn "Backup só no próprio VPS não protege contra perda do servidor. Copie ${dir} para fora (rclone, rsync ou S3)."
}

cmd_restore() {
    local stamp=${1:-}
    [ -n "$stamp" ] || fail "Informe o TIMESTAMP, por exemplo: ./deploy.sh restore 20261204-031700"

    require_docker
    require_env_file

    local dir
    dir=$(env_get BACKUP_DIR); dir=${dir:-./backups}
    local db_file="${dir}/db-${stamp}.dump" storage_file="${dir}/storage-${stamp}.tar.gz"
    [ -f "$db_file" ] || fail "Não encontrei ${db_file}"
    [ -f "$storage_file" ] || fail "Não encontrei ${storage_file}"
    dir=$(cd "$dir" && pwd)

    warn "Isso substitui o banco e os arquivos atuais pelo backup ${stamp}."
    read -r -p "Digite RESTAURAR para continuar: " answer
    [ "$answer" = "RESTAURAR" ] || fail "Cancelado."

    step "Parando a aplicação"
    "${COMPOSE[@]}" stop app worker scheduler web

    step "Restaurando o banco"
    "${COMPOSE[@]}" up -d db
    wait_for_db
    "${COMPOSE[@]}" exec -T db pg_restore -U "$(env_get DB_USERNAME)" -d "$(env_get DB_DATABASE)" \
        --clean --if-exists --no-owner <"$db_file"

    step "Restaurando os arquivos"
    docker run --rm -v "licita-kit_storage:/data" -v "${dir}:/backup:ro" alpine \
        sh -c "find /data -mindepth 1 -delete && tar xzf /backup/storage-${stamp}.tar.gz -C /data"

    step "Subindo a aplicação"
    "${COMPOSE[@]}" up -d
    info "Se o servidor é novo, a APP_KEY do .env precisa ser a mesma do backup (env-${stamp})."
    health_check || true
}

cmd_install_cron() {
    local line
    line="17 3 * * * cd $(pwd) && ./deploy.sh backup >> $(pwd)/backups/cron.log 2>&1"
    mkdir -p backups
    if crontab -l 2>/dev/null | grep -qF './deploy.sh backup'; then
        info "backup diário já agendado"
    else
        (crontab -l 2>/dev/null; echo "$line") | crontab -
        info "backup diário agendado às 03:17 (log em backups/cron.log)"
    fi
}

cmd_status() {
    require_docker
    "${COMPOSE[@]}" ps
    [ -f .env ] && health_check || true
}

# ------------------------------------------------------------------ roteamento

command=${1:-help}
[ $# -gt 0 ] && shift

case "$command" in
    server-setup) cmd_server_setup "$@" ;;
    init) cmd_init ;;
    deploy) cmd_deploy "$@" ;;
    backup) cmd_backup ;;
    restore) cmd_restore "$@" ;;
    install-cron) cmd_install_cron ;;
    status) cmd_status ;;
    logs) require_docker; "${COMPOSE[@]}" logs -f --tail=200 "$@" ;;
    artisan) require_docker; "${COMPOSE[@]}" exec app php artisan "$@" ;;
    shell) require_docker; "${COMPOSE[@]}" exec app sh ;;
    up) require_docker; require_env_file; "${COMPOSE[@]}" up -d ;;
    down) require_docker; "${COMPOSE[@]}" stop "${APP_SERVICES[@]}" && "${COMPOSE[@]}" down ;;
    help | -h | --help) usage ;;
    *) usage; exit 1 ;;
esac
