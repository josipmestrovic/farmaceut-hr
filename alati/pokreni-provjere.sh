#!/usr/bin/env bash
# Iste provjere kao GitHub Actions workflow "Provjera koda".

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

cd "$REPO_ROOT"
pokreni_mysql

composer install --no-interaction --prefer-dist --no-progress

echo "=== PHP sintaksa teme i farmaceut-* pluginova ==="
find wp-content/themes/farmaceut -name '*.php' -print0 | xargs -0 -n1 php -l
shopt -s nullglob
for dir in wp-content/plugins/farmaceut-*; do
	if [ -d "$dir" ]; then
		find "$dir" -name '*.php' -print0 | xargs -0 -r -n1 php -l
	fi
done
shopt -u nullglob

composer test-instalacija
composer test
echo "Sve CI provjere su prošle."
