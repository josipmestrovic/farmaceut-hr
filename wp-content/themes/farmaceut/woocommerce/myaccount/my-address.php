<?php
/**
 * Popis adresa.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 9.3.0
 */

defined( 'ABSPATH' ) || exit;

$farmaceut_korisnik = get_current_user_id();
$farmaceut_vrste    = array(
	'shipping' => __( 'Adresa za dostavu', 'farmaceut' ),
	'billing'  => __( 'Adresa za naplatu', 'farmaceut' ),
);
?>
<div class="racun-adrese">
	<?php foreach ( $farmaceut_vrste as $farmaceut_vrsta => $farmaceut_naslov ) : ?>
		<?php
		$farmaceut_unesena = farmaceut_racun_adresa_unesena( $farmaceut_korisnik, $farmaceut_vrsta );
		$farmaceut_redovi  = $farmaceut_unesena ? farmaceut_racun_adresa_redovi( $farmaceut_korisnik, $farmaceut_vrsta ) : array();
		?>
		<section class="racun-adrese__blok">
			<div class="racun-adrese__zaglavlje">
				<h2><?php echo esc_html( $farmaceut_naslov ); ?></h2>
				<a class="gumb gumb--outline racun-adrese__uredi" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', $farmaceut_vrsta ) ); ?>">
					<?php echo $farmaceut_unesena ? esc_html__( 'Uredi', 'farmaceut' ) : esc_html__( 'Dodaj', 'farmaceut' ); ?>
					<?php farmaceut_ikona( 'edit-05.svg', 18, 18 ); ?>
				</a>
			</div>
			<?php if ( $farmaceut_redovi ) : ?>
				<address class="racun-adresa">
					<?php foreach ( $farmaceut_redovi as $farmaceut_red ) : ?>
						<span><?php echo esc_html( $farmaceut_red ); ?></span>
					<?php endforeach; ?>
				</address>
			<?php else : ?>
				<p><?php esc_html_e( 'Ova adresa još nije unesena.', 'farmaceut' ); ?></p>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>
</div>
