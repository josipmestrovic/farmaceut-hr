<?php
/**
 * Mobilni izbornik.
 *
 * @package Farmaceut
 */

$farmaceut_prijavljen = is_user_logged_in();
?>
<dialog class="zaglavlje-izbornik" id="zaglavlje-izbornik" aria-labelledby="zaglavlje-izbornik-naslov">
	<div class="zaglavlje-izbornik__zaglavlje">
		<p class="zaglavlje-izbornik__naslov" id="zaglavlje-izbornik-naslov"><?php esc_html_e( 'Menu', 'farmaceut' ); ?></p>
		<button class="zaglavlje-izbornik__natrag" type="button" data-izbornik-natrag>
			<span class="zaglavlje-izbornik__natrag-krug">
				<?php farmaceut_ikona( 'chevron-left.svg', 18, 18 ); ?>
			</span>
			<span class="screen-reader-text"><?php esc_html_e( 'Natrag', 'farmaceut' ); ?></span>
		</button>
		<button class="zaglavlje-izbornik__zatvori" type="button" data-zatvori-izbornik>
			<span class="zaglavlje-izbornik__zatvori-krug">
				<?php farmaceut_ikona( 'x-close-menu.svg', 18, 18 ); ?>
			</span>
			<span class="screen-reader-text"><?php esc_html_e( 'Zatvori izbornik', 'farmaceut' ); ?></span>
		</button>
	</div>
	<div class="zaglavlje-izbornik__sadrzaj">
		<div class="zaglavlje-izbornik__brzi">
			<?php if ( $farmaceut_prijavljen ) : ?>
				<a class="zaglavlje-izbornik__brza" href="<?php echo esc_url( farmaceut_url_racuna() ); ?>">
					<span class="zaglavlje-izbornik__brza-ikona"><?php farmaceut_ikona( 'user-01.svg', 18, 18 ); ?></span>
					<?php esc_html_e( 'Moj račun', 'farmaceut' ); ?>
				</a>
			<?php endif; ?>
			<a class="zaglavlje-izbornik__brza" href="<?php echo esc_url( farmaceut_url_kosarice() ); ?>">
				<span class="zaglavlje-izbornik__brza-ikona"><?php farmaceut_ikona( 'shopping-cart-menu.svg', 18, 18 ); ?></span>
				<?php esc_html_e( 'Košarica', 'farmaceut' ); ?>
			</a>
			<?php if ( $farmaceut_prijavljen ) : ?>
				<a class="zaglavlje-izbornik__brza" href="<?php echo esc_url( farmaceut_url_racuna() ); ?>">
					<span class="zaglavlje-izbornik__brza-ikona"><?php farmaceut_ikona( 'gift-02.svg', 18, 18 ); ?></span>
					<?php esc_html_e( 'Nagrade', 'farmaceut' ); ?>
				</a>
			<?php endif; ?>
			<a class="zaglavlje-izbornik__brza" href="<?php echo esc_url( home_url( '/lista-zelja/' ) ); ?>">
				<span class="zaglavlje-izbornik__brza-ikona"><?php farmaceut_ikona( 'heart-menu.svg', 18, 18 ); ?></span>
				<?php esc_html_e( 'Lista želja', 'farmaceut' ); ?>
				<?php
				$farmaceut_zelja_broj   = function_exists( 'farmaceut_wishlist_broj' ) ? farmaceut_wishlist_broj() : 0;
				$farmaceut_zelja_oznaka = function_exists( 'farmaceut_oznaka_broja' ) ? farmaceut_oznaka_broja( $farmaceut_zelja_broj ) : '';
				?>
				<span class="zaglavlje-zelja-broj" data-zelja-broj-zaglavlje<?php echo '' === $farmaceut_zelja_oznaka ? ' hidden' : ''; ?>><?php echo esc_html( $farmaceut_zelja_oznaka ); ?></span>
			</a>
		</div>

		<div class="zaglavlje-izbornik__popis">
			<button class="zaglavlje-izbornik__stavka" type="button" data-izbornik-drill-otvori="kategorije" data-naslov="<?php esc_attr_e( 'Dodaci prehrani', 'farmaceut' ); ?>" data-url="<?php echo esc_url( farmaceut_url_trgovine() ); ?>">
				<?php esc_html_e( 'Dodaci prehrani', 'farmaceut' ); ?>
				<?php farmaceut_ikona( 'chevron-right-menu.svg', 18, 18 ); ?>
			</button>
			<span class="zaglavlje-izbornik__stavka zaglavlje-izbornik__stavka--uskoro" aria-disabled="true">
				<?php esc_html_e( 'Kozmetika', 'farmaceut' ); ?>
				<span class="oznaka-uskoro"><?php esc_html_e( 'Uskoro', 'farmaceut' ); ?></span>
			</span>
			<span class="zaglavlje-izbornik__stavka zaglavlje-izbornik__stavka--uskoro" aria-disabled="true">
				<?php esc_html_e( 'Medicinska pomagala', 'farmaceut' ); ?>
				<span class="oznaka-uskoro"><?php esc_html_e( 'Uskoro', 'farmaceut' ); ?></span>
			</span>
			<span class="zaglavlje-izbornik__stavka zaglavlje-izbornik__stavka--uskoro" aria-disabled="true">
				<?php esc_html_e( 'Mame i bebe', 'farmaceut' ); ?>
				<span class="oznaka-uskoro"><?php esc_html_e( 'Uskoro', 'farmaceut' ); ?></span>
			</span>
		</div>

		<p class="zaglavlje-izbornik__naslov-sekcije"><?php esc_html_e( 'Kupuj po', 'farmaceut' ); ?></p>
		<div class="zaglavlje-izbornik__popis">
			<a class="zaglavlje-izbornik__stavka" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>">
				<?php esc_html_e( 'Zdravstveni cilj i tegobe', 'farmaceut' ); ?>
				<?php farmaceut_ikona( 'chevron-right-menu.svg', 18, 18 ); ?>
			</a>
			<a class="zaglavlje-izbornik__stavka" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>"><?php esc_html_e( 'Brendovi', 'farmaceut' ); ?></a>
			<a class="zaglavlje-izbornik__stavka" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>">
				<?php esc_html_e( 'Akcije', 'farmaceut' ); ?>
				<span class="oznaka-akcija" aria-hidden="true">%</span>
			</a>
			<a class="zaglavlje-izbornik__stavka" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>">
				<?php esc_html_e( 'Najprodavanije', 'farmaceut' ); ?>
				<span class="oznaka-najprodavanije" aria-hidden="true"><?php farmaceut_ikona( 'trend-up-01.svg', 18, 18 ); ?></span>
			</a>
		</div>

		<p class="zaglavlje-izbornik__naslov-sekcije"><?php esc_html_e( 'Ostalo', 'farmaceut' ); ?></p>
		<div class="zaglavlje-izbornik__ostalo">
			<a class="zaglavlje-izbornik__brza" href="<?php echo esc_url( home_url( '/kontakt/' ) ); ?>">
				<span class="zaglavlje-izbornik__brza-ikona"><?php farmaceut_ikona( 'phone.svg', 18, 18 ); ?></span>
				<?php esc_html_e( 'Kontakt', 'farmaceut' ); ?>
			</a>
			<a class="zaglavlje-izbornik__brza" href="<?php echo esc_url( home_url( '/podrska/' ) ); ?>">
				<span class="zaglavlje-izbornik__brza-ikona"><?php farmaceut_ikona( 'message-question-circle.svg', 18, 18 ); ?></span>
				<?php esc_html_e( 'Podrška', 'farmaceut' ); ?>
			</a>
			<span class="zaglavlje-izbornik__brza zaglavlje-izbornik__brza--mirna">
				<span class="zaglavlje-izbornik__brza-ikona"><?php farmaceut_ikona( 'message-chat-square.svg', 18, 18 ); ?></span>
				<?php esc_html_e( 'Forum', 'farmaceut' ); ?>
			</span>
			<span class="zaglavlje-izbornik__brza zaglavlje-izbornik__brza--mirna">
				<span class="zaglavlje-izbornik__brza-ikona"><?php farmaceut_ikona( 'layout-alt-02.svg', 18, 18 ); ?></span>
				<?php esc_html_e( 'Portal', 'farmaceut' ); ?>
			</span>
		</div>
	</div>
	<div class="zaglavlje-izbornik__drill" data-izbornik-drill>
		<div class="zaglavlje-izbornik__drill-glava">
			<p class="zaglavlje-izbornik__drill-naslov" data-izbornik-drill-naslov></p>
			<a class="zaglavlje-izbornik__drill-sve" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>" data-izbornik-drill-sve>
				<?php esc_html_e( 'Pogledaj sve', 'farmaceut' ); ?>
				<?php farmaceut_ikona( 'chevron-right-menu.svg', 18, 18 ); ?>
			</a>
		</div>
		<div class="zaglavlje-izbornik__drill-razdjelnik" aria-hidden="true"></div>
		<template id="izbornik-drill-chevron"><?php farmaceut_ikona( 'chevron-right-menu.svg', 18, 18 ); ?></template>
		<ul class="zaglavlje-izbornik__drill-popis" data-izbornik-drill-popis></ul>
	</div>
	<div class="zaglavlje-izbornik__dno">
		<?php if ( $farmaceut_prijavljen ) : ?>
			<a class="gumb gumb--outline zaglavlje-izbornik__odjava" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Odjava', 'farmaceut' ); ?></a>
		<?php else : ?>
			<a class="gumb zaglavlje-izbornik__prijava" href="<?php echo esc_url( farmaceut_url_racuna() ); ?>">
				<?php farmaceut_ikona( 'user-prijava.svg', 18, 18 ); ?>
				<?php esc_html_e( 'Prijava', 'farmaceut' ); ?>
			</a>
		<?php endif; ?>
	</div>
</dialog>
<script type="application/json" data-mega-stablo><?php echo wp_json_encode( farmaceut_mega_podaci()['kategorije'], JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
