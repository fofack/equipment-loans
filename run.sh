#!/usr/bin/env bash

if [ -z "${BASH_VERSION:-}" ]; then
  exec bash "$0" "$@"
fi

set -euo pipefail

usage() {
    echo "Usage: $0 [dev|debug|prod] [--build]"
    echo "  dev (default)     - local development stack"
    echo "  debug             - local debugging stack"
    echo "  prod              - final production stack"
    exit 1
}

ENVIRONMENT="dev"
BUILD_IMAGES=false

for arg in "$@"; do
  case "$arg" in
    dev|debug|prod)
      ENVIRONMENT="$arg"
      ;;
    --build)
      BUILD_IMAGES=true
      ;;
    -h|--help)
      usage
      exit 0
      ;;
    *)
      echo "Option invalide : $arg"
      usage
      exit 1
      ;;
  esac
done

case "$ENVIRONMENT" in
  dev)
    PROFILE="dev"
    ;;
  debug)
    PROFILE="debug"
    ;;
  prod)
    PROFILE="prod"
    ;;
  *)
    usage
    exit 1
    ;;
esac

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
COMPOSE_DIR="$SCRIPT_DIR/deployment/docker"
COMPOSE_FILE="$COMPOSE_DIR/compose.$PROFILE.yml"

if [ ! -f "$COMPOSE_FILE" ]; then
  echo "Fichier Compose introuvable : $COMPOSE_FILE"
  exit 1
fi

case "$PROFILE" in
  prod)
    DEFAULT_PROJECT_NAME="equipment-loans-$PROFILE"
    ;;
  *)
    DEFAULT_PROJECT_NAME="equipment-loans"
    ;;
esac
PROJECT_NAME="${COMPOSE_PROJECT_NAME:-$DEFAULT_PROJECT_NAME}"

export COMPOSE_PROJECT_NAME="$PROJECT_NAME"
export APP_RUNTIME_PROFILE="${APP_RUNTIME_PROFILE:-$PROFILE}"

if [ "$PROFILE" = "prod" ] && [ -f "$COMPOSE_DIR/.env.prod" ]; then
  set -a
  # shellcheck disable=SC1091
  . "$COMPOSE_DIR/.env.prod"
  set +a
fi

case "$PROFILE" in
  dev)
    export POSTGRES_DB="${POSTGRES_DB:-equipment_loans_dev}"
    export POSTGRES_USER="${POSTGRES_USER:-el_dev}"
    export POSTGRES_PASSWORD="${POSTGRES_PASSWORD:-el_dev}"
    export POSTGRES_PORT="${POSTGRES_PORT:-5432}"
    export BACKEND_PORT="${BACKEND_PORT:-8001}"
    export FRONTEND_PORT="${FRONTEND_PORT:-8081}"
    export VAULT_PORT="${VAULT_PORT:-8200}"
    export VAULT_TOKEN="${VAULT_TOKEN:-el-dev-root-token}"
    ;;
  debug)
    export POSTGRES_DB="${POSTGRES_DB:-equipment_loans_debug}"
    export POSTGRES_USER="${POSTGRES_USER:-el_debug}"
    export POSTGRES_PASSWORD="${POSTGRES_PASSWORD:-el_debug}"
    export POSTGRES_PORT="${POSTGRES_PORT:-5432}"
    export BACKEND_PORT="${BACKEND_PORT:-8001}"
    export FRONTEND_PORT="${FRONTEND_PORT:-8081}"
    export VAULT_PORT="${VAULT_PORT:-8201}"
    export VAULT_TOKEN="${VAULT_TOKEN:-el-debug-root-token}"
    ;;
  prod)
    export POSTGRES_DB="${POSTGRES_DB:-equipment_loans_prod}"
    export POSTGRES_USER="${POSTGRES_USER:-el_prod}"
    : "${POSTGRES_PASSWORD:?POSTGRES_PASSWORD est obligatoire (voir deployment/docker/.env.prod.example)}"
    : "${APP_KEY:?APP_KEY est obligatoire (voir deployment/docker/.env.prod.example)}"
    export POSTGRES_PASSWORD APP_KEY
    export POSTGRES_PORT="${POSTGRES_PORT:-5432}"
    export BACKEND_PORT="${BACKEND_PORT:-8001}"
    export FRONTEND_PORT="${FRONTEND_PORT:-8081}"
    export VAULT_PORT="${VAULT_PORT:-8204}"
    ;;
