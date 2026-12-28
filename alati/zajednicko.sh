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
FARMACEUT_DEV_SERVER_LOCK=${FARMACEUT_DEV_SERVER_LOCK:-/tmp/farmaceut-dev-server.lock}

# php -S s radnicima zna pasti usred pregleda. Master nestane, a radnici
# ostanu držati port, pa novi proces ne može slušati. Zato se prije restarta
# gase svi procesi na tom portu i čeka se da stranica opet odgovori.
dev_posluzitelj_zdrav() {
	curl -fsS -o /dev/null --connect-timeout 2 --max-time 15 "$FARMACEUT_DEV_URL/" 2>/dev/null
}

dev_posluzitelj_pidovi() {
	# Hvata i `php -S host:port` i `php -d ... -S host:port`.
	local uzorak_host=${FARMACEUT_DEV_HOST//./\\.}
	pgrep -f "[p]hp( .*)? -S ${uzorak_host}:${FARMACEUT_DEV_PORT}" || true
}

zaustavi_dev_posluzitelj() {
	local i
	local pidovi

	pidovi=$(dev_posluzitelj_pidovi)
	if [ -n "$pidovi" ]; then
		# shellcheck disable=SC2086
		kill $pidovi >/dev/null 2>&1 || true
	fi

	for i in $(seq 1 20); do
		pidovi=$(dev_posluzitelj_pidovi)
		if [ -z "$pidovi" ]; then
			break
		fi
		sleep 0.1
	done

	pidovi=$(dev_posluzitelj_pidovi)
	if [ -n "$pidovi" ]; then
		# shellcheck disable=SC2086
		kill -9 $pidovi >/dev/null 2>&1 || true
	fi

	rm -f "$FARMACEUT_DEV_SERVER_PID"
}

pokreni_dev_posluzitelj() {
	# Jedan proces php -S pada pod naletom zahtjeva. Više radnika drži pregled stabilnim.
	# Novi session da poslužitelj ne ovisi o terminalu koji ga je pokrenuo.
	# 9>&- da php i radnici ne naslijede zaključavanje restarta.
	PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}" setsid php -d memory_limit=512M -S "${FARMACEUT_DEV_HOST}:${FARMACEUT_DEV_PORT}" -t "$FARMACEUT_DEV_DIR" "$ALATI_DIR/router-dev.php" >>"$FARMACEUT_DEV_SERVER_LOG" 2>&1 < /dev/null 9>&- &
	echo $! > "$FARMACEUT_DEV_SERVER_PID"
}

cekaj_dev_posluzitelj() {
	local kraj=$((SECONDS + 45))
	while [ "$SECONDS" -lt "$kraj" ]; do
		if dev_posluzitelj_zdrav; then
			sleep 0.2
			if dev_posluzitelj_zdrav; then
				return 0
			fi
		fi
		sleep 0.5
	done
	return 1
}

osiguraj_dev_posluzitelj() {
	if dev_posluzitelj_zdrav; then
		return 0
	fi

	# Jedan restart odjednom: watchdog i Playwright ne smiju dizati dva poslužitelja.
	# Čekanje je dulje od jednog pokušaja dizanja, jer health check može trajati.
	(
		if ! flock -w 180 9; then
			if dev_posluzitelj_zdrav; then
				exit 0
			fi
			echo "Zaključavanje restarta PHP poslužitelja nije uspjelo." >&2
			exit 1
		fi

		if dev_posluzitelj_zdrav; then
			exit 0
		fi

		local pokusaj
		for pokusaj in 1 2 3; do
			echo "PHP poslužitelj ne odgovara, ponovno ga pokrećem." >>"$FARMACEUT_DEV_SERVER_LOG"
			zaustavi_dev_posluzitelj
			pokreni_dev_posluzitelj
			if cekaj_dev_posluzitelj; then
				exit 0
			fi
		done

		echo "Razvojna stranica ne odgovara na ${FARMACEUT_DEV_URL}/" >&2
		if [ -f "$FARMACEUT_DEV_SERVER_LOG" ]; then
			echo "---- PHP poslužitelj ----" >&2
			cat "$FARMACEUT_DEV_SERVER_LOG" >&2
		fi
		exit 1
	) 9>"$FARMACEUT_DEV_SERVER_LOCK"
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
