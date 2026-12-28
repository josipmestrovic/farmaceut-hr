<?php
/**
 * Naslov kategorije i podkategorije.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_podkategorije = farmaceut_katalog_podkategorije();
?>
<header class="katalog-zaglavlje">
	<h1 class="katalog-zaglavlje__naslov"><?php echo esc_html( farmaceut_katalog_naslov() ); ?></h1>
	<?php if ( $farmaceut_podkategorije ) : ?>
		<nav class="katalog-cipovi" aria-label="<?php esc_attr_e( 'Podkategorije', 'farmaceut' ); ?>">
			<ul class="katalog-cipovi__popis">
				<?php foreach ( $farmaceut_podkategorije as $farmaceut_pod ) : ?>
					<?php
					$farmaceut_veza = get_term_link( $farmaceut_pod );
					if ( is_wp_error( $farmaceut_veza ) ) {
						continue;
					}
					?>
					<li>
						<a class="katalog-cip" href="<?php echo esc_url( $farmaceut_veza ); ?>"><?php echo esc_html( $farmaceut_pod->name ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
	<div class="katalog-razdjelnik" aria-hidden="true"></div>
</header>
