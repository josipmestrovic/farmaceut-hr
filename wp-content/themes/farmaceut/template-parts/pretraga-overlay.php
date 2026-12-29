<?php
/**
 * Overlay pretrage: fokus i tipkanje.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_popularne = farmaceut_pretraga_popularne();
?>
<div class="pretraga-sloj" id="pretraga-sloj" data-pretraga-sloj hidden>
	<div class="pretraga-sloj__preklop" data-pretraga-zatvori tabindex="-1"></div>
	<div class="pretraga-sloj__okvir" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Pretraga', 'farmaceut' ); ?>">
		<div class="pretraga-sloj__zaglavlje">
			<button class="pretraga-sloj__natrag" type="button" data-pretraga-zatvori aria-label="<?php esc_attr_e( 'Zatvori pretragu', 'farmaceut' ); ?>">
				<span class="pretraga-sloj__natrag-krug"><?php farmaceut_ikona( 'chevron-left.svg', 18, 18 ); ?></span>
			</button>
			<form class="pretraga-sloj__obrazac" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-pretraga-overlay-obrazac>
				<label class="screen-reader-text" for="pretraga-sloj-polje"><?php esc_html_e( 'Pretraga', 'farmaceut' ); ?></label>
				<span class="pretraga-sloj__ikona"><?php farmaceut_ikona( 'search-sm.svg', 24, 24 ); ?></span>
				<input id="pretraga-sloj-polje" class="pretraga-sloj__polje" type="search" name="s" placeholder="<?php esc_attr_e( 'Pretraži...', 'farmaceut' ); ?>" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="pretraga-pojmovi" data-pretraga-overlay-polje>
				<input type="hidden" name="post_type" value="product">
				<button class="pretraga-sloj__ocisti" type="button" data-pretraga-ocisti hidden aria-label="<?php esc_attr_e( 'Obriši unos', 'farmaceut' ); ?>">
					<?php farmaceut_ikona( 'x-close-polje.svg', 24, 24 ); ?>
				</button>
			</form>
		</div>

		<div class="pretraga-sloj__tijelo" data-pretraga-fokus>
			<section class="pretraga-nedavne" data-pretraga-nedavne hidden>
				<div class="pretraga-nedavne__zaglavlje">
					<h2 class="pretraga-sloj__naslov"><?php esc_html_e( 'Nedavna pretraživanja', 'farmaceut' ); ?></h2>
					<button class="pretraga-nedavne__sve" type="button" data-pretraga-izbrisi-sve>
						<span><?php esc_html_e( 'Izbriši sve', 'farmaceut' ); ?></span>
						<span class="pretraga-nedavne__kos"><?php farmaceut_ikona( 'trash-01.svg', 18, 18 ); ?></span>
					</button>
				</div>
				<ul class="pretraga-nedavne__popis" data-pretraga-nedavne-popis></ul>
			</section>

			<section class="pretraga-popularne" data-pretraga-popularne>
				<h2 class="pretraga-sloj__naslov"><?php esc_html_e( 'Popularne pretrage', 'farmaceut' ); ?></h2>
				<ul class="pretraga-popularne__popis">
					<?php foreach ( $farmaceut_popularne as $farmaceut_pojam ) : ?>
						<li>
							<a class="pretraga-popularne__cip" href="<?php echo esc_url( class_exists( 'Farmaceut_Shop_Pretraga' ) ? Farmaceut_Shop_Pretraga::url_rezultata( $farmaceut_pojam ) : home_url( '/' ) ); ?>"><?php echo esc_html( $farmaceut_pojam ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		</div>

		<div class="pretraga-sloj__tijelo pretraga-sloj__tijelo--tipkanje" data-pretraga-tipkanje hidden>
			<ul class="pretraga-pojmovi" id="pretraga-pojmovi" role="listbox" aria-label="<?php esc_attr_e( 'Prijedlozi pretrage', 'farmaceut' ); ?>" data-pretraga-pojmovi></ul>
			<a class="pretraga-sve" data-pretraga-sve href="<?php echo esc_url( home_url( '/' ) ); ?>" hidden>
				<?php farmaceut_ikona( 'search-sm-plavi.svg', 18, 18 ); ?>
				<span><?php esc_html_e( 'Prikaži sve rezultate', 'farmaceut' ); ?></span>
			</a>
			<p class="pretraga-nema" data-pretraga-nema hidden></p>
			<section class="pretraga-popularne" data-pretraga-popularne-prazno hidden>
				<h2 class="pretraga-sloj__naslov"><?php esc_html_e( 'Popularne pretrage', 'farmaceut' ); ?></h2>
				<ul class="pretraga-popularne__popis">
					<?php foreach ( $farmaceut_popularne as $farmaceut_pojam ) : ?>
						<li>
							<a class="pretraga-popularne__cip" href="<?php echo esc_url( class_exists( 'Farmaceut_Shop_Pretraga' ) ? Farmaceut_Shop_Pretraga::url_rezultata( $farmaceut_pojam ) : home_url( '/' ) ); ?>"><?php echo esc_html( $farmaceut_pojam ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
			<section class="pretraga-prijedlozi" data-pretraga-prijedlozi hidden>
				<h2 class="pretraga-sloj__naslov"><?php esc_html_e( 'Prijedlozi proizvoda', 'farmaceut' ); ?></h2>
				<div class="pretraga-prijedlozi__okvir">
					<button class="pretraga-prijedlozi__strelica pretraga-prijedlozi__strelica--lijevo" type="button" data-pretraga-natrag hidden aria-label="<?php esc_attr_e( 'Prethodni prijedlozi', 'farmaceut' ); ?>">
						<span class="pretraga-prijedlozi__krug"><?php farmaceut_ikona( 'chevron-right.svg', 18, 18 ); ?></span>
					</button>
					<ul class="pretraga-prijedlozi__popis" data-pretraga-proizvodi></ul>
					<button class="pretraga-prijedlozi__strelica pretraga-prijedlozi__strelica--desno" type="button" data-pretraga-naprijed hidden aria-label="<?php esc_attr_e( 'Sljedeći prijedlozi', 'farmaceut' ); ?>">
						<span class="pretraga-prijedlozi__krug"><?php farmaceut_ikona( 'chevron-right.svg', 18, 18 ); ?></span>
					</button>
				</div>
			</section>
			<p class="screen-reader-text" data-pretraga-najava aria-live="polite"></p>
		</div>
	</div>
</div>
<template data-pretraga-sat><?php farmaceut_ikona( 'clock-rewind.svg', 18, 18 ); ?></template>
<template data-pretraga-lupa><?php farmaceut_ikona( 'search-sm.svg', 18, 18 ); ?></template>
