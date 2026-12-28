<?php
/**
 * Načini plaćanja na blagajni.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_nacini    = WC()->payment_gateways() ? WC()->payment_gateways()->get_available_payment_gateways() : array();
$farmaceut_paketomat = farmaceut_blagajna_odabran_paketomat();
$farmaceut_kartica   = '';
foreach ( $farmaceut_nacini as $farmaceut_id => $farmaceut_nacin ) {
	if ( farmaceut_blagajna_je_kartica( (string) $farmaceut_id, (string) $farmaceut_nacin->get_title() ) ) {
		$farmaceut_kartica = (string) $farmaceut_id;
		break;
	}
}
$farmaceut_odabrano = WC()->session ? (string) WC()->session->get( 'chosen_payment_method' ) : '';
if ( '' === $farmaceut_odabrano && '' !== $farmaceut_kartica ) {
	$farmaceut_odabrano = $farmaceut_kartica;
}
?>
<div id="payment" class="woocommerce-checkout-payment blagajna-placanje">
	<?php if ( empty( $farmaceut_nacini ) ) : ?>
		<p class="blagajna-sekcija__pomoc"><?php esc_html_e( 'Trenutno nema dostupnog načina plaćanja.', 'farmaceut' ); ?></p>
	<?php else : ?>
		<ul class="blagajna-placanje__popis">
			<?php
			$farmaceut_prvi = true;
			foreach ( $farmaceut_nacini as $farmaceut_id => $farmaceut_nacin ) :
				$farmaceut_id = (string) $farmaceut_id;
				if ( '' !== farmaceut_blagajna_novcanik( $farmaceut_id ) ) {
					continue;
				}
				$farmaceut_je_cod     = 'cod' === $farmaceut_id;
				$farmaceut_je_odabran = $farmaceut_odabrano === $farmaceut_id || ( '' === $farmaceut_odabrano && $farmaceut_prvi && ! ( $farmaceut_je_cod && $farmaceut_paketomat ) );
				if ( $farmaceut_je_cod && $farmaceut_paketomat ) {
					$farmaceut_je_odabran = false;
				}
				$farmaceut_prvi = false;
				?>
				<li class="blagajna-placanje__stavka<?php echo $farmaceut_je_cod && $farmaceut_paketomat ? ' blagajna-placanje__stavka--onemogucena' : ''; ?>">
					<label class="blagajna-opcija<?php echo $farmaceut_je_odabran ? ' blagajna-opcija--odabrana' : ''; ?>">
						<input id="payment_method_<?php echo esc_attr( $farmaceut_id ); ?>" class="input-radio" type="radio" name="payment_method" value="<?php echo esc_attr( $farmaceut_id ); ?>" <?php checked( $farmaceut_je_odabran ); ?> <?php echo $farmaceut_je_cod && $farmaceut_paketomat ? 'data-blagajna-cod-blok' : ''; ?>>
						<span class="blagajna-opcija__naziv">
							<?php
							if ( 'bacs' === $farmaceut_id ) {
								esc_html_e( 'Općom uplatnicom / internet bankarstvom', 'farmaceut' );
							} elseif ( $farmaceut_je_cod ) {
								esc_html_e( 'Pouzećem', 'farmaceut' );
							} elseif ( farmaceut_blagajna_je_kartica( $farmaceut_id, (string) $farmaceut_nacin->get_title() ) ) {
								esc_html_e( 'Kreditnom karticom', 'farmaceut' );
							} else {
								echo esc_html( $farmaceut_nacin->get_title() );
							}
							?>
						</span>
					</label>
					<?php if ( $farmaceut_je_cod && $farmaceut_paketomat ) : ?>
						<button class="blagajna-ikona" type="button" data-blagajna-pouzece aria-haspopup="dialog" aria-controls="blagajna-pouzece">
							<span class="blagajna-ikona__krug"><?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?></span>
							<span class="screen-reader-text"><?php esc_html_e( 'Zašto pouzeće nije dostupno', 'farmaceut' ); ?></span>
						</button>
					<?php endif; ?>
					<?php if ( $farmaceut_nacin->has_fields() ) : ?>
						<div class="payment_box payment_method_<?php echo esc_attr( $farmaceut_id ); ?>" <?php echo $farmaceut_je_odabran ? '' : 'hidden'; ?>>
							<?php $farmaceut_nacin->payment_fields(); ?>
						</div>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
		$farmaceut_novcanici = array();
		foreach ( $farmaceut_nacini as $farmaceut_id => $farmaceut_nacin ) {
			$farmaceut_vrsta = farmaceut_blagajna_novcanik( (string) $farmaceut_id );
			if ( '' !== $farmaceut_vrsta ) {
				$farmaceut_novcanici[ $farmaceut_vrsta ] = $farmaceut_nacin;
			}
		}
		?>
		<?php if ( $farmaceut_novcanici ) : ?>
			<div class="blagajna-novcanik">
				<p class="blagajna-novcanik__naslov"><?php esc_html_e( 'Ili plati digitalnim novčanikom', 'farmaceut' ); ?></p>
				<?php foreach ( $farmaceut_novcanici as $farmaceut_vrsta => $farmaceut_nacin ) : ?>
					<label class="blagajna-opcija<?php echo $farmaceut_odabrano === (string) $farmaceut_nacin->id ? ' blagajna-opcija--odabrana' : ''; ?>" <?php echo 'apple' === $farmaceut_vrsta ? 'data-blagajna-apple hidden' : ''; ?>>
						<input id="payment_method_<?php echo esc_attr( $farmaceut_nacin->id ); ?>" class="input-radio" type="radio" name="payment_method" value="<?php echo esc_attr( $farmaceut_nacin->id ); ?>" <?php checked( $farmaceut_odabrano, (string) $farmaceut_nacin->id ); ?>>
						<span class="blagajna-opcija__naziv"><?php echo esc_html( $farmaceut_nacin->get_title() ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
	<div class="form-row place-order">
		<noscript><?php esc_html_e( 'Za narudžbu uključi JavaScript.', 'farmaceut' ); ?></noscript>
		<?php do_action( 'woocommerce_review_order_before_submit' ); ?>
		<button type="submit" class="button alt screen-reader-text blagajna-posalji" name="woocommerce_checkout_place_order" id="place_order" value="<?php esc_attr_e( 'Plati i naruči', 'farmaceut' ); ?>"><?php esc_html_e( 'Plati i naruči', 'farmaceut' ); ?></button>
		<?php do_action( 'woocommerce_review_order_after_submit' ); ?>
	</div>
</div>
