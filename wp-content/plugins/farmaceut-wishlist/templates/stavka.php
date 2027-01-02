<?php
/**
 * Stavka liste želja.
 *
 * @package Farmaceut_Wishlist
 *
 * @var WC_Product $farmaceut_wishlist_stavka Product.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $farmaceut_wishlist_stavka ) || ! $farmaceut_wishlist_stavka instanceof WC_Product ) {
	return;
}

$farmaceut_wishlist_id         = (int) $farmaceut_wishlist_stavka->get_id();
$farmaceut_wishlist_url        = get_permalink( $farmaceut_wishlist_id );
$farmaceut_wishlist_dostupan   = Farmaceut_Wishlist_Kosarica::dostupan( $farmaceut_wishlist_stavka );
$farmaceut_wishlist_zaliha_ima = Farmaceut_Wishlist_Kosarica::na_zalihi( $farmaceut_wishlist_stavka );
$farmaceut_wishlist_u_kos      = Farmaceut_Wishlist_Kosarica::kolicina_u_kosarici( $farmaceut_wishlist_id );
$farmaceut_wishlist_zaliha     = Farmaceut_Wishlist_Prikaz::zaliha( $farmaceut_wishlist_stavka );
$farmaceut_wishlist_izvor      = Farmaceut_Wishlist_Kosarica::proizvod_za_prikaz( $farmaceut_wishlist_stavka );
$farmaceut_wishlist_akcija     = $farmaceut_wishlist_izvor->is_on_sale();
$farmaceut_wishlist_cijena     = wc_price( (float) wc_get_price_to_display( $farmaceut_wishlist_izvor ) );
$farmaceut_wishlist_stara      = $farmaceut_wishlist_akcija ? wc_price( (float) wc_get_price_to_display( $farmaceut_wishlist_izvor, array( 'price' => $farmaceut_wishlist_izvor->get_regular_price() ) ) ) : '';
$farmaceut_wishlist_gumb       = ! $farmaceut_wishlist_dostupan
	? __( 'Trenutno nedostupno', 'farmaceut-wishlist' )
	: ( $farmaceut_wishlist_u_kos > 0 ? __( 'Dodaj još jedan', 'farmaceut-wishlist' ) : __( 'Dodaj u košaricu', 'farmaceut-wishlist' ) );
?>
<article class="lista-zelja-stavka" data-zelja-stavka data-dostupno="<?php echo $farmaceut_wishlist_zaliha_ima ? '1' : '0'; ?>">
	<a class="lista-zelja-stavka__sadrzaj" href="<?php echo esc_url( $farmaceut_wishlist_url ); ?>">
		<span class="lista-zelja-stavka__medij">
			<?php
			echo wp_kses_post(
				$farmaceut_wishlist_stavka->get_image(
					'woocommerce_thumbnail',
					array(
						'loading' => 'lazy',
						'alt'     => $farmaceut_wishlist_stavka->get_name(),
					)
				)
			);
			?>
			<?php if ( $farmaceut_wishlist_u_kos > 0 ) : ?>
				<span class="lista-zelja-stavka__u-kosarici">
					<?php
					if ( function_exists( 'farmaceut_ikona' ) ) {
						farmaceut_ikona( 'check-circle.svg', 18, 18 );
					}
					?>
					<strong><?php echo esc_html( (string) $farmaceut_wishlist_u_kos ); ?></strong>
					<span><?php esc_html_e( 'komada u košarici', 'farmaceut-wishlist' ); ?></span>
				</span>
			<?php endif; ?>
		</span>
		<span class="lista-zelja-stavka__detalji">
			<span class="lista-zelja-stavka__naziv"><?php echo esc_html( $farmaceut_wishlist_stavka->get_name() ); ?></span>
			<span class="lista-zelja-stavka__zaliha lista-zelja-stavka__zaliha--<?php echo esc_attr( $farmaceut_wishlist_zaliha['kljuc'] ); ?>">
				<span class="lista-zelja-stavka__tocka" aria-hidden="true"></span>
				<span>
					<?php echo esc_html( $farmaceut_wishlist_zaliha['tekst'] ); ?>
					<?php if ( '' !== $farmaceut_wishlist_zaliha['broj'] ) : ?>
						<strong><?php echo esc_html( $farmaceut_wishlist_zaliha['broj'] ); ?></strong>
					<?php endif; ?>
				</span>
			</span>
			<span class="lista-zelja-stavka__cijene">
				<span class="lista-zelja-stavka__cijena<?php echo $farmaceut_wishlist_akcija ? ' lista-zelja-stavka__cijena--akcija' : ''; ?>"><?php echo wp_kses_post( $farmaceut_wishlist_cijena ); ?></span>
				<?php if ( $farmaceut_wishlist_stara ) : ?>
					<span class="lista-zelja-stavka__stara"><?php echo wp_kses_post( $farmaceut_wishlist_stara ); ?></span>
				<?php endif; ?>
			</span>
		</span>
	</a>
	<div class="lista-zelja-stavka__akcije">
		<button class="lista-zelja__ikona" type="button" data-zelja-ukloni data-proizvod="<?php echo esc_attr( (string) $farmaceut_wishlist_id ); ?>">
			<span class="lista-zelja__ikona-okvir">
				<?php
				if ( function_exists( 'farmaceut_ikona' ) ) {
					farmaceut_ikona( 'trash-01.svg', 18, 18 );
				}
				?>
			</span>
			<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: product name */ __( 'Ukloni s liste želja: %s', 'farmaceut-wishlist' ), $farmaceut_wishlist_stavka->get_name() ) ); ?></span>
		</button>
		<button
			class="gumb gumb--outline lista-zelja-stavka__kosarica"
			type="button"
			data-zelja-kosarica
			data-proizvod="<?php echo esc_attr( (string) $farmaceut_wishlist_id ); ?>"
			<?php disabled( ! $farmaceut_wishlist_dostupan ); ?>
		>
			<span><?php echo esc_html( $farmaceut_wishlist_gumb ); ?></span>
			<?php
			if ( function_exists( 'farmaceut_ikona' ) ) {
				farmaceut_ikona( 'shopping-cart-01.svg', 18, 18 );
			}
			?>
		</button>
	</div>
	<?php if ( ! $farmaceut_wishlist_zaliha_ima && class_exists( 'Farmaceut_Zaliha' ) ) : ?>
		<button class="gumb gumb--outline lista-zelja-stavka__obavijest" type="button" data-zaliha-otvori>
			<?php esc_html_e( 'Obavijesti me', 'farmaceut-wishlist' ); ?>
		</button>
		<?php Farmaceut_Zaliha::ispisi_obrazac( $farmaceut_wishlist_stavka, 0, true ); ?>
	<?php endif; ?>
</article>
