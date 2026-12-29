<?php
/**
 * Padajući izbornik računa na desktopu.
 *
 * @package Farmaceut
 */

$farmaceut_prijavljen = is_user_logged_in();
?>
<div class="zaglavlje-padajuci" data-padajuci>
	<button class="zaglavlje-padajuci__gumb" type="button" aria-expanded="false" aria-controls="zaglavlje-racun-izbornik" data-padajuci-gumb>
		<?php farmaceut_ikona( 'user-01.svg', 24, 24 ); ?>
		<?php farmaceut_ikona( 'chevron-down-header.svg', 18, 18 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'Račun', 'farmaceut' ); ?></span>
	</button>
	<div class="zaglavlje-padajuci__ploca" id="zaglavlje-racun-izbornik" hidden data-padajuci-ploca>
		<?php if ( $farmaceut_prijavljen ) : ?>
			<a class="zaglavlje-padajuci__stavka" href="<?php echo esc_url( farmaceut_url_racuna() ); ?>">
				<span class="zaglavlje-padajuci__ikona"><?php farmaceut_ikona( 'user-01-dropdown.svg', 24, 24 ); ?></span>
				<?php esc_html_e( 'Moj račun', 'farmaceut' ); ?>
			</a>
			<a class="zaglavlje-padajuci__stavka" href="<?php echo esc_url( home_url( '/lista-zelja/' ) ); ?>">
				<span class="zaglavlje-padajuci__ikona"><?php farmaceut_ikona( 'heart.svg', 24, 24 ); ?></span>
				<?php esc_html_e( 'Lista želja', 'farmaceut' ); ?>
				<?php
				$farmaceut_zelja_broj   = function_exists( 'farmaceut_wishlist_broj' ) ? farmaceut_wishlist_broj() : 0;
				$farmaceut_zelja_oznaka = function_exists( 'farmaceut_oznaka_broja' ) ? farmaceut_oznaka_broja( $farmaceut_zelja_broj ) : '';
				?>
				<span class="zaglavlje-zelja-broj" data-zelja-broj-zaglavlje<?php echo '' === $farmaceut_zelja_oznaka ? ' hidden' : ''; ?>><?php echo esc_html( $farmaceut_zelja_oznaka ); ?></span>
			</a>
			<a class="zaglavlje-padajuci__stavka" href="<?php echo esc_url( farmaceut_url_racuna() ); ?>">
				<span class="zaglavlje-padajuci__ikona"><?php farmaceut_ikona( 'gift-02.svg', 24, 24 ); ?></span>
				<?php esc_html_e( 'Nagrade', 'farmaceut' ); ?>
			</a>
		<?php else : ?>
			<p class="zaglavlje-padajuci__tekst"><?php esc_html_e( 'Prijavi se ili se registriraj kako bi imao pristup svom računu i imao najbolje korisničko iskustvo', 'farmaceut' ); ?></p>
			<a class="gumb zaglavlje-padajuci__prijava" href="<?php echo esc_url( farmaceut_url_racuna() ); ?>">
				<?php farmaceut_ikona( 'user-prijava.svg', 18, 18 ); ?>
				<?php esc_html_e( 'Prijava', 'farmaceut' ); ?>
			</a>
		<?php endif; ?>
	</div>
</div>
