#!/usr/bin/env bash
# Pokreće PHP ugrađeni poslužitelj za razvojnu stranicu.

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

if [ ! -f "$FARMACEUT_DEV_DIR/wp-config.php" ]; then
	echo "Razvojna stranica još nije pripremljena. Pokreni: bash alati/pripremi-dev-stranicu.sh" >&2
	exit 1
fi

if curl -fsS -o /dev/null "$FARMACEUT_DEV_URL/"; then
	echo "Poslužitelj već radi na ${FARMACEUT_DEV_URL}/"
	exit 0
fi

cd "$FARMACEUT_DEV_DIR"
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php -d memory_limit=512M -S "${FARMACEUT_DEV_HOST}:${FARMACEUT_DEV_PORT}" "$ALATI_DIR/router-dev.php"
