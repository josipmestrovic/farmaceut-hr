<?php
/**
 * Naslovnica trgovine.
 *
 * @package Farmaceut
 */

get_header();

$farmaceut_ima_wc = function_exists( 'WC' );
?>
<main id="main" class="naslovnica">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Web trgovina farmaceut.hr', 'farmaceut' ); ?></h1>

	<?php get_template_part( 'template-parts/home-hero' ); ?>

	<?php if ( $farmaceut_ima_wc ) : ?>
		<?php
		get_template_part(
			'template-parts/home-red-proizvoda',
			null,
			array(
				'naslov'    => __( 'Najprodavanije', 'farmaceut' ),
				'proizvodi' => farmaceut_home_proizvodi_iz_idova( farmaceut_home_najprodavaniji_ids() ),
				'url'       => farmaceut_home_url_najprodavanije(),
				'id'        => 'najprodavanije',
			)
		);
		?>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/home-pretrage' ); ?>
	<?php get_template_part( 'template-parts/home-brendovi' ); ?>

	<?php if ( $farmaceut_ima_wc ) : ?>
		<?php
		get_template_part(
			'template-parts/home-red-proizvoda',
			null,
			array(
				'naslov'    => __( 'Na akciji', 'farmaceut' ),
				'proizvodi' => farmaceut_home_proizvodi_iz_idova( farmaceut_home_akcija_ids() ),
				'url'       => farmaceut_home_url_akcije(),
				'id'        => 'na-akciji',
			)
		);
		?>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/home-koristi' ); ?>
</main>
<?php
get_footer();
