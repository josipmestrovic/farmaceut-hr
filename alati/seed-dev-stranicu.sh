#!/usr/bin/env bash
# Ponovno puni razvojnu stranicu uzorcima proizvoda (način dodaj).

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

if [ ! -f "$FARMACEUT_DEV_DIR/wp-config.php" ]; then
	echo "Razvojna stranica još nije pripremljena." >&2
	exit 1
fi

wp_dev eval-file "$ALATI_DIR/seed-dev-stranicu.php"
