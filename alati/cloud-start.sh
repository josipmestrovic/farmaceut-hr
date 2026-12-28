#!/usr/bin/env bash
# Pokreće MySQL i lokalnu WordPress razvojnu stranicu pri svakom bootu.

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

pokreni_mysql
bash "$ALATI_DIR/pripremi-dev-stranicu.sh"

if curl -fsS -o /dev/null "$FARMACEUT_DEV_URL/"; then
	echo "Razvojna stranica već radi na ${FARMACEUT_DEV_URL}/"
	exit 0
fi

exec bash "$ALATI_DIR/pokreni-dev-posluzitelj.sh"
