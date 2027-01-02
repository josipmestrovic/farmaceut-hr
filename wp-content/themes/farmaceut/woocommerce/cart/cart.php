<?php
/**
 * Stranica košarice.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_sazetak = farmaceut_kosarica_sazetak();
$farmaceut_broj    = (int) $farmaceut_sazetak['broj'];
$farmaceut_gost    = ! is_user_logged_in();
$farmaceut_raspon  = farmaceut_kosarica_raspon_dostave();
$farmaceut_rok     = farmaceut_kosarica_rok_dostave();
$farmaceut_dostava = farmaceut_stanje_dostave();

do_action( 'woocommerce_before_cart' );
?>
<div class="kosarica-stranica" data-kosarica>
	<?php farmaceut_kosarica_ispisi_obavijesti(); ?>
	<div class="kosarica-stranica__vrh">
		<div class="kosarica-stranica__naslov-red">
			<h1 class="kosarica-stranica__naslov"><?php esc_html_e( 'Košarica', 'farmaceut' ); ?></h1>
			<?php if ( $farmaceut_gost ) : ?>
				<button class="kosarica-ikona" type="button" data-kosarica-callout aria-haspopup="dialog" aria-controls="kosarica-callout" aria-expanded="false">
					<span class="kosarica-ikona__krug"><?php farmaceut_ikona( 'alert-circle.svg', 18, 18 ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Sačuvaj proizvode u košarici', 'farmaceut' ); ?></span>
				</button>
			<?php endif; ?>
		</div>
		<?php if ( is_array( $farmaceut_dostava ) ) : ?>
			<div class="kosarica-stranica__dostava" data-kosarica-dostava>
				<?php get_template_part( 'template-parts/kosarica-dostava', null, array( 'dostava' => $farmaceut_dostava ) ); ?>
			</div>
		<?php endif; ?>
		<?php if ( '' !== $farmaceut_raspon || is_array( $farmaceut_rok ) ) : ?>
			<div class="kosarica-obavijesti kosarica-obavijesti--vrh" data-kosarica-obavijesti>
				<?php
				get_template_part(
					'template-parts/kosarica-obavijesti',
					null,
					array(
						'raspon' => $farmaceut_raspon,
						'rok'    => $farmaceut_rok,
					)
				);
				?>
			</div>
		<?php endif; ?>
	</div>

	<div class="kosarica-stranica__tijelo">
		<div class="kosarica-stranica__stavke">
			<div class="kosarica-alatna">
				<div class="kosarica-alatna__broj">
					<button class="kosarica-ikona" type="button" data-kosarica-isprazni aria-haspopup="dialog" aria-controls="ukloni-kosaricu" aria-expanded="false">
						<span class="kosarica-ikona__krug kosarica-ikona__krug--cetvrt"><?php farmaceut_ikona( 'trash-01.svg', 18, 18 ); ?></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Ukloni sve proizvode', 'farmaceut' ); ?></span>
					</button>
					<p class="kosarica-alatna__tekst">
						<strong data-kosarica-broj><?php echo esc_html( (string) $farmaceut_broj ); ?></strong>
						<span><?php echo esc_html( farmaceut_kosarica_mnozina_proizvoda( $farmaceut_broj ) ); ?></span>
					</p>
				</div>
				<button class="gumb gumb--outline kosarica-alatna__kupon" type="button" data-kosarica-kupon-otvori aria-haspopup="dialog" aria-controls="promo-kod" aria-expanded="false">
					<?php esc_html_e( 'Dodaj kod za popust', 'farmaceut' ); ?>
				</button>
			</div>
			<noscript>
				<form class="kosarica-kupon-bez-js" method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
					<?php wp_nonce_field( 'farmaceut-kupon', 'farmaceut_kupon_nonce' ); ?>
					<label class="screen-reader-text" for="kosarica-kupon-bez-js"><?php esc_html_e( 'Kod za popust', 'farmaceut' ); ?></label>
					<input id="kosarica-kupon-bez-js" class="polje__unos" type="text" name="farmaceut_kupon" autocomplete="off" placeholder="<?php esc_attr_e( 'npr. ZIMA20', 'farmaceut' ); ?>">
					<?php if ( '' !== farmaceut_kosarica_primijenjeni_kupon() ) : ?>
						<button class="gumb gumb--outline" type="submit" name="farmaceut_kupon_akcija" value="ukloni"><?php esc_html_e( 'Ukloni kod', 'farmaceut' ); ?></button>
					<?php else : ?>
						<button class="gumb" type="submit" name="farmaceut_kupon_akcija" value="primijeni"><?php esc_html_e( 'Primijeni', 'farmaceut' ); ?></button>
					<?php endif; ?>
				</form>
			</noscript>

			<form class="kosarica-stavke" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post" data-kosarica-stavke>
				<?php do_action( 'woocommerce_before_cart_contents' ); ?>
				<?php
				foreach ( WC()->cart->get_cart() as $farmaceut_kljuc => $farmaceut_stavka ) {
					get_template_part(
						'template-parts/kosarica-stavka',
						null,
						array(
							'kljuc'  => $farmaceut_kljuc,
							'stavka' => $farmaceut_stavka,
						)
					);
				}
				?>
				<?php do_action( 'woocommerce_cart_contents' ); ?>
				<?php do_action( 'woocommerce_after_cart_contents' ); ?>
				<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
			</form>
		</div>

		<aside class="kosarica-sazetak" data-kosarica-sazetak>
			<?php get_template_part( 'template-parts/kosarica-sazetak', null, array( 'sazetak' => $farmaceut_sazetak ) ); ?>
		</aside>
	</div>

	<?php if ( '' !== $farmaceut_raspon || is_array( $farmaceut_rok ) ) : ?>
		<div class="kosarica-obavijesti kosarica-obavijesti--dno">
			<?php
			get_template_part(
				'template-parts/kosarica-obavijesti',
				null,
				array(
					'raspon' => $farmaceut_raspon,
					'rok'    => $farmaceut_rok,
				)
			);
			?>
		</div>
	<?php endif; ?>

	<?php do_action( 'woocommerce_cart_collaterals' ); ?>

	<div class="kosarica-sticky" data-kosarica-sticky>
		<p class="kosarica-sticky__cijena">
			<span><?php esc_html_e( 'Ukupna cijena:', 'farmaceut' ); ?></span>
			<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['ukupno'] ) ); ?></strong>
		</p>
		<div class="kosarica-sticky__akcije">
			<button class="gumb gumb--outline kosarica-sticky__detalji" type="button" data-kosarica-detalji aria-haspopup="dialog" aria-controls="kosarica-detalji" aria-expanded="false">
				<span><?php esc_html_e( 'Detalji', 'farmaceut' ); ?></span>
				<?php farmaceut_ikona( 'chevron-up.svg', 18, 18 ); ?>
			</button>
			<a class="gumb kosarica-sticky__blagajna" href="<?php echo esc_url( wc_get_checkout_url() ); ?>" data-kosarica-blagajna>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of products */
						__( 'Idi na blagajnu (%d)', 'farmaceut' ),
						$farmaceut_broj
					)
				);
				?>
			</a>
		</div>
	</div>
</div>
<?php
do_action( 'woocommerce_after_cart' );
