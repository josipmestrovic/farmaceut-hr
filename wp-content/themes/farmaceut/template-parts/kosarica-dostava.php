<?php
/**
 * Traka besplatne dostave na košarici.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_dostava = isset( $args['dostava'] ) && is_array( $args['dostava'] ) ? $args['dostava'] : null;
if ( ! is_array( $farmaceut_dostava ) ) {
	return;
}
?>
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
