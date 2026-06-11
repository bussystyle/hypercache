#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

IMAGE_NAME="${HYPERCACHE_PHP_IMAGE:-hypercache-dev}"
DRY_RUN="${DRY_RUN:-0}"

run() {
  printf '+ '
  printf '%q ' "$@"
  printf '\n'
  if [[ "$DRY_RUN" != "1" ]]; then
    "$@"
  fi
}

has() {
  command -v "$1" >/dev/null 2>&1
}

local_php_ok() {
  has php && has composer && [[ "$(php -r 'echo PHP_VERSION_ID;')" -ge 80100 ]]
}

if local_php_ok; then
  if [[ ! -d vendor ]]; then
    run composer install
  fi
  run vendor/bin/phpunit --testdox --colors=never
elif has docker; then
  if ! docker image inspect "$IMAGE_NAME" >/dev/null 2>&1; then
    run docker build -f Dockerfile.dev -t "$IMAGE_NAME" .
  fi

  if [[ ! -d vendor ]]; then
    run docker run --rm -v "$ROOT_DIR:/app" -w /app "$IMAGE_NAME" composer install
  fi

  run docker run --rm -v "$ROOT_DIR:/app" -w /app "$IMAGE_NAME" vendor/bin/phpunit --testdox --colors=never
else
  echo "Error: neither local php+composer nor docker is available." >&2
  exit 1
fi
