<?php
/**
 * Sadržaj popupa Dodano u košaricu.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_stavka  = isset( $args['stavka'] ) && is_array( $args['stavka'] ) ? $args['stavka'] : array();
$farmaceut_dostava = isset( $args['dostava'] ) && is_array( $args['dostava'] ) ? $args['dostava'] : null;
$farmaceut_naziv   = isset( $farmaceut_stavka['naziv'] ) ? (string) $farmaceut_stavka['naziv'] : '';
?>
<?php if ( '' !== $farmaceut_naziv ) : ?>
	<div class="dodano__stavka">
		<div class="dodano__medij">
			<?php echo wp_kses_post( isset( $farmaceut_stavka['slika'] ) ? (string) $farmaceut_stavka['slika'] : '' ); ?>
		</div>
		<div class="dodano__detalji">
			<p class="dodano__naziv"><?php echo esc_html( $farmaceut_naziv ); ?></p>
			<?php if ( ! empty( $farmaceut_stavka['varijacija'] ) ) : ?>
				<p class="dodano__varijacija"><?php echo esc_html( (string) $farmaceut_stavka['varijacija'] ); ?></p>
			<?php endif; ?>
			<div class="dodano__cijene">
				<p class="dodano__kolicina"><?php echo esc_html( isset( $farmaceut_stavka['kolicina'] ) ? (string) $farmaceut_stavka['kolicina'] : '' ); ?></p>
				<p class="dodano__ukupno"><?php echo wp_kses_post( isset( $farmaceut_stavka['ukupno'] ) ? (string) $farmaceut_stavka['ukupno'] : '' ); ?></p>
			</div>
		</div>
	</div>
<?php endif; ?>
<?php if ( is_array( $farmaceut_dostava ) ) : ?>
	<div class="dodano-dostava">
		<?php if ( ! empty( $farmaceut_dostava['besplatno'] ) ) : ?>
			<p class="dodano-dostava__poruka">
				<span><?php esc_html_e( 'Imaš', 'farmaceut' ); ?></span>
				<strong><?php esc_html_e( 'besplatnu dostavu!', 'farmaceut' ); ?></strong>
				<?php farmaceut_ikona( 'thumbs-up.svg', 18, 18 ); ?>
			</p>
			<div class="dodano-dostava__traka" aria-hidden="true">
				<span class="dodano-dostava__ispuna dodano-dostava__ispuna--puna"></span>
			</div>
			<?php if ( (float) $farmaceut_dostava['ostatak'] <= 0 ) : ?>
				<p class="dodano-dostava__sazetak">
					<span><?php esc_html_e( 'Tvoja narudžba prelazi', 'farmaceut' ); ?></span>
					<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_dostava['prag'] ) ); ?></strong>
				</p>
			<?php else : ?>
				<p class="dodano-dostava__sazetak">
					<span><?php esc_html_e( 'Besplatnu dostavu daje kupon.', 'farmaceut' ); ?></span>
				</p>
			<?php endif; ?>
		<?php elseif ( ! empty( $farmaceut_dostava['kupon'] ) && (float) $farmaceut_dostava['ostatak'] <= 0 ) : ?>
			<p class="dodano-dostava__poruka">
				<span><?php esc_html_e( 'Za besplatnu dostavu potreban je kupon.', 'farmaceut' ); ?></span>
			</p>
			<div class="dodano-dostava__traka" aria-hidden="true">
				<span class="dodano-dostava__ispuna dodano-dostava__ispuna--puna"></span>
			</div>
		<?php else : ?>
			<p class="dodano-dostava__poruka">
				<span><?php esc_html_e( 'Još samo', 'farmaceut' ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_dostava['ostatak'] ) ); ?></strong>
				<span><?php esc_html_e( 'do', 'farmaceut' ); ?></span>
				<strong><?php esc_html_e( 'besplatne dostave.', 'farmaceut' ); ?></strong>
				<?php if ( ! empty( $farmaceut_dostava['treba_kupon'] ) ) : ?>
					<span><?php esc_html_e( 'Potreban je i kupon.', 'farmaceut' ); ?></span>
				<?php endif; ?>
			</p>
			<div class="dodano-dostava__traka" aria-hidden="true">
				<span class="dodano-dostava__ispuna" style="--napredak-udio: <?php echo esc_attr( (string) (int) $farmaceut_dostava['postotak'] ); ?>%;"></span>
			</div>
			<p class="dodano-dostava__sazetak">
				<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_dostava['ukupno'] ) ); ?></strong>
				<span><?php esc_html_e( 'od', 'farmaceut' ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_dostava['prag'] ) ); ?></strong>
			</p>
		<?php endif; ?>
	</div>
<?php endif; ?>
<div class="dodano__akcije">
	<a class="dodano__kosarica" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
		<span><?php esc_html_e( 'Pregledaj košaricu', 'farmaceut' ); ?></span>
		<?php farmaceut_ikona( 'shopping-cart-01.svg', 18, 18 ); ?>
	</a>
	<button class="dodano__nastavi" type="button" data-preklop-zatvori data-dodano-zatvori><?php esc_html_e( 'Nastavi kupnju', 'farmaceut' ); ?></button>
</div>
