<?php
/**
 * Zaglavlje teme Farmaceut.
 *
 * @package Farmaceut
 */

$farmaceut_varijanta = farmaceut_varijanta_zaglavlja();
$farmaceut_pocetna   = home_url( '/' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="preskoci-navigaciju" href="#main"><?php esc_html_e( 'Preskoči na sadržaj', 'farmaceut' ); ?></a>

<?php if ( 'zadano' === $farmaceut_varijanta ) : ?>
	<div class="zaglavlje-traka">
		<?php farmaceut_ikona( 'truck-01.svg', 18, 18 ); ?>
		<p class="zaglavlje-traka__tekst"><?php esc_html_e( 'Besplatna dostava iznad 40 €', 'farmaceut' ); ?></p>
	</div>
<?php endif; ?>

<?php if ( is_front_page() && is_home() ) : ?>
	<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
<?php endif; ?>

<header class="zaglavlje zaglavlje--<?php echo esc_attr( $farmaceut_varijanta ); ?>" role="banner">

	<?php if ( 'naplata' === $farmaceut_varijanta || 'prijava' === $farmaceut_varijanta ) : ?>
		<div class="zaglavlje-jednostavno">
			<a class="zaglavlje-natrag" href="<?php echo esc_url( 'naplata' === $farmaceut_varijanta ? farmaceut_url_kosarice() : farmaceut_racun_natrag_url() ); ?>" aria-label="<?php echo esc_attr( 'naplata' === $farmaceut_varijanta ? __( 'Nazad na košaricu', 'farmaceut' ) : __( 'Idi nazad', 'farmaceut' ) ); ?>" <?php echo 'naplata' === $farmaceut_varijanta ? 'data-blagajna-izlaz' : 'data-racun-natrag'; ?>>
				<span class="zaglavlje-ikona-gumb" aria-hidden="true">
					<?php farmaceut_ikona( 'chevron-left.svg', 18, 18 ); ?>
				</span>
				<span class="zaglavlje-natrag__tekst" aria-hidden="true">
					<?php
					if ( 'naplata' === $farmaceut_varijanta ) {
						esc_html_e( 'Nazad na košaricu', 'farmaceut' );
					} else {
						esc_html_e( 'Idi nazad', 'farmaceut' );
					}
					?>
				</span>
			</a>
			<?php if ( 'prijava' === $farmaceut_varijanta && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' ) ) : ?>
				<p class="zaglavlje-jednostavno__naslov"><?php esc_html_e( 'Prijava i registracija', 'farmaceut' ); ?></p>
			<?php elseif ( 'prijava' === $farmaceut_varijanta ) : ?>
				<h1 class="zaglavlje-jednostavno__naslov"><?php esc_html_e( 'Prijava i registracija', 'farmaceut' ); ?></h1>
			<?php else : ?>
				<p class="zaglavlje-jednostavno__naslov"><?php esc_html_e( 'Blagajna', 'farmaceut' ); ?></p>
			<?php endif; ?>
			<div class="zaglavlje-jednostavno__desno">
				<?php if ( 'prijava' === $farmaceut_varijanta ) : ?>
					<button class="zaglavlje-zasto" type="button" data-zasto-racun aria-haspopup="dialog" aria-controls="zasto-racun" aria-expanded="false">
						<span><?php esc_html_e( 'Zašto račun?', 'farmaceut' ); ?></span>
						<span class="zaglavlje-ikona-gumb" aria-hidden="true">
							<?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?>
						</span>
					</button>
				<?php endif; ?>
				<a class="zaglavlje-favicon" href="<?php echo esc_url( $farmaceut_pocetna ); ?>">
					<?php farmaceut_ikona( 'favicon.svg', 44, 44 ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Početna', 'farmaceut' ); ?></span>
				</a>
			</div>
		</div>
		<?php if ( 'prijava' === $farmaceut_varijanta ) : ?>
			<nav class="zaglavlje-racun-kartice" aria-label="<?php esc_attr_e( 'Prijava i registracija', 'farmaceut' ); ?>">
				<a class="zaglavlje-racun-kartice__stavka zaglavlje-racun-kartice__stavka--aktivna" href="<?php echo esc_url( farmaceut_url_racuna() ); ?>"><?php esc_html_e( 'Prijava', 'farmaceut' ); ?></a>
				<a class="zaglavlje-racun-kartice__stavka" href="<?php echo esc_url( farmaceut_url_registracije() ); ?>"><?php esc_html_e( 'Registracija', 'farmaceut' ); ?></a>
				<button class="zaglavlje-racun-kartice__stavka" type="button" data-zasto-racun aria-haspopup="dialog" aria-controls="zasto-racun" aria-expanded="false"><?php esc_html_e( 'Zašto račun?', 'farmaceut' ); ?></button>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<div class="zaglavlje-glavno">
			<div class="zaglavlje-mobilni">
				<button class="zaglavlje-izbornik-gumb" type="button" data-otvori-izbornik aria-expanded="false" aria-controls="zaglavlje-izbornik">
					<?php farmaceut_ikona( 'menu.svg', 32, 30 ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Otvori izbornik', 'farmaceut' ); ?></span>
				</button>
				<a class="zaglavlje-favicon" href="<?php echo esc_url( $farmaceut_pocetna ); ?>">
					<?php farmaceut_ikona( 'favicon.svg', 44, 44 ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Početna', 'farmaceut' ); ?></span>
				</a>
				<?php get_template_part( 'template-parts/header-pretraga', null, array( 'natpis' => __( 'Pretraži...', 'farmaceut' ) ) ); ?>
				<a class="zaglavlje-kosarica zaglavlje-kosarica--ikona" href="<?php echo esc_url( farmaceut_url_kosarice() ); ?>">
					<?php farmaceut_ikona( 'shopping-cart-01.svg', 30, 30 ); ?>
					<?php echo farmaceut_badge_kosarice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup je escapan u helperu. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Košarica', 'farmaceut' ); ?></span>
				</a>
			</div>

			<div class="zaglavlje-desktop">
				<a class="zaglavlje-logotip" href="<?php echo esc_url( $farmaceut_pocetna ); ?>">
					<?php farmaceut_slika( 'logotip.svg', 298, 44, get_bloginfo( 'name' ), 'zaglavlje-logotip__slika' ); ?>
				</a>
				<?php get_template_part( 'template-parts/header-pretraga', null, array( 'natpis' => __( 'Pretraži po nazivu, sastojku, tegobi...', 'farmaceut' ) ) ); ?>
				<div class="zaglavlje-akcije">
					<?php get_template_part( 'template-parts/header-podrska' ); ?>
					<?php get_template_part( 'template-parts/header-account' ); ?>
					<a class="zaglavlje-kosarica" href="<?php echo esc_url( farmaceut_url_kosarice() ); ?>">
						<span class="zaglavlje-kosarica__ikona">
							<?php farmaceut_ikona( 'shopping-cart-01.svg', 30, 30 ); ?>
							<?php echo farmaceut_badge_kosarice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup je escapan u helperu. ?>
						</span>
						<span class="zaglavlje-kosarica__tekst"><?php esc_html_e( 'Košarica', 'farmaceut' ); ?></span>
					</a>
				</div>
			</div>
		</div>

		<?php if ( 'zadano' === $farmaceut_varijanta || 'kosarica' === $farmaceut_varijanta ) : ?>
			<nav class="zaglavlje-kategorije" aria-label="<?php esc_attr_e( 'Kategorije', 'farmaceut' ); ?>">
				<div class="zaglavlje-kategorije__lijevo">
					<a class="zaglavlje-kategorije__stavka" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>" data-mega-okidac="kategorije"><?php esc_html_e( 'Dodaci prehrani', 'farmaceut' ); ?></a>
					<span class="zaglavlje-kategorije__stavka zaglavlje-kategorije__stavka--uskoro" aria-disabled="true">
						<span class="oznaka-uskoro"><?php esc_html_e( 'Uskoro', 'farmaceut' ); ?></span>
						<?php esc_html_e( 'Kozmetika', 'farmaceut' ); ?>
					</span>
					<span class="zaglavlje-kategorije__stavka zaglavlje-kategorije__stavka--uskoro" aria-disabled="true">
						<span class="oznaka-uskoro"><?php esc_html_e( 'Uskoro', 'farmaceut' ); ?></span>
						<?php esc_html_e( 'Med. pomagala', 'farmaceut' ); ?>
					</span>
					<span class="zaglavlje-kategorije__stavka zaglavlje-kategorije__stavka--uskoro" aria-disabled="true">
						<span class="oznaka-uskoro"><?php esc_html_e( 'Uskoro', 'farmaceut' ); ?></span>
						<?php esc_html_e( 'Mame i bebe', 'farmaceut' ); ?>
					</span>
					<span class="zaglavlje-kategorije__razdjelnik" aria-hidden="true"></span>
					<a class="zaglavlje-kategorije__stavka" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>" data-mega-okidac="brendovi"><?php esc_html_e( 'Brendovi', 'farmaceut' ); ?></a>
					<?php if ( farmaceut_mega_podaci()['ima_ciljeve'] ) : ?>
						<a class="zaglavlje-kategorije__stavka" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>" data-mega-okidac="ciljevi">
							<?php esc_html_e( 'Zdravstveni ciljevi', 'farmaceut' ); ?>
							<span class="zaglavlje-kategorije__kosa"> / </span>
							<?php esc_html_e( 'tegobe', 'farmaceut' ); ?>
						</a>
					<?php endif; ?>
				</div>
				<div class="zaglavlje-kategorije__desno">
					<a class="zaglavlje-posebno" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>">
						<?php esc_html_e( 'Akcije', 'farmaceut' ); ?>
						<span class="oznaka-akcija" aria-hidden="true">%</span>
					</a>
					<a class="zaglavlje-posebno" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>">
						<?php esc_html_e( 'Najprodavanije', 'farmaceut' ); ?>
						<span class="oznaka-najprodavanije" aria-hidden="true">
							<?php farmaceut_ikona( 'trend-up-01.svg', 18, 18 ); ?>
						</span>
					</a>
				</div>
				<?php get_template_part( 'template-parts/mega-izbornik' ); ?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</header>

<?php get_template_part( 'template-parts/header-izbornik' ); ?>
