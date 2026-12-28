<?php
/**
 * Vodoravni red proizvoda na naslovnici.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_naslov    = isset( $args['naslov'] ) ? (string) $args['naslov'] : '';
$farmaceut_proizvodi = isset( $args['proizvodi'] ) && is_array( $args['proizvodi'] ) ? $args['proizvodi'] : array();
$farmaceut_url       = isset( $args['url'] ) ? (string) $args['url'] : farmaceut_url_trgovine();
$farmaceut_id        = isset( $args['id'] ) ? sanitize_html_class( (string) $args['id'] ) : 'red';

if ( ! $farmaceut_proizvodi ) {
	return;
}
?>
<section class="naslovnica-sekcija" aria-labelledby="naslovnica-<?php echo esc_attr( $farmaceut_id ); ?>">
	<div class="naslovnica-sekcija__zaglavlje">
		<h2 class="naslovnica-sekcija__naslov" id="naslovnica-<?php echo esc_attr( $farmaceut_id ); ?>"><?php echo esc_html( $farmaceut_naslov ); ?></h2>
		<a class="naslovnica-sekcija__vise" href="<?php echo esc_url( $farmaceut_url ); ?>">
			<span class="naslovnica-sekcija__vise-krug" aria-hidden="true"><?php farmaceut_ikona( 'arrow-narrow-right.svg', 18, 18 ); ?></span>
			<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: section title */ __( 'Pogledaj sve: %s', 'farmaceut' ), $farmaceut_naslov ) ); ?></span>
		</a>
	</div>
	<div class="naslovnica-red" data-home-red>
		<button class="naslovnica-red__strelica naslovnica-red__strelica--lijevo" type="button" data-home-red-lijevo hidden>
			<?php farmaceut_ikona( 'chevron-left-hero.svg', 24, 24 ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Prethodni proizvodi', 'farmaceut' ); ?></span>
		</button>
		<div class="naslovnica-red__traka" data-home-red-traka tabindex="0">
			<?php foreach ( $farmaceut_proizvodi as $farmaceut_proizvod ) : ?>
				<?php
				if ( $farmaceut_proizvod instanceof WC_Product ) {
					get_template_part(
						'template-parts/kartica-proizvoda',
						null,
						array(
							'proizvod'      => $farmaceut_proizvod,
							'naslov_razina' => 3,
						)
					);
				}
				?>
			<?php endforeach; ?>
			<a class="naslovnica-pogledaj" href="<?php echo esc_url( $farmaceut_url ); ?>">
				<span><?php esc_html_e( 'Pogledaj sve', 'farmaceut' ); ?></span>
				<span class="naslovnica-sekcija__vise-krug" aria-hidden="true"><?php farmaceut_ikona( 'arrow-narrow-right.svg', 18, 18 ); ?></span>
			</a>
		</div>
		<button class="naslovnica-red__strelica naslovnica-red__strelica--desno" type="button" data-home-red-desno>
			<?php farmaceut_ikona( 'chevron-right-hero.svg', 24, 24 ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Sljedeći proizvodi', 'farmaceut' ); ?></span>
		</button>
	</div>
</section>
