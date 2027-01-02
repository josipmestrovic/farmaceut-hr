#!/usr/bin/env bash
# Priprema lokalne WordPress + WooCommerce razvojne stranice.
# Baza je farmaceut_dev, odvojena od testne baze farmaceut_test.

set -euo pipefail

ALATI_DIR=$(cd "$(dirname "$0")" && pwd)
# shellcheck source=zajednicko.sh
source "$ALATI_DIR/zajednicko.sh"

pokreni_mysql

mkdir -p "$FARMACEUT_DEV_DIR"
PRIJAVA_DATOTEKA="$FARMACEUT_DEV_DIR/.lokalne-prijave"

if [ ! -f "$FARMACEUT_DEV_DIR/wp-settings.php" ]; then
	echo "Preuzimam WordPress ${FARMACEUT_WP_VERSION} (hr)..."
	wp core download \
		--path="$FARMACEUT_DEV_DIR" \
		--version="$FARMACEUT_WP_VERSION" \
		--locale=hr \
		--force
fi

if [ ! -f "$FARMACEUT_DEV_DIR/wp-config.php" ]; then
	mysql --protocol=tcp -h "$FARMACEUT_DB_HOST" -u"$FARMACEUT_DB_USER" -p"$FARMACEUT_DB_PASS" \
		--execute="CREATE DATABASE IF NOT EXISTS \`${FARMACEUT_DEV_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

	wp config create \
		--path="$FARMACEUT_DEV_DIR" \
		--dbname="$FARMACEUT_DEV_DB" \
		--dbuser="$FARMACEUT_DB_USER" \
		--dbpass="$FARMACEUT_DB_PASS" \
		--dbhost="$FARMACEUT_DB_HOST" \
		--dbcharset=utf8mb4 \
		--locale=hr \
		--skip-check \
		--force \
		--extra-php <<'PHP'
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'FS_METHOD', 'direct' );
PHP
fi

# Zaštita: razvojni config ne smije pokazivati na testnu bazu.
if grep -q "farmaceut_test" "$FARMACEUT_DEV_DIR/wp-config.php"; then
	echo "Zaštita: wp-config.php razvojne stranice spominje farmaceut_test." >&2
	exit 1
fi

mkdir -p "$FARMACEUT_DEV_DIR/wp-content/themes" "$FARMACEUT_DEV_DIR/wp-content/plugins"
ln -sfn "$REPO_ROOT/wp-content/themes/farmaceut" "$FARMACEUT_DEV_DIR/wp-content/themes/farmaceut"
ln -sfn "$REPO_ROOT/wp-content/plugins/farmaceut-cjenik" "$FARMACEUT_DEV_DIR/wp-content/plugins/farmaceut-cjenik"
ln -sfn "$REPO_ROOT/wp-content/plugins/farmaceut-shop" "$FARMACEUT_DEV_DIR/wp-content/plugins/farmaceut-shop"
ln -sfn "$REPO_ROOT/wp-content/plugins/farmaceut-wishlist" "$FARMACEUT_DEV_DIR/wp-content/plugins/farmaceut-wishlist"
ln -sfn "$REPO_ROOT/wp-content/plugins/farmaceut-dostava" "$FARMACEUT_DEV_DIR/wp-content/plugins/farmaceut-dostava"

if [ ! -f "$PRIJAVA_DATOTEKA" ]; then
	LOZINKA=$(php -r 'echo bin2hex(random_bytes(8));')
	umask 077
	cat > "$PRIJAVA_DATOTEKA" <<EOF
URL=${FARMACEUT_DEV_URL}
ADMIN_URL=${FARMACEUT_DEV_URL}/wp-admin/
KORISNIK=farmaceut
LOZINKA=${LOZINKA}
EOF
fi

# shellcheck disable=SC1090
source "$PRIJAVA_DATOTEKA"

if ! wp_dev core is-installed >/dev/null 2>&1; then
	wp_dev core install \
		--url="$FARMACEUT_DEV_URL" \
		--title="Farmaceut.hr" \
		--admin_user="$KORISNIK" \
		--admin_password="$LOZINKA" \
		--admin_email="dev@farmaceut.local" \
		--skip-email \
		--locale=hr
fi

# WordPress je već skinut na hrvatskom. Dodatni jezični paket nije obavezan.
if [ ! -f "$FARMACEUT_DEV_DIR/wp-content/languages/hr.mo" ]; then
	CORE_LANG_ZIP="/tmp/wordpress-${FARMACEUT_WP_VERSION}-hr.zip"
	mkdir -p "$FARMACEUT_DEV_DIR/wp-content/languages"
	if curl -fsSL "https://downloads.wordpress.org/translation/core/${FARMACEUT_WP_VERSION}/hr.zip" -o "$CORE_LANG_ZIP"; then
		unzip -qo "$CORE_LANG_ZIP" -d "$FARMACEUT_DEV_DIR/wp-content/languages"
	fi
