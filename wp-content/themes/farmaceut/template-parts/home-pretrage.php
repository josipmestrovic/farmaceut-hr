<?php
/**
 * Popularne pretrage na naslovnici.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_pretrage = farmaceut_home_pretrage();
?>
<section class="naslovnica-sekcija naslovnica-sekcija--niska" aria-labelledby="naslovnica-pretrage">
	<div class="naslovnica-sekcija__zaglavlje">
		<h2 class="naslovnica-sekcija__naslov" id="naslovnica-pretrage"><?php esc_html_e( 'Popularne pretrage', 'farmaceut' ); ?></h2>
	</div>
	<ul class="naslovnica-pretrage">
		<?php foreach ( $farmaceut_pretrage as $farmaceut_pojam ) : ?>
			<?php
			$farmaceut_url_pretrage = add_query_arg(
				array(
					's'         => $farmaceut_pojam,
					'post_type' => 'product',
				),
				home_url( '/' )
			);
			?>
			<li>
				<a class="naslovnica-pretrage__cip" href="<?php echo esc_url( $farmaceut_url_pretrage ); ?>">
					<?php echo esc_html( $farmaceut_pojam ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
