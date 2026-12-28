<?php
/**
 * Potvrda zahtjeva za novu lozinku.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 3.9.0
 */

defined( 'ABSPATH' ) || exit;

wc_print_notice( esc_html__( 'Poruka za novu lozinku je poslana.', 'farmaceut' ) );
do_action( 'woocommerce_before_lost_password_confirmation_message' );
?>
<p><?php esc_html_e( 'Ako račun postoji, poveznica za novu lozinku stiže na e-mail. Pričekaj nekoliko minuta prije novog zahtjeva.', 'farmaceut' ); ?></p>
<?php
do_action( 'woocommerce_after_lost_password_confirmation_message' );
