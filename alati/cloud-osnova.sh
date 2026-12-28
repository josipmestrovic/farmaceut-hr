#!/usr/bin/env bash
# Sistemski alati za cloud agente: PHP 8.2, Composer 2, MySQL 8.0, WP-CLI.
# Pokreće se kao baseInstall. Mora završiti i biti ponovljiv.

set -euo pipefail

PHP_VER='8.2.36-2+ubuntu24.04.1+deb.sury.org+1'
MYSQL_VER='8.0.46-0ubuntu0.24.04.6'
COMPOSER_VER='2.11.4'
COMPOSER_SHA256='564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de'
WPCLI_VER='3.0.1'
WPCLI_SHA256='9fa301a5a49818abc77f5a0c70656978487cefc53150c1abc3ac2562d733a161'

export DEBIAN_FRONTEND=noninteractive

php_ima_modul() {
	php -r "exit(extension_loaded('${1}') ? 0 : 1);"
}

php_nedostaju_moduli() {
	local modul
	if ! command -v php >/dev/null 2>&1; then
		return 0
	fi
	for modul in mysqli mbstring curl zip xml; do
		if ! php_ima_modul "$modul"; then
			return 0
		fi
	done
	return 1
}

treba_apt=0
if ! command -v php >/dev/null 2>&1 || ! php -r 'exit(PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION === 2 ? 0 : 1);'; then
	treba_apt=1
fi
if php_nedostaju_moduli; then
	treba_apt=1
fi
if ! command -v mysql >/dev/null 2>&1 || ! command -v mysqld >/dev/null 2>&1; then
	treba_apt=1
fi

if [ "$treba_apt" -eq 1 ]; then
	sudo apt-get update -qq
	sudo apt-get install -y -qq software-properties-common gnupg ca-certificates locales unzip curl
	if ! apt-cache show php8.2-cli >/dev/null 2>&1; then
		sudo add-apt-repository -y ppa:ondrej/php
		sudo apt-get update -qq
	fi
	sudo apt-get install -y -qq \
		"php8.2-cli=${PHP_VER}" \
		"php8.2-common=${PHP_VER}" \
		"php8.2-mysql=${PHP_VER}" \
		"php8.2-mbstring=${PHP_VER}" \
		"php8.2-xml=${PHP_VER}" \
		"php8.2-curl=${PHP_VER}" \
		"php8.2-zip=${PHP_VER}" \
		"php8.2-gd=${PHP_VER}" \
		"php8.2-intl=${PHP_VER}" \
		"php8.2-bcmath=${PHP_VER}" \
		"php8.2-soap=${PHP_VER}" \
		"php8.2-opcache=${PHP_VER}" \
		"mysql-server-8.0=${MYSQL_VER}" \
		"mysql-client-8.0=${MYSQL_VER}"
fi

if [ -x /usr/bin/php8.2 ]; then
	sudo update-alternatives --set php /usr/bin/php8.2 >/dev/null
fi

sudo sed -i 's/^# *hr_HR.UTF-8 UTF-8/hr_HR.UTF-8 UTF-8/' /etc/locale.gen
sudo locale-gen hr_HR.UTF-8 en_US.UTF-8 >/dev/null

if ! command -v composer >/dev/null 2>&1 || ! composer --version 2>/dev/null | grep -q "Composer version ${COMPOSER_VER}"; then
	tmp_composer=$(mktemp)
	curl -fsSL "https://getcomposer.org/download/${COMPOSER_VER}/composer.phar" -o "$tmp_composer"
	echo "${COMPOSER_SHA256}  ${tmp_composer}" | sha256sum -c -
	sudo install -m 0755 "$tmp_composer" /usr/local/bin/composer
	rm -f "$tmp_composer"
fi

if ! command -v wp >/dev/null 2>&1 || ! wp --version 2>/dev/null | grep -q "WP-CLI ${WPCLI_VER}"; then
	tmp_wp=$(mktemp)
	curl -fsSL "https://github.com/wp-cli/wp-cli/releases/download/v${WPCLI_VER}/wp-cli-${WPCLI_VER}.phar" -o "$tmp_wp"
	echo "${WPCLI_SHA256}  ${tmp_wp}" | sha256sum -c -
	sudo install -m 0755 "$tmp_wp" /usr/local/bin/wp
	rm -f "$tmp_wp"
fi

# MySQL u ovom VM-u često ne krene sam jer systemd nije PID 1.
if command -v service >/dev/null 2>&1; then
	sudo service mysql start >/dev/null 2>&1 || true
fi

spreman=0
for _ in $(seq 1 40); do
	if sudo mysqladmin --protocol=socket ping --silent >/dev/null 2>&1 || mysqladmin --protocol=tcp -h 127.0.0.1 -uroot -proot ping --silent >/dev/null 2>&1; then
		spreman=1
		break
	fi
	sleep 1
done
if [ "$spreman" -ne 1 ]; then
	echo "MySQL se nije pokrenuo tijekom osnovne instalacije." >&2
	exit 1
fi

if ! mysql --protocol=tcp -h 127.0.0.1 -uroot -proot -e 'SELECT 1' >/dev/null 2>&1; then
	sudo mysql --protocol=socket -uroot <<'SQL'
ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY 'root';
CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED WITH mysql_native_password BY 'root';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION;
FLUSH PRIVILEGES;
SQL
fi

php -v | head -n 1
for modul in mysqli mbstring curl zip xml; do
	if ! php_ima_modul "$modul"; then
		echo "Nedostaje PHP modul: ${modul}" >&2
		exit 1
	fi
	echo "PHP modul ${modul}: da"
done
composer --version
wp --version
mysql --protocol=tcp -h 127.0.0.1 -uroot -proot -N -e 'SELECT VERSION();'
echo "Osnovni alati su spremni."
