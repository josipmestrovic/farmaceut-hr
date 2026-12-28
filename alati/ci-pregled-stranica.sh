#!/usr/bin/env bash
# CI: digne razvojnu stranicu i pokrene Playwright pregled.
# Ne dira testnu bazu farmaceut_test.

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

spremi_log_posluzitelja() {
	local cilj=${FARMACEUT_PREGLED_DIR:-$FARMACEUT_SHOT_DIR}
	mkdir -p "$cilj"
	if [ -f "$FARMACEUT_DEV_SERVER_LOG" ]; then
		cp "$FARMACEUT_DEV_SERVER_LOG" "$cilj/php-posluzitelj.log"
	fi
}

pokreni_mysql
bash "$ALATI_DIR/pripremi-dev-stranicu.sh"
osiguraj_dev_posluzitelj

# PHP ugrađeni poslužitelj ponekad stane usred pregleda. Vrati ga dok pregled traje.
WATCHDOG_PID=""
zaustavi_watchdog() {
	if [ -n "$WATCHDOG_PID" ]; then
		kill "$WATCHDOG_PID" >/dev/null 2>&1 || true
	fi
	spremi_log_posluzitelja
}
trap zaustavi_watchdog EXIT

(
	neuspjesi=0
	while true; do
		if dev_posluzitelj_zdrav; then
			neuspjesi=0
		else
			neuspjesi=$((neuspjesi + 1))
			# Jedan spori odgovor nije pad. Dva zaredom znače da poslužitelj treba dignuti.
			if [ "$neuspjesi" -ge 2 ]; then
				echo "PHP poslužitelj ne odgovara, ponovno ga pokrećem." >>"$FARMACEUT_DEV_SERVER_LOG"
				osiguraj_dev_posluzitelj || echo "PHP poslužitelj se nije uspio ponovno dignuti." >>"$FARMACEUT_DEV_SERVER_LOG"
				neuspjesi=0
			fi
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
