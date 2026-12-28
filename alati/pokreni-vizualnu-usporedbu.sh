#!/usr/bin/env bash
# Vizualna usporedba razvojne stranice s Figma referencama.
# Stranica mora već raditi. Zasad ne ruši CI dok dizajn nije implementiran.

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

if [ ! -d "$REPO_ROOT/node_modules/playwright" ] || [ ! -d "$REPO_ROOT/node_modules/pixelmatch" ]; then
	echo "Nedostaju Playwright ili pixelmatch. Pokreni: npm ci" >&2
	exit 1
fi

if ! command -v ffmpeg >/dev/null 2>&1; then
	echo "Nedostaje ffmpeg za čitanje WebP referenci." >&2
	exit 1
fi

if ! curl -fsS -o /dev/null "$FARMACEUT_DEV_URL/"; then
	echo "Razvojna stranica ne odgovara na ${FARMACEUT_DEV_URL}/" >&2
	exit 1
fi

export FARMACEUT_VIZUAL_DIR=${FARMACEUT_VIZUAL_DIR:-${FARMACEUT_SHOT_DIR}/vizualna-usporedba}
mkdir -p "$FARMACEUT_VIZUAL_DIR"

cd "$REPO_ROOT"
node "$ALATI_DIR/vizualna-usporedba/usporedi.mjs" "$@"
