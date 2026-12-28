<?php
/**
 * Potvrda narudžbe.
 *
 * @package Farmaceut
 *
 * @var WC_Order|false $order Order.
 */

defined( 'ABSPATH' ) || exit;

if ( $order instanceof WC_Order ) {
	farmaceut_potvrda_ocisti_sesiju( $order->get_id() );
	echo farmaceut_html_potvrde( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup je escapan u predlošku.
	return;
}
?>
<p><?php esc_html_e( 'Narudžba nije pronađena.', 'farmaceut' ); ?></p>