fi
postavi_opciju WPLANG hr
postavi_opciju blogname "Farmaceut.hr"
postavi_opciju blogdescription "Lokalna razvojna stranica"
postavi_opciju timezone_string "Europe/Zagreb"
postavi_opciju date_format "j. n. Y."
postavi_opciju time_format "H:i"
postavi_opciju start_of_week 1
wp_dev rewrite structure '/%postname%/' --hard >/dev/null

# WP-CLI na WordPressu 7.1 zna pasti pri preuzimanju plugina ("Nije unesen valjani URL").
# Zato paket skidamo curlom i instaliramo iz lokalne datoteke.
WC_ZIP="/tmp/woocommerce-${FARMACEUT_WC_VERSION}.zip"
TRENUTNI_WC=""
if [ -f "$FARMACEUT_DEV_DIR/wp-content/plugins/woocommerce/woocommerce.php" ]; then
	TRENUTNI_WC=$(wp_dev plugin get woocommerce --field=version 2>/dev/null || true)
fi
if [ "$TRENUTNI_WC" != "$FARMACEUT_WC_VERSION" ]; then
	echo "Preuzimam WooCommerce ${FARMACEUT_WC_VERSION}..."
	curl -fsSL "https://downloads.wordpress.org/plugin/woocommerce.${FARMACEUT_WC_VERSION}.zip" -o "$WC_ZIP"
	wp_dev plugin install "$WC_ZIP" --force
fi

wp_dev plugin activate woocommerce

# WooCommerce nakon aktivacije postavi _wc_activation_redirect.
# Prvi WP-CLI poziv koji učita wp-admin tada napravi wp_safe_redirect i izađe
# bez poruke, pa se naredba ne izvrši. Obriši transient prije aktivacije teme.
wp_dev transient delete _wc_activation_redirect >/dev/null || true

WC_LANG_DIR="$FARMACEUT_DEV_DIR/wp-content/languages/plugins"
mkdir -p "$WC_LANG_DIR"
if [ ! -f "$WC_LANG_DIR/woocommerce-hr.mo" ]; then
	WC_LANG_ZIP="/tmp/woocommerce-${FARMACEUT_WC_VERSION}-hr.zip"
	if curl -fsSL "https://downloads.wordpress.org/translation/plugin/woocommerce/${FARMACEUT_WC_VERSION}/hr.zip" -o "$WC_LANG_ZIP"; then
		unzip -qo "$WC_LANG_ZIP" -d "$WC_LANG_DIR"
	fi
fi
wp_dev theme activate farmaceut
AKTIVNA_TEMA=$(wp_dev option get stylesheet)
if [ "$AKTIVNA_TEMA" != "farmaceut" ]; then
	echo "Tema farmaceut nije aktivna (aktivna: ${AKTIVNA_TEMA})." >&2
	exit 1
fi
wp_dev plugin activate farmaceut-cjenik
wp_dev plugin activate farmaceut-shop
wp_dev plugin activate farmaceut-wishlist
wp_dev plugin activate farmaceut-dostava
wp_dev option update wc_feature_woocommerce_brands_enabled yes >/dev/null

# WooCommerce stranice, valuta i hrvatski prikaz cijena.
wp_dev wc tool run install_pages --user="$KORISNIK" >/dev/null || true
postavi_opciju woocommerce_currency EUR
postavi_opciju woocommerce_currency_pos right_space
postavi_opciju woocommerce_price_decimal_sep ','
postavi_opciju woocommerce_price_thousand_sep '.'
postavi_opciju woocommerce_price_num_decimals 2
postavi_opciju woocommerce_default_country 'HR'
postavi_opciju woocommerce_store_address 'Ilica 1'
postavi_opciju woocommerce_store_city 'Zagreb'
postavi_opciju woocommerce_store_postcode '10000'
postavi_opciju woocommerce_calc_taxes no
postavi_opciju woocommerce_coming_soon no
postavi_opciju woocommerce_enable_myaccount_registration yes
postavi_opciju woocommerce_registration_generate_username no
postavi_opciju woocommerce_registration_generate_password no
if ! wp_dev user get pregled --field=ID >/dev/null 2>&1; then
	wp_dev user create pregled pregled@example.test --role=customer --user_pass='PregledRacun1!' --first_name=Pero --last_name=Peric >/dev/null
fi
postavi_opciju woocommerce_store_pages_only no
postavi_opciju woocommerce_demo_store no
# WooCommerce 11 više ne sprema staru opciju. Skrivanje liste ide preko novog naziva.
wp_dev option update woocommerce_task_list_hidden_lists '["setup","extended"]' --format=json >/dev/null || true
wp_dev option update woocommerce_onboarding_profile '{"skipped":true}' --format=json >/dev/null || true
postavi_opciju blog_public 0

