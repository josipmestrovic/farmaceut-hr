<?php
/**
 * Prijava s blagajne.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="preklop preklop--dijalog preklop--uski" id="blagajna-prijava" data-preklop hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="blagajna-prijava-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="blagajna-prijava-naslov"><?php esc_html_e( 'Prijava', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj kosarica-dijalog">
			<form class="blagajna-prijava" data-blagajna-prijava-forma>
				<label class="polje">
					<span class="polje__natpis"><?php esc_html_e( 'E-mail ili korisničko ime', 'farmaceut' ); ?></span>
					<input class="polje__unos" type="text" name="korisnik" autocomplete="username" required>
				</label>
				<label class="polje">
					<span class="polje__natpis"><?php esc_html_e( 'Lozinka', 'farmaceut' ); ?></span>
					<input class="polje__unos" type="password" name="lozinka" autocomplete="current-password" required>
				</label>
				<p class="blagajna-prijava__greska" data-blagajna-prijava-greska hidden></p>
				<button class="gumb" type="submit"><?php esc_html_e( 'Prijavi se', 'farmaceut' ); ?></button>
			</form>
			<p class="blagajna-prijava__zaboravljena">
				<a href="<?php echo esc_url( wc_lostpassword_url() ); ?>"><?php esc_html_e( 'Zaboravljena lozinka?', 'farmaceut' ); ?></a>
			</p>
		</div>
	</div>
</div>
