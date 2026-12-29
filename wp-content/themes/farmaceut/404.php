<?php
/**
 * Stranica greške 404.
 *
 * @package Farmaceut
 */

status_header( 404 );
nocache_headers();

get_header();
?>
<main id="main" class="greska-404" tabindex="-1">
	<div class="greska-404__sadrzaj">
		<div class="greska-404__poruka">
			<h1 class="greska-404__oznaka"><?php esc_html_e( 'Greška 404', 'farmaceut' ); ?></h1>
			<h2 class="greska-404__naslov"><?php esc_html_e( 'Stranica nije pronađena', 'farmaceut' ); ?></h2>
			<p class="greska-404__opis"><?php esc_html_e( 'Stranica koju tražiš više ne postoji, premještena je ili je web adresa pogrešno upisana.', 'farmaceut' ); ?></p>
		</div>
		<?php farmaceut_slika( 'greska-404.webp', 253, 340, '', 'greska-404__ilustracija' ); ?>
		<a class="gumb greska-404__pocetna" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php esc_html_e( 'Na početnu stranicu', 'farmaceut' ); ?>
			<?php farmaceut_ikona( 'chevron-right.svg', 18, 18 ); ?>
		</a>
		<form class="greska-404__pretraga" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="greska-404-pretraga"><?php esc_html_e( 'Pretraži proizvode', 'farmaceut' ); ?></label>
			<input id="greska-404-pretraga" class="greska-404__polje" type="search" name="s" placeholder="<?php esc_attr_e( 'Pretraži po nazivu, sastojku, tegobi...', 'farmaceut' ); ?>">
			<?php if ( function_exists( 'WC' ) ) : ?>
				<input type="hidden" name="post_type" value="product">
			<?php endif; ?>
			<button class="gumb greska-404__trazi" type="submit"><?php esc_html_e( 'Pretraži', 'farmaceut' ); ?></button>
		</form>
	</div>
</main>
<?php
get_footer();