esac

case "$PROFILE" in
  prod)
    DEFAULT_API_BASE_URL="https://equipment-loans.com"
    DEFAULT_FRONTEND_BASE_URL="$DEFAULT_API_BASE_URL"
    ;;
  *)
    DEFAULT_API_BASE_URL="http://127.0.0.1:$BACKEND_PORT"
    DEFAULT_FRONTEND_BASE_URL="http://127.0.0.1:$FRONTEND_PORT"
    ;;
esac

PUBLIC_BASE_URL="${PUBLIC_BASE_URL:-$DEFAULT_API_BASE_URL}"
FRONTEND_PUBLIC_BASE_URL="${FRONTEND_PUBLIC_BASE_URL:-$DEFAULT_FRONTEND_BASE_URL}"

export PUBLIC_BASE_URL
export FRONTEND_PUBLIC_BASE_URL

dc() {
  docker compose -p "$PROJECT_NAME" -f "$COMPOSE_FILE" "$@"
}

service_exists() {
  dc config --services | grep -Fxq "$1"
}

start_existing_services() {
  selected_services=""

  for service_name in "$@"; do
    if service_exists "$service_name"; then
      selected_services="$selected_services $service_name"
    fi
  done

  if [ -n "$selected_services" ]; then
    # shellcheck disable=SC2086
    dc up -d $selected_services
  fi
}

build_existing_services() {
  selected_services=""

  for service_name in "$@"; do
    if service_exists "$service_name"; then
      selected_services="$selected_services $service_name"
    fi
  done

  if [ -n "$selected_services" ]; then
    # shellcheck disable=SC2086
    dc build --pull $selected_services
  fi
}

stop_existing_services() {
  selected_services=""

  for service_name in "$@"; do
    if service_exists "$service_name"; then
      selected_services="$selected_services $service_name"
    fi
  done

  if [ -n "$selected_services" ]; then
    # shellcheck disable=SC2086
    dc stop $selected_services
  fi
}

echo "=========================================="
echo "  Equipment Loans - Docker Launcher"
echo "=========================================="
echo "  Environment : $PROFILE"
if [ "$PROFILE" != "dev" ]; then
  echo "  Public URL  : $PUBLIC_BASE_URL"
fi
echo "=========================================="

cd "$COMPOSE_DIR"

# S'arrête ici si le fichier Compose est illisible ou invalide
dc config --quiet

if [ "$BUILD_IMAGES" = true ]; then
  echo ""
  echo "Building images..."
    build_existing_services backend frontend
fi

echo ""
echo "Starting infrastructure services..."
# start_existing_services postgres mongodb vault mailhog keycloak
start_existing_services postgres mailpit


if service_exists vault; then
  echo "  Vault   : http://localhost:$VAULT_PORT"
fi

if service_exists postgres; then
  echo ""
  echo "Waiting for PostgreSQL to be ready..."
  until dc exec -T postgres pg_isready -U "$POSTGRES_USER" -d "$POSTGRES_DB" > /dev/null 2>&1; do
    sleep 2
  done
  echo "PostgreSQL is ready."
fi

echo ""
echo "Starting application services..."
start_existing_services backend frontend

echo ""
echo "=========================================="
echo "  Services started"
echo "=========================================="
echo "  Frontend  : http://localhost:$FRONTEND_PORT"
if [ "$PROFILE" = "prod" ]; then
  echo "  API       : http://localhost:$FRONTEND_PORT/api"
else
  echo "  Backend   : http://localhost:$BACKEND_PORT"
  echo "  API docs  : http://localhost:$FRONTEND_PORT/api/documentation"
  echo "  Courriels : http://localhost:${MAILPIT_PORT:-8025}"
fi
if [ "$PROFILE" = "debug" ]; then
  echo "  Debug   : localhost:$DEBUG_PORT"
fi
echo "=========================================="
