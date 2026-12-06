#!/usr/bin/env bash
#
# Primeira instalação completa do licita-kit, de uma vez só.
#
# Sobe o ambiente e já deixa o sistema pronto para usar: organização, usuário,
# chave de IA, push no celular (ntfy) e a primeira busca do radar de editais.
# Faz todas as perguntas no começo e depois roda sozinho.
#
# Uso:
#   ./bootstrap.sh                 no seu computador (desenvolvimento)
#   ./bootstrap.sh --production    no VPS (Ubuntu 24.04), como root ou usuário do grupo docker
#   ./bootstrap.sh --force         roda de novo mesmo já tendo rodado
#
# Sem perguntas (CI ou automação), defina as variáveis antes:
#   LK_ORG, LK_EMAIL, LK_AI_KEY, LK_NTFY=1, LK_RADAR_KEYWORDS="arbitragem,árbitros",
#   LK_RADAR_UF=ES, LK_RADAR_SCHEDULE="0 8,14 * * 1-5", LK_DOMAIN (produção),
#   LK_TELEGRAM_TOKEN e LK_TELEGRAM_USERNAME (produção, opcionais)

set -euo pipefail

cd "$(dirname "$(readlink -f "$0")")"

MARKER=.bootstrap-done
MODE=dev
FORCE=false

for arg in "$@"; do
    case "$arg" in
        --production) MODE=production ;;
        --force) FORCE=true ;;
        -h | --help) sed -n '3,19p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        *) echo "Opção desconhecida: $arg (use --help)" >&2; exit 1 ;;
    esac
done

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }
info() { printf '    %s\n' "$1"; }
indent() { sed 's/^/    /'; }
warn() { printf '\033[1;33mAviso: %s\033[0m\n' "$1" >&2; }
fail() { printf '\033[1;31mErro: %s\033[0m\n' "$1" >&2; exit 1; }

if [ -f "$MARKER" ] && [ "$FORCE" = false ]; then
    echo "O bootstrap já rodou em $(cat "$MARKER")."
    echo "Para atualizar use ./setup.sh (desenvolvimento) ou ./deploy.sh deploy (produção)."
    echo "Para rodar de novo mesmo assim: ./bootstrap.sh --force"
    exit 0
fi

if [ "$MODE" = production ]; then
    COMPOSE=(docker compose -f docker-compose.prod.yml)
else
    COMPOSE=(docker compose)
fi

# php artisan dentro do container, sem TTY (funciona em script e em pipe).
artisan() { "${COMPOSE[@]}" exec -T app php artisan "$@"; }

ask() {
    # ask VARIAVEL "Pergunta" "padrão"
    # Variável já definida (mesmo vazia) vale como resposta: modo sem perguntas.
    local var=$1 question=$2 default=${3:-} answer=""
    if [ -n "${!var+x}" ]; then
        return
    fi
    if [ -n "$default" ]; then
        read -r -p "$question [$default]: " answer || true
        printf -v "$var" '%s' "${answer:-$default}"
    else
        read -r -p "$question: " answer || true
        printf -v "$var" '%s' "$answer"
    fi
}

ask_secret() {
    local var=$1 question=$2 answer=""
    if [ -n "${!var+x}" ]; then
        return
    fi
    read -r -s -p "$question: " answer || true
    echo
    printf -v "$var" '%s' "$answer"
}

env_set() {
    local key=$1 value=$2
    if grep -qE "^${key}=" .env; then
        sed -i "s|^${key}=.*|${key}=${value}|" .env
    else
        printf '%s=%s\n' "$key" "$value" >>.env
    fi
}

# ------------------------------------------------------------------ perguntas

step "Configuração (${MODE})"
echo "Responda agora; o resto roda sozinho. Enter aceita o valor entre colchetes."
echo

ask LK_ORG "Nome da organização" "PRB Eventos Esportivos"
ask LK_EMAIL "Seu e-mail (login e alertas)"
[[ "$LK_EMAIL" == *@*.* ]] || fail "E-mail inválido: ${LK_EMAIL}"

ask_secret LK_AI_KEY "Chave de API da OpenAI (Enter para cadastrar depois)"
ask LK_NTFY "Receber alertas no celular pelo app ntfy? (s/n)" "s"
ask LK_RADAR_KEYWORDS "Palavras-chave do radar, separadas por vírgula (Enter para pular)" "arbitragem,árbitros"
ask LK_RADAR_UF "UFs do radar, separadas por vírgula" "ES"
ask LK_RADAR_SCHEDULE "Agenda do radar (cron, horário de Brasília)" "0 8,14 * * 1-5"

