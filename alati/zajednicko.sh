#!/usr/bin/env bash
# Zajedničke postavke za lokalno razvojno okruženje Farmaceut.hr.
# Ne sadrži produkcijske tajne. Lozinka baze root/root vrijedi samo lokalno, kao u CI-ju.

if [ -n "${FARMACEUT_ZAJEDNICKO_UCITANO:-}" ]; then
	return 0 2>/dev/null || exit 0
fi
FARMACEUT_ZAJEDNICKO_UCITANO=1

ALATI_DIR=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
REPO_ROOT=$(cd "$ALATI_DIR/.." && pwd)

FARMACEUT_DEV_DIR=${FARMACEUT_DEV_DIR:-${HOME}/farmaceut-dev}
FARMACEUT_DEV_DB=${FARMACEUT_DEV_DB:-farmaceut_dev}
FARMACEUT_DEV_HOST=${FARMACEUT_DEV_HOST:-127.0.0.1}
FARMACEUT_DEV_PORT=${FARMACEUT_DEV_PORT:-8080}
FARMACEUT_DEV_URL=${FARMACEUT_DEV_URL:-http://${FARMACEUT_DEV_HOST}:${FARMACEUT_DEV_PORT}}
FARMACEUT_DB_USER=${FARMACEUT_DB_USER:-root}
FARMACEUT_DB_PASS=${FARMACEUT_DB_PASS:-root}
FARMACEUT_DB_HOST=${FARMACEUT_DB_HOST:-127.0.0.1}
FARMACEUT_WP_VERSION=${FARMACEUT_WP_VERSION:-7.1.5}
FARMACEUT_WC_VERSION=${FARMACEUT_WC_VERSION:-11.3.1}
FARMACEUT_SHOT_DIR=${FARMACEUT_SHOT_DIR:-/opt/cursor/artifacts}

export FARMACEUT_DEV_DIR FARMACEUT_DEV_DB FARMACEUT_DEV_HOST FARMACEUT_DEV_PORT
export FARMACEUT_DEV_URL FARMACEUT_SHOT_DIR

if [ "$FARMACEUT_DEV_DB" = "farmaceut_test" ]; then
	echo "Zaštita: razvojna baza ne smije biti farmaceut_test." >&2
	exit 1
fi

FARMACEUT_DEV_SERVER_LOG=${FARMACEUT_DEV_SERVER_LOG:-/tmp/farmaceut-dev-server.log}
FARMACEUT_DEV_SERVER_PID=${FARMACEUT_DEV_SERVER_PID:-/tmp/farmaceut-dev-server.pid}

pokreni_dev_posluzitelj() {
	# Jedan proces php -S pada pod naletom zahtjeva. Više radnika drži pregled stabilnim.
	PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}" php -S "${FARMACEUT_DEV_HOST}:${FARMACEUT_DEV_PORT}" -t "$FARMACEUT_DEV_DIR" "$ALATI_DIR/router-dev.php" >>"$FARMACEUT_DEV_SERVER_LOG" 2>&1 &
	echo $! > "$FARMACEUT_DEV_SERVER_PID"
}

osiguraj_dev_posluzitelj() {
	if curl -fsS -o /dev/null "$FARMACEUT_DEV_URL/"; then
		return 0
	fi

	pokreni_dev_posluzitelj
	local i
	for i in $(seq 1 30); do
		if curl -fsS -o /dev/null "$FARMACEUT_DEV_URL/"; then
			return 0
		fi
		sleep 1
	done

	echo "Razvojna stranica ne odgovara na ${FARMACEUT_DEV_URL}/" >&2
	if [ -f "$FARMACEUT_DEV_SERVER_LOG" ]; then
		echo "---- PHP poslužitelj ----" >&2
		cat "$FARMACEUT_DEV_SERVER_LOG" >&2
	fi
	return 1
}

pokreni_mysql() {
	if mysqladmin --protocol=tcp -h "$FARMACEUT_DB_HOST" -u"$FARMACEUT_DB_USER" -p"$FARMACEUT_DB_PASS" ping --silent >/dev/null 2>&1; then
		return 0
	fi

	if command -v service >/dev/null 2>&1; then
		sudo service mysql start >/dev/null 2>&1 || true
	fi

	local i
	for i in $(seq 1 40); do
		if mysqladmin --protocol=tcp -h "$FARMACEUT_DB_HOST" -u"$FARMACEUT_DB_USER" -p"$FARMACEUT_DB_PASS" ping --silent >/dev/null 2>&1; then
			return 0
		fi
		sleep 1
	done

	echo "MySQL nije dostupan na ${FARMACEUT_DB_HOST} s korisnikom ${FARMACEUT_DB_USER}." >&2
	return 1
}

wp_dev() {
	wp --path="$FARMACEUT_DEV_DIR" --url="$FARMACEUT_DEV_URL" "$@"
}

# WP-CLI javlja grešku ako je vrijednost već ista. To nije stvarni kvar.
postavi_opciju() {
	local kljuc=$1
	shift
	if wp_dev option update "$kljuc" "$@" >/dev/null; then
		return 0
	fi
	local trenutna
	trenutna=$(wp_dev option get "$kljuc" 2>/dev/null || true)
	if [ "$trenutna" = "$1" ]; then
		return 0
	fi
	echo "Nije uspjelo postaviti opciju ${kljuc}." >&2
	return 1
}
