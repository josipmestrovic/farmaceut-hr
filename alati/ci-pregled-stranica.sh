#!/usr/bin/env bash
# CI: digne razvojnu stranicu i pokrene Playwright pregled.
# Ne dira testnu bazu farmaceut_test.

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

pokreni_mysql
bash "$ALATI_DIR/pripremi-dev-stranicu.sh"
osiguraj_dev_posluzitelj

# PHP ugrađeni poslužitelj ponekad stane usred pregleda. Vrati ga dok pregled traje.
WATCHDOG_PID=""
zaustavi_watchdog() {
	if [ -n "$WATCHDOG_PID" ]; then
		kill "$WATCHDOG_PID" >/dev/null 2>&1 || true
	fi
}
trap zaustavi_watchdog EXIT

(
	while true; do
		if [ -f "$FARMACEUT_DEV_SERVER_PID" ]; then
			pid=$(cat "$FARMACEUT_DEV_SERVER_PID")
			if ! kill -0 "$pid" >/dev/null 2>&1; then
				echo "PHP poslužitelj je stao, ponovno ga pokrećem." >>"$FARMACEUT_DEV_SERVER_LOG"
				pokreni_dev_posluzitelj
			fi
		elif ! curl -fsS -o /dev/null "$FARMACEUT_DEV_URL/"; then
			echo "PHP poslužitelj ne odgovara, ponovno ga pokrećem." >>"$FARMACEUT_DEV_SERVER_LOG"
			pokreni_dev_posluzitelj
		fi
		sleep 1
	done
) &
WATCHDOG_PID=$!

if ! bash "$ALATI_DIR/pokreni-pregled-stranica.sh"; then
	echo "---- PHP poslužitelj ----" >&2
	cat "$FARMACEUT_DEV_SERVER_LOG" >&2 || true
	exit 1
fi
