<?php
/**
 * Plaćanje, dostava i pogodnosti kupnje.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_proizvod = isset( $args['proizvod'] ) && $args['proizvod'] instanceof WC_Product ? $args['proizvod'] : null;
if ( ! $farmaceut_proizvod ) {
	return;
}

$farmaceut_dostava = farmaceut_pdp_dostava( $farmaceut_proizvod );
?>
<section class="pdp-pogodnosti" aria-label="<?php esc_attr_e( 'Pogodnosti kupnje', 'farmaceut' ); ?>">
	<div class="pdp-placanje">
		<p class="pdp-placanje__naslov"><?php esc_html_e( '100% sigurno plaćanje', 'farmaceut' ); ?></p>
		<ul class="pdp-placanje__popis">
			<li><?php farmaceut_slika( 'pay-gpay-g.svg', 12, 12, '', '' ); ?><?php farmaceut_slika( 'pay-gpay-pay.svg', 18, 10, 'Google Pay', '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-apple.svg', 40, 27, 'Apple Pay', '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-paypal.svg', 24, 16, 'PayPal', '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-keks.webp', 31, 14, 'KeksPay', '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-bank.svg', 18, 18, __( 'Bankovna uplata', 'farmaceut' ), '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-cash.svg', 18, 18, __( 'Pouzeće', 'farmaceut' ), '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-amex.svg', 40, 27, 'American Express', '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-diners.svg', 24, 16, 'Diners Club', '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-visa.svg', 40, 27, 'Visa', '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-discover.svg', 32, 16, 'Discover', '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-maestro.svg', 28, 16, 'Maestro', '' ); ?></li>
			<li><?php farmaceut_slika( 'pay-mastercard.svg', 28, 16, 'Mastercard', '' ); ?></li>
		</ul>
	</div>

	<p class="pdp-dostava" data-pdp-dostava <?php echo '' === $farmaceut_dostava ? 'hidden' : ''; ?>>
		<?php farmaceut_ikona( 'truck-01.svg', 24, 24 ); ?>
		<span>
			<span class="pdp-dostava__natpis"><?php esc_html_e( 'Očekivana dostava:', 'farmaceut' ); ?></span>
			<span class="pdp-dostava__raspon" data-pdp-dostava-raspon><?php echo esc_html( $farmaceut_dostava ); ?></span>
		</span>
	</p>

	<ul class="pdp-pogodnosti__popis">
		<li>
			<?php farmaceut_ikona( 'korist-dostava.svg', 24, 24 ); ?>
			<span>
				<span class="pdp-pogodnosti__naslov"><?php esc_html_e( 'Besplatna dostava', 'farmaceut' ); ?></span>
				<span class="pdp-pogodnosti__opis"><?php esc_html_e( 'Za sve narudžbe iznad 40 €', 'farmaceut' ); ?></span>
			</span>
		</li>
		<li>
			<?php farmaceut_ikona( 'korist-povrat.svg', 24, 24 ); ?>
			<span>
				<span class="pdp-pogodnosti__naslov"><?php esc_html_e( 'Siguran povrat do 14 dana', 'farmaceut' ); ?></span>
				<span class="pdp-pogodnosti__opis"><?php esc_html_e( 'Bez dodatnih pitanja', 'farmaceut' ); ?></span>
			</span>
		</li>
		<li>
			<?php farmaceut_ikona( 'check-circle-broken.svg', 24, 24 ); ?>
			<span>
				<span class="pdp-pogodnosti__naslov"><?php esc_html_e( 'Provjereni proizvodi', 'farmaceut' ); ?></span>
				<span class="pdp-pogodnosti__opis"><?php esc_html_e( 'Odabir magistra farmacije', 'farmaceut' ); ?></span>
			</span>
		</li>
	</ul>
</section>