if [ "$MODE" = production ]; then
    ask LK_DOMAIN "Domínio do sistema (o DNS já deve apontar para este servidor)"
    [ -n "$LK_DOMAIN" ] || fail "O domínio é obrigatório em produção."
    ask LK_TELEGRAM_TOKEN "Token do bot do Telegram (Enter para pular)" " "
    LK_TELEGRAM_TOKEN=${LK_TELEGRAM_TOKEN// /}
    if [ -n "$LK_TELEGRAM_TOKEN" ]; then
        ask LK_TELEGRAM_USERNAME "Nome de usuário do bot, sem @"
    fi
fi

# ------------------------------------------------------------------ ambiente

if [ "$MODE" = production ]; then
    if ! command -v docker >/dev/null; then
        [ "$(id -u)" -eq 0 ] || fail "Docker não instalado. Rode como root: sudo ./bootstrap.sh --production"
        step "Preparando o servidor"
        ./deploy.sh server-setup
    fi

    step "Criando o .env de produção"
    if [ ! -f .env ]; then
        cp .env.production.example .env
    fi
    chmod 600 .env
    env_set DOMAIN "$LK_DOMAIN"
    env_set APP_URL "https://${LK_DOMAIN}"
    if [ -n "${LK_TELEGRAM_TOKEN:-}" ]; then
        env_set TELEGRAM_BOT_TOKEN "$LK_TELEGRAM_TOKEN"
        env_set TELEGRAM_BOT_USERNAME "$LK_TELEGRAM_USERNAME"
        grep -qE '^TELEGRAM_WEBHOOK_SECRET=.+' .env || env_set TELEGRAM_WEBHOOK_SECRET "$(openssl rand -hex 24)"
    fi

    # Gera segredos, constrói, migra e sobe tudo.
    ./deploy.sh init
else
    step "Subindo o ambiente de desenvolvimento"
    # Na primeira vez o lock pode precisar ser resolvido para PHP 8.3.
    ./setup.sh || {
        warn "setup.sh falhou; tentando de novo resolvendo as dependências para PHP 8.3."
        ./setup.sh --update-deps
    }
fi

# ------------------------------------------------------------------ dados iniciais

step "Criando a organização e o seu usuário"
if tenant_output=$(artisan tenant:create "$LK_ORG" "$LK_EMAIL" 2>&1); then
    printf '%s\n' "$tenant_output" | indent
    PASSWORD_LINE=$(printf '%s\n' "$tenant_output" | grep -i 'senha tempor' | head -n1 || true)
else
    if printf '%s\n' "$tenant_output" | grep -qi 'já existe'; then
        warn "O usuário ${LK_EMAIL} já existe; mantendo a organização dele e a senha atual."
        PASSWORD_LINE=""
    else
        echo "$tenant_output" >&2
        fail "Não consegui criar a organização."
    fi
fi

if [ -n "${LK_AI_KEY:-}" ]; then
    step "Salvando a chave de IA"
    # Pela entrada padrão: a chave não aparece em argumentos nem no histórico.
    printf '%s' "$LK_AI_KEY" | artisan ai:set-key --user="$LK_EMAIL" --stdin | indent
    unset LK_AI_KEY
else
    warn "Sem chave de IA: a análise de editais fica bloqueada até rodar ai:set-key."
fi

NTFY_URL=""
if [[ "${LK_NTFY,,}" == s* || "${LK_NTFY}" == 1 ]]; then
    step "Ativando alertas no celular (ntfy)"
    ntfy_output=$(artisan notify:link "$LK_EMAIL" ntfy)
    printf '%s\n' "$ntfy_output" | indent
    NTFY_URL=$(echo "$ntfy_output" | grep -Eo 'https?://[^ ]+' | tail -n1 || true)
fi

TELEGRAM_URL=""
if [ "$MODE" = production ] && [ -n "${LK_TELEGRAM_TOKEN:-}" ]; then
    step "Configurando o Telegram"
    if artisan telegram:set-webhook | indent; then
        TELEGRAM_URL=$(artisan notify:link "$LK_EMAIL" telegram | grep -Eo 'https://t\.me/[^ ]+' || true)
    else
        warn "Não consegui registrar o webhook. Rode depois: ./deploy.sh artisan telegram:set-webhook"
    fi
fi

if [ -n "${LK_RADAR_KEYWORDS// /}" ]; then
    step "Criando a primeira busca do radar"
    radar_args=(radar:add "$LK_EMAIL" "Radar inicial" --schedule="$LK_RADAR_SCHEDULE")
    IFS=',' read -r -a keywords <<<"$LK_RADAR_KEYWORDS"
    for keyword in "${keywords[@]}"; do
        keyword=$(echo "$keyword" | xargs)
        [ -n "$keyword" ] && radar_args+=(--keyword="$keyword")
    done
    IFS=',' read -r -a ufs <<<"$LK_RADAR_UF"
    for uf in "${ufs[@]}"; do
        uf=$(echo "$uf" | xargs)
        [ -n "$uf" ] && radar_args+=(--uf="$uf")
    done
    artisan "${radar_args[@]}" | indent || warn "Não consegui criar a busca; confira a agenda (cron)."
fi

if [ "$MODE" = production ]; then
    step "Agendando o backup diário"
    ./deploy.sh install-cron
fi

date '+%d/%m/%Y %H:%M' >"$MARKER"

# ------------------------------------------------------------------ resumo

if [ "$MODE" = production ]; then
    APP_ADDRESS="https://${LK_DOMAIN}"
else
    APP_ADDRESS="http://localhost:8000"
fi

step "Pronto"
info "Acesse: ${APP_ADDRESS}/login"
info "Login: ${LK_EMAIL}"
[ -n "${PASSWORD_LINE:-}" ] && info "${PASSWORD_LINE}  (guarde agora; não aparece de novo)"
if [ -n "$NTFY_URL" ]; then
    info "Push: instale o app ntfy no celular e assine ${NTFY_URL}"
fi
if [ -n "$TELEGRAM_URL" ]; then
    info "Telegram: abra ${TELEGRAM_URL} no celular e toque em Iniciar"
fi
if [ "$MODE" = production ]; then
    info "Teste os alertas: ./deploy.sh artisan notify:test ${LK_EMAIL}"
    info "Guarde uma cópia do .env fora do servidor: a APP_KEY decifra as chaves de IA."
else
    info "Teste os alertas: docker compose exec app php artisan notify:test ${LK_EMAIL}"
fi
