#!/usr/bin/env bash
# Provjeri razvojni poslužitelj i digni ga ako ne odgovara.
# Playwright ovo zove prije stranice i prije ponovnog pokušaja.

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

osiguraj_dev_posluzitelj
