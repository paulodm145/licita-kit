#!/usr/bin/env bash
#
# Prepara o ambiente de desenvolvimento do licita-kit com Docker Compose.
#
# Uso:
#   ./scripts/setup.sh                 instala e sobe o ambiente
#   ./scripts/setup.sh --update-deps   também resolve as dependências do Composer para PHP 8.3
#   ./scripts/setup.sh --test          roda a suíte de testes no final
#   ./scripts/setup.sh --help
#
# Pode ser executado de novo sem problema: cada etapa verifica o que já existe.

set -euo pipefail

PHP_PLATFORM="8.3.0"
UPDATE_DEPS=false
RUN_TESTS=false

for arg in "$@"; do
    case "$arg" in
        --update-deps) UPDATE_DEPS=true ;;
        --test) RUN_TESTS=true ;;
        -h | --help)
            sed -n '3,11p' "$0" | sed 's/^# \{0,1\}//'
            exit 0
            ;;
        *)
            echo "Opção desconhecida: $arg (use --help)" >&2
            exit 1
            ;;
    esac
done

cd "$(dirname "$0")/.."

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }
fail() { printf '\033[1;31mErro: %s\033[0m\n' "$1" >&2; exit 1; }

# Executa um comando num container descartável do app, sem depender do servidor.
app() { docker compose run --rm --no-deps app "$@"; }

step "Verificando pré-requisitos"
command -v docker >/dev/null || fail "Docker não encontrado. Instale o Docker Engine."
docker compose version >/dev/null 2>&1 || fail "Plugin Docker Compose não encontrado."
docker info >/dev/null 2>&1 || fail "O Docker não está rodando ou seu usuário não tem permissão."

step "Configurando o .env"
if [ ! -f .env ]; then
    cp .env.example .env
    echo ".env criado a partir do .env.example"
else
    echo ".env já existe, mantido"
fi

step "Construindo as imagens"
docker compose build

step "Subindo PostgreSQL e Redis"
docker compose up -d db redis

echo -n "Aguardando o PostgreSQL"
for _ in $(seq 1 30); do
    if docker compose exec -T db pg_isready -U licita -d licita >/dev/null 2>&1; then
        echo " pronto"
        break
    fi
    echo -n "."
    sleep 2
done
docker compose exec -T db pg_isready -U licita -d licita >/dev/null 2>&1 \
    || fail "O PostgreSQL não respondeu em 60 segundos. Veja: docker compose logs db"

# O script de init do Postgres só roda quando o volume é criado. Em volumes
# antigos o banco de testes pode não existir.
if ! docker compose exec -T db psql -U licita -d licita -tAc \
    "SELECT 1 FROM pg_database WHERE datname = 'licita_test'" | grep -q 1; then
    docker compose exec -T db psql -U licita -d licita -c "CREATE DATABASE licita_test OWNER licita;"
fi

step "Instalando dependências PHP"
if [ "$UPDATE_DEPS" = true ]; then
    app composer config platform.php "$PHP_PLATFORM"
    app composer update --with-all-dependencies --no-interaction
else
    app composer install --no-interaction \
        || fail "composer install falhou. Se o erro citar a versão do PHP, rode: ./scripts/setup.sh --update-deps"
fi

step "Instalando dependências JavaScript"
app npm ci

step "Preparando o Laravel"
if ! grep -qE '^APP_KEY=.+' .env; then
    app php artisan key:generate
else
    echo "APP_KEY já definida, mantida"
fi
docker compose run --rm app php artisan migrate --force

step "Subindo todos os serviços"
docker compose up -d

if [ "$RUN_TESTS" = true ]; then
    step "Rodando os testes"
    docker compose exec -T app php artisan test
    docker compose exec -T app vendor/bin/pint --test
fi

step "Pronto"
cat <<'EOF'
Aplicação:  http://localhost:8000
Vite:       docker compose exec app npm run dev -- --host 0.0.0.0
Testes:     docker compose exec app php artisan test
Logs:       docker compose logs -f app worker
Parar:      docker compose down
EOF
