<?php
/**
 * Predložak tekstualne stranice.
 *
 * @package Farmaceut
 */

$farmaceut_posebna = ( function_exists( 'is_cart' ) && is_cart() )
	|| ( function_exists( 'is_checkout' ) && is_checkout() )
	|| ( function_exists( 'is_account_page' ) && is_account_page() );

get_header();

if ( $farmaceut_posebna ) :
	?>
<main id="main" tabindex="-1">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<article <?php post_class(); ?> id="post-<?php the_ID(); ?>">
				<div class="unos__sadrzaj">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	<?php endif; ?>
</main>
	<?php
	get_footer();
	return;
endif;
?>
<main id="main" class="tekst-stranica" tabindex="-1">
	<?php get_template_part( 'template-parts/stranica-mrvice' ); ?>
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<article <?php post_class( 'tekst-stranica__clanak' ); ?>>
				<h1 class="tekst-stranica__naslov"><?php the_title(); ?></h1>
				<div class="tekst-stranica__sadrzaj">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	<?php endif; ?>
</main>
<?php
get_footer();
