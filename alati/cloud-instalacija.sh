#!/usr/bin/env bash
# Ovisnosti koje prate kod repozitorija: Composer paketi i Playwright Chromium.

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
REPO_ROOT=$(cd "$ALATI_DIR/.." && pwd)
cd "$REPO_ROOT"

composer install --no-interaction --prefer-dist --no-progress

cd "$REPO_ROOT/alati/screenshot"
if [ -f package-lock.json ]; then
	npm ci --no-fund --no-audit
else
	npm install --no-fund --no-audit
fi
npx playwright install --with-deps chromium

echo "Instalacija ovisnosti je gotova."
