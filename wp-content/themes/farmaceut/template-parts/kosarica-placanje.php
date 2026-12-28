<?php
/**
 * Ikone plaćanja u sažetku košarice.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="kosarica-placanje">
	<p class="kosarica-placanje__naslov"><?php esc_html_e( '100% sigurno plaćanje', 'farmaceut' ); ?></p>
	<ul class="kosarica-placanje__popis">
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
