#!/usr/bin/env bash
# Pokreće Playwright pregled razvojne stranice.
# Stranica mora već raditi. Popis stranica: alati/screenshot/konfiguracija.mjs

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

if [ ! -d "$REPO_ROOT/node_modules/playwright" ] || [ ! -d "$REPO_ROOT/node_modules/@axe-core/playwright" ]; then
	echo "Playwright nije instaliran. Pokreni: bash alati/cloud-instalacija.sh" >&2
	exit 1
fi

if ! curl -fsS -o /dev/null "$FARMACEUT_DEV_URL/"; then
	echo "Razvojna stranica ne odgovara na ${FARMACEUT_DEV_URL}/" >&2
	exit 1
fi

export FARMACEUT_PREGLED_DIR=${FARMACEUT_PREGLED_DIR:-${FARMACEUT_SHOT_DIR}/pregled-stranica}
mkdir -p "$FARMACEUT_PREGLED_DIR"

cd "$REPO_ROOT"
node "$ALATI_DIR/screenshot/provjera.mjs"
