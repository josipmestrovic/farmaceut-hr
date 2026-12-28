<?php
/**
 * Prazna košarica.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_before_cart' );
?>
<div class="kosarica-stranica kosarica-stranica--prazna" data-kosarica>
	<?php farmaceut_kosarica_ispisi_obavijesti(); ?>
	<h1 class="kosarica-stranica__naslov"><?php esc_html_e( 'Košarica', 'farmaceut' ); ?></h1>
	<p class="kosarica-prazna__tekst"><?php esc_html_e( 'Košarica je prazna.', 'farmaceut' ); ?></p>
	<a class="gumb" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Nastavi kupnju', 'farmaceut' ); ?></a>
</div>
<?php
do_action( 'woocommerce_after_cart' );
