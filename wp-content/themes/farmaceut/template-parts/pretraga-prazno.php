<?php
/**
 * Prazno stanje pretrage. Figma nema zaseban frame, pa je ovo privremeni raspored.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_pojam = isset( $args['pojam'] ) ? (string) $args['pojam'] : '';
$farmaceut_kat   = taxonomy_exists( 'product_cat' ) ? get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'number'     => 6,
	)
) : array();
?>
<section class="pretraga-prazno">
	<h2><?php esc_html_e( 'Nema rezultata', 'farmaceut' ); ?></h2>
	<p>
		<?php
		if ( '' === $farmaceut_pojam ) {
			esc_html_e( 'Upiši pojam za pretragu proizvoda.', 'farmaceut' );
		} else {
			esc_html_e( 'Provjeri pravopis ili pokušaj s kraćim pojmom.', 'farmaceut' );
		}
		?>
	</p>
	<form class="pretraga-prazno__obrazac" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="pretraga-prazno-polje"><?php esc_html_e( 'Pretraga', 'farmaceut' ); ?></label>
		<input id="pretraga-prazno-polje" type="search" name="s" value="<?php echo esc_attr( $farmaceut_pojam ); ?>" placeholder="<?php esc_attr_e( 'Pretraži...', 'farmaceut' ); ?>">
		<input type="hidden" name="post_type" value="product">
		<button class="gumb" type="submit"><?php esc_html_e( 'Pretraži', 'farmaceut' ); ?></button>
	</form>
	<?php if ( is_array( $farmaceut_kat ) && $farmaceut_kat ) : ?>
		<nav class="pretraga-prazno__kategorije" aria-label="<?php esc_attr_e( 'Kategorije', 'farmaceut' ); ?>">
			<ul>
				<?php foreach ( $farmaceut_kat as $farmaceut_pojam_kat ) : ?>
					<?php
					if ( ! $farmaceut_pojam_kat instanceof WP_Term ) {
						continue;
					}
					$farmaceut_veza = get_term_link( $farmaceut_pojam_kat );
					if ( is_wp_error( $farmaceut_veza ) ) {
						continue;
					}
					?>
					<li><a class="katalog-cip" href="<?php echo esc_url( $farmaceut_veza ); ?>"><?php echo esc_html( $farmaceut_pojam_kat->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
	<p><a href="<?php echo esc_url( function_exists( 'farmaceut_url_trgovine' ) ? farmaceut_url_trgovine() : home_url( '/' ) ); ?>"><?php esc_html_e( 'Pogledaj sve proizvode', 'farmaceut' ); ?></a></p>
</section>
