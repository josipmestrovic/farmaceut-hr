#!/usr/bin/env bash
# CI: digne razvojnu stranicu i pokrene Playwright pregled.
# Ne dira testnu bazu farmaceut_test.

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

pokreni_mysql
bash "$ALATI_DIR/pripremi-dev-stranicu.sh"

if ! curl -fsS -o /dev/null "$FARMACEUT_DEV_URL/"; then
	php -S "${FARMACEUT_DEV_HOST}:${FARMACEUT_DEV_PORT}" -t "$FARMACEUT_DEV_DIR" "$ALATI_DIR/router-dev.php" >/tmp/farmaceut-dev-server.log 2>&1 &
	echo $! > /tmp/farmaceut-dev-server.pid
	for _ in $(seq 1 30); do
		if curl -fsS -o /dev/null "$FARMACEUT_DEV_URL/"; then
			break
		fi
		sleep 1
	done
fi

bash "$ALATI_DIR/pokreni-pregled-stranica.sh"
