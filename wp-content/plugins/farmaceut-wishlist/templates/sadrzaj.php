<?php
/**
 * Sadržaj liste želja.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_wishlist_proizvodi = Farmaceut_Wishlist_Prikaz::proizvodi();
$farmaceut_wishlist_broj      = count( $farmaceut_wishlist_proizvodi );
$farmaceut_wishlist_ukupno    = Farmaceut_Wishlist_Prikaz::ukupno_dostupnih( $farmaceut_wishlist_proizvodi );
?>
<div class="lista-zelja" data-zelja-sadrzaj>
	<header class="lista-zelja__zaglavlje">
		<h1 class="lista-zelja__naslov"><?php esc_html_e( 'Lista želja', 'farmaceut-wishlist' ); ?></h1>
		<?php if ( ! is_user_logged_in() ) : ?>
			<button class="lista-zelja__info" type="button" data-zelja-callout aria-haspopup="dialog" aria-controls="lista-zelja-callout" aria-expanded="false">
				<span class="lista-zelja__ikona-okvir">
					<?php
					if ( function_exists( 'farmaceut_ikona' ) ) {
						farmaceut_ikona( 'alert-circle.svg', 18, 18 );
					}
					?>
				</span>
				<span class="screen-reader-text"><?php esc_html_e( 'Sačuvaj svoju listu želja', 'farmaceut-wishlist' ); ?></span>
			</button>
		<?php endif; ?>
	</header>

	<?php if ( $farmaceut_wishlist_broj < 1 ) : ?>
		<p class="lista-zelja__prazno"><?php esc_html_e( 'Na listi želja još nema proizvoda.', 'farmaceut-wishlist' ); ?></p>
	<?php else : ?>
		<div class="lista-zelja__alatna">
			<div class="lista-zelja__broj-red">
				<button class="lista-zelja__ikona" type="button" data-zelja-isprazni aria-haspopup="dialog" aria-controls="ukloni-listu-zelja" aria-expanded="false">
					<span class="lista-zelja__ikona-okvir">
						<?php
						if ( function_exists( 'farmaceut_ikona' ) ) {
							farmaceut_ikona( 'trash-01.svg', 18, 18 );
						}
						?>
					</span>
					<span class="screen-reader-text"><?php esc_html_e( 'Ukloni sve proizvode', 'farmaceut-wishlist' ); ?></span>
				</button>
				<p class="lista-zelja__broj">
					<strong data-zelja-broj><?php echo esc_html( (string) $farmaceut_wishlist_broj ); ?></strong>
					<?php esc_html_e( 'proizvoda', 'farmaceut-wishlist' ); ?>
				</p>
			</div>
			<label class="lista-zelja__filter">
				<span class="lista-zelja__filter-tekst lista-zelja__filter-tekst--mob"><?php esc_html_e( 'Samo na zalihi', 'farmaceut-wishlist' ); ?></span>
				<input class="lista-zelja__prekidac" type="checkbox" role="switch" data-zelja-filter>
				<span class="lista-zelja__filter-tekst lista-zelja__filter-tekst--desk"><?php esc_html_e( 'Samo na zalihi', 'farmaceut-wishlist' ); ?></span>
			</label>
			<div class="lista-zelja__sazetak">
				<p class="lista-zelja__ukupno-oznaka">
					<span><?php esc_html_e( 'Ukupna cijena:', 'farmaceut-wishlist' ); ?></span>
					<span><?php esc_html_e( 'Za dostupne proizvode', 'farmaceut-wishlist' ); ?></span>
				</p>
				<p class="lista-zelja__ukupno"><?php echo wp_kses_post( wc_price( $farmaceut_wishlist_ukupno ) ); ?></p>
				<button class="gumb lista-zelja__sve" type="button" data-zelja-sve>
					<span><?php esc_html_e( 'Dodaj sve u košaricu', 'farmaceut-wishlist' ); ?></span>
					<?php
					if ( function_exists( 'farmaceut_ikona' ) ) {
						farmaceut_ikona( 'shopping-cart-01.svg', 18, 18 );
					}
					?>
				</button>
			</div>
		</div>

		<div class="lista-zelja__stavke">
			<?php foreach ( $farmaceut_wishlist_proizvodi as $farmaceut_wishlist_proizvod ) : ?>
				<?php
				$farmaceut_wishlist_stavka = $farmaceut_wishlist_proizvod;
				include FARMACEUT_WISHLIST_PUTANJA . 'templates/stavka.php';
				?>
			<?php endforeach; ?>
		</div>
		<p class="lista-zelja__prazno" data-zelja-filter-prazno hidden><?php esc_html_e( 'Nema proizvoda na zalihi.', 'farmaceut-wishlist' ); ?></p>

		<div class="lista-zelja__mobilni-sazetak">
			<div class="lista-zelja__mobilni-red">
				<p class="lista-zelja__ukupno-oznaka">
					<span><?php esc_html_e( 'Ukupna cijena:', 'farmaceut-wishlist' ); ?></span>
					<span><?php esc_html_e( 'Za dostupne proizvode', 'farmaceut-wishlist' ); ?></span>
				</p>
				<p class="lista-zelja__ukupno"><?php echo wp_kses_post( wc_price( $farmaceut_wishlist_ukupno ) ); ?></p>
			</div>
			<button class="gumb lista-zelja__sve" type="button" data-zelja-sve>
				<span><?php esc_html_e( 'Dodaj sve u košaricu', 'farmaceut-wishlist' ); ?></span>
				<?php
				if ( function_exists( 'farmaceut_ikona' ) ) {
					farmaceut_ikona( 'shopping-cart-01.svg', 18, 18 );
				}
				?>
			</button>
		</div>
	<?php endif; ?>
</div>
