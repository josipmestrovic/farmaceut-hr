<?php
/**
 * Template Name: Dizajn sustav
 * Pregled tokena, gumba, polja, modala i toasta.
 *
 * @package Farmaceut
 */

get_header();
?>
<main id="main" class="dizajn-sustav">
	<h1><?php esc_html_e( 'Dizajn sustav', 'farmaceut' ); ?></h1>

	<section>
		<h2><?php esc_html_e( 'Gumbi', 'farmaceut' ); ?></h2>
		<div class="dizajn-sustav__red">
			<button type="button" class="gumb"><?php esc_html_e( 'Primary', 'farmaceut' ); ?></button>
			<button type="button" class="gumb gumb--accent"><?php esc_html_e( 'Accent', 'farmaceut' ); ?></button>
			<button type="button" class="gumb gumb--outline"><?php esc_html_e( 'Outline', 'farmaceut' ); ?></button>
			<button type="button" class="gumb gumb--link"><?php esc_html_e( 'Link', 'farmaceut' ); ?></button>
			<button type="button" class="gumb" disabled><?php esc_html_e( 'Disabled', 'farmaceut' ); ?></button>
		</div>
	</section>

	<section>
		<h2><?php esc_html_e( 'Polja', 'farmaceut' ); ?></h2>
		<div class="polje">
			<label class="polje__natpis" for="dizajn-polje"><?php esc_html_e( 'Title', 'farmaceut' ); ?></label>
			<input class="polje__unos" id="dizajn-polje" type="text" placeholder="<?php esc_attr_e( 'Placeholder text', 'farmaceut' ); ?>">
		</div>
		<div class="polje polje--greska">
			<label class="polje__natpis" for="dizajn-polje-greska"><?php esc_html_e( 'Title', 'farmaceut' ); ?></label>
			<div class="polje__okvir">
				<input class="polje__unos" id="dizajn-polje-greska" type="text" value="<?php esc_attr_e( 'Placeholder text', 'farmaceut' ); ?>" aria-invalid="true" aria-describedby="dizajn-polje-greska-poruka">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/ikone/alert-square.svg' ); ?>" alt="" width="18" height="18">
			</div>
			<p class="polje__greska" id="dizajn-polje-greska-poruka"><?php esc_html_e( 'Error message', 'farmaceut' ); ?></p>
		</div>
		<div class="polje polje--onemoguceno">
			<label class="polje__natpis" for="dizajn-polje-off"><?php esc_html_e( 'Title', 'farmaceut' ); ?></label>
			<input class="polje__unos" id="dizajn-polje-off" type="text" placeholder="<?php esc_attr_e( 'Placeholder text', 'farmaceut' ); ?>" disabled>
		</div>
	</section>

	<section>
		<h2><?php esc_html_e( 'Modal i toast', 'farmaceut' ); ?></h2>
		<div class="dizajn-sustav__red">
			<button type="button" class="gumb" data-farmaceut-modal-otvori><?php esc_html_e( 'Otvori modal', 'farmaceut' ); ?></button>
			<button type="button" class="gumb gumb--outline" data-farmaceut-toast="<?php esc_attr_e( 'Toast text', 'farmaceut' ); ?>"><?php esc_html_e( 'Prikaži toast', 'farmaceut' ); ?></button>
		</div>
	</section>
</main>
<?php
get_footer();