# Na razvojnoj stranici uključi Omnibus da se vidi prekrižena najniža cijena.
wp_dev eval '$s = get_option( "farmaceut_cjenik_postavke", array() ); if ( ! is_array( $s ) ) { $s = array(); } $s["omnibus_aktivan"] = "1"; update_option( "farmaceut_cjenik_postavke", $s );' >/dev/null

# Početna ostaje jednostavna WordPress stranica. Izgled trgovine dolazi kasnije.
POCETNA_ID=$(wp_dev post list --post_type=page --name=pocetna --field=ID --format=ids)
if [ -z "$POCETNA_ID" ]; then
	POCETNA_ID=$(wp_dev post create \
		--post_type=page \
		--post_status=publish \
		--post_title='Početna' \
		--post_name=pocetna \
		--post_content='Ovo je lokalna razvojna stranica Farmaceut.hr. Tema i plugin su uključeni. Izgled trgovine iz Figme dolazi u sljedećim koracima.' \
		--porcelain)
fi
postavi_opciju show_on_front page
postavi_opciju page_on_front "$POCETNA_ID"

DIZAJN_ID=$(wp_dev post list --post_type=page --name=dizajn-sustav --field=ID --format=ids)
if [ -z "$DIZAJN_ID" ]; then
	DIZAJN_ID=$(wp_dev post create \
		--post_type=page \
		--post_status=publish \
		--post_title='Dizajn sustav' \
		--post_name=dizajn-sustav \
		--porcelain)
fi
wp_dev post meta update "$DIZAJN_ID" _wp_page_template page-dizajn-sustav.php >/dev/null

# Pravne i info stranice za predložak tekstualnog sadržaja.
osiguraj_stranicu() {
	local slug=$1
	local naslov=$2
	local id
	id=$(wp_dev post list --post_type=page --name="$slug" --post_status=any --field=ID --format=ids)
	if [ -z "$id" ]; then
		wp_dev post create \
			--post_type=page \
			--post_status=publish \
			--post_title="$naslov" \
			--post_name="$slug" \
			--post_content="<p>Sadržaj stranice ${naslov} bit će dopunjen prije javnog pokretanja.</p>" \
			--porcelain >/dev/null
	else
		wp_dev post update "$id" --post_status=publish --post_title="$naslov" >/dev/null
	fi
}
osiguraj_stranicu uvjeti-poslovanja 'Uvjeti poslovanja'
osiguraj_stranicu uvjeti-koristenja 'Uvjeti korištenja'
osiguraj_stranicu pravila-privatnosti 'Politika privatnosti'
osiguraj_stranicu politika-kolacica 'Politika kolačića'
osiguraj_stranicu dostava 'Dostava'
osiguraj_stranicu refund_returns 'Povrati i reklamacije'

# WooCommerce stranicama dodijeli predložak koji minimalna tema nema.
# Vrati zadani predložak prije izmjene naslova, inače wp post update padne.
for kljuc in woocommerce_shop_page_id woocommerce_cart_page_id woocommerce_checkout_page_id woocommerce_myaccount_page_id woocommerce_terms_page_id; do
	STRANICA_ID=$(wp_dev option get "$kljuc" 2>/dev/null || true)
	if [ -n "$STRANICA_ID" ] && [ "$STRANICA_ID" != "0" ]; then
		wp_dev post meta update "$STRANICA_ID" _wp_page_template default >/dev/null
	fi
done

TRGOVINA_ID=$(wp_dev option get woocommerce_shop_page_id)
if [ -n "$TRGOVINA_ID" ] && [ "$TRGOVINA_ID" != "0" ]; then
	postavi_opciju page_on_front "$POCETNA_ID"
	wp_dev post update "$TRGOVINA_ID" --post_title='Trgovina' >/dev/null
fi

if ! wp_dev menu list --fields=slug --format=csv | grep -qx 'glavni-izbornik'; then
	wp_dev menu create "Glavni izbornik" >/dev/null
	wp_dev menu location assign glavni-izbornik glavni_izbornik >/dev/null || true
	wp_dev menu item add-post glavni-izbornik "$POCETNA_ID" >/dev/null
	if [ -n "$TRGOVINA_ID" ] && [ "$TRGOVINA_ID" != "0" ]; then
		wp_dev menu item add-post glavni-izbornik "$TRGOVINA_ID" >/dev/null
	fi
fi

bash "$ALATI_DIR/seed-dev-stranicu.sh"

echo "Razvojna stranica je spremna: ${FARMACEUT_DEV_URL}/"
echo "Prijava za lokalni admin je u ${PRIJAVA_DATOTEKA} (nije u gitu)."
