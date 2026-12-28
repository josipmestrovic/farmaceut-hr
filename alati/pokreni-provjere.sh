#!/usr/bin/env bash
# Lokalne provjere prije PR-a: sintaksa, PHPCS, PHPStan, Stylelint, ESLint i PHPUnit.
# Playwright pregled stranica pokreće se odvojeno: bash alati/pokreni-pregled-stranica.sh

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

cd "$REPO_ROOT"
pokreni_mysql

composer install --no-interaction --prefer-dist --no-progress
if [ -f package-lock.json ]; then
	npm ci --no-fund --no-audit
else
	npm install --no-fund --no-audit
fi

echo "=== PHP sintaksa teme i farmaceut-* pluginova ==="
find wp-content/themes/farmaceut -name '*.php' -print0 | xargs -0 -n1 php -l
shopt -s nullglob
for dir in wp-content/plugins/farmaceut-*; do
	if [ -d "$dir" ]; then
		find "$dir" -name '*.php' -print0 | xargs -0 -r -n1 php -l
	fi
done
shopt -u nullglob

echo "=== PHPCS ==="
composer lint

echo "=== PHPStan ==="
composer analyse

echo "=== Stylelint ==="
composer lint-css

echo "=== ESLint ==="
composer lint-js

echo "=== Audit tokena ==="
python3 "$ALATI_DIR/audit-tokena.py"

composer test-instalacija
composer test
echo "Sve provjere koda su prošle. Playwright pregled pokreni posebno."
