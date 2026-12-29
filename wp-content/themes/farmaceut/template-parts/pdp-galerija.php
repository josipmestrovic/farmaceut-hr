<?php
/**
 * Galerija slika proizvoda.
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

$farmaceut_slike = farmaceut_pdp_slike( $farmaceut_proizvod );
$farmaceut_prva  = $farmaceut_slike ? $farmaceut_slike[0] : 0;
?>
<div class="pdp-galerija" data-pdp-galerija>
	<div class="pdp-galerija__pozornica">
		<button class="pdp-galerija__glavna" type="button" data-pdp-galerija-otvori aria-label="<?php esc_attr_e( 'Otvori sliku preko cijelog zaslona', 'farmaceut' ); ?>">
			<?php
			if ( $farmaceut_prva ) {
				echo wp_get_attachment_image(
					$farmaceut_prva,
					'woocommerce_single',
					false,
					array(
						'class' => 'pdp-galerija__slika',
						'alt'   => $farmaceut_proizvod->get_name(),
						'sizes' => '(min-width: 1024px) 50vw, 100vw',
					)
				);
			} else {
				echo wc_placeholder_img( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</button>
		<div class="pdp-galerija__akcije">
			<button class="pdp-galerija__akcija" type="button" data-pdp-zelja data-zelja-gumb data-proizvod="<?php echo esc_attr( (string) $farmaceut_proizvod->get_id() ); ?>" aria-pressed="<?php echo function_exists( 'farmaceut_wishlist_ima' ) && farmaceut_wishlist_ima( (int) $farmaceut_proizvod->get_id() ) ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( function_exists( 'farmaceut_wishlist_ima' ) && farmaceut_wishlist_ima( (int) $farmaceut_proizvod->get_id() ) ? __( 'Ukloni s liste želja', 'farmaceut' ) : __( 'Dodaj na listu želja', 'farmaceut' ) ); ?>">
				<span class="pdp-galerija__akcija-krug"><?php farmaceut_ikona( 'heart-18.svg', 18, 18 ); ?></span>
			</button>
			<button class="pdp-galerija__akcija" type="button" data-pdp-podijeli aria-label="<?php esc_attr_e( 'Kopiraj poveznicu proizvoda', 'farmaceut' ); ?>">
				<span class="pdp-galerija__akcija-krug"><?php farmaceut_ikona( 'link-03.svg', 18, 18 ); ?></span>
			</button>
		</div>
	</div>

	<?php if ( count( $farmaceut_slike ) > 1 ) : ?>
		<div class="pdp-galerija__slicice" data-pdp-slicice>
			<?php foreach ( $farmaceut_slike as $farmaceut_i => $farmaceut_id ) : ?>
				<button
					class="pdp-galerija__slicica<?php echo 0 === $farmaceut_i ? ' je-aktivna' : ''; ?>"
					type="button"
					data-pdp-slicica
					data-indeks="<?php echo esc_attr( (string) $farmaceut_i ); ?>"
					aria-label="<?php echo esc_attr( sprintf( /* translators: %d: image number */ __( 'Slika %d', 'farmaceut' ), $farmaceut_i + 1 ) ); ?>"
					aria-pressed="<?php echo 0 === $farmaceut_i ? 'true' : 'false'; ?>"
				>
					<?php
					echo wp_get_attachment_image(
						$farmaceut_id,
						'woocommerce_gallery_thumbnail',
						false,
						array(
							'alt' => '',
						)
					);
					?>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<script type="application/json" data-pdp-galerija-podaci>
		<?php
		$farmaceut_podaci = array();
		foreach ( $farmaceut_slike as $farmaceut_id ) {
			$farmaceut_puna     = wp_get_attachment_image_url( $farmaceut_id, 'full' );
			$farmaceut_podaci[] = array(
				'url' => is_string( $farmaceut_puna ) ? $farmaceut_puna : '',
				'alt' => $farmaceut_proizvod->get_name(),
			);
		}
		echo wp_json_encode( $farmaceut_podaci );
		?>
	</script>
</div>

<div class="pdp-lightbox" data-pdp-lightbox hidden>
	<div class="pdp-lightbox__okvir" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Pregled slike', 'farmaceut' ); ?>">
		<button class="pdp-lightbox__zatvori" type="button" data-pdp-lightbox-zatvori>
			<?php farmaceut_ikona( 'x-close.svg', 24, 24 ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
		</button>
		<button class="pdp-lightbox__strelica pdp-lightbox__strelica--lijevo" type="button" data-pdp-lightbox-prethodna>
			<?php farmaceut_ikona( 'chevron-left.svg', 24, 24 ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Prethodna slika', 'farmaceut' ); ?></span>
		</button>
		<div class="pdp-lightbox__pozornica" data-pdp-lightbox-pozornica>
			<img class="pdp-lightbox__slika" data-pdp-lightbox-slika alt="">
		</div>
		<button class="pdp-lightbox__strelica pdp-lightbox__strelica--desno" type="button" data-pdp-lightbox-sljedeca>
			<?php farmaceut_ikona( 'chevron-right.svg', 24, 24 ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Sljedeća slika', 'farmaceut' ); ?></span>
		</button>
	</div>
</div>
