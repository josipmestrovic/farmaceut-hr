#!/usr/bin/env bash
# Snima početnu na 375 px i 1440 px. Playwright mora biti instaliran.

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

if [ ! -d "$ALATI_DIR/screenshot/node_modules/playwright" ]; then
	echo "Playwright nije instaliran. Pokreni: bash alati/cloud-instalacija.sh" >&2
	exit 1
fi

if ! curl -fsS -o /dev/null "$FARMACEUT_DEV_URL/"; then
	echo "Razvojna stranica ne odgovara na ${FARMACEUT_DEV_URL}/" >&2
	exit 1
fi

mkdir -p "$FARMACEUT_SHOT_DIR"
cd "$ALATI_DIR/screenshot"
node ./snimi-pocetnu.mjs
