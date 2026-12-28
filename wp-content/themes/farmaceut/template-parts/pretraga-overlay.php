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
				<input id="pretraga-sloj-polje" class="pretraga-sloj__polje" type="search" name="s" placeholder="<?php esc_attr_e( 'Pretraži...', 'farmaceut' ); ?>" autocomplete="off" data-pretraga-overlay-polje>
				<input type="hidden" name="post_type" value="product">
				<button class="pretraga-sloj__ocisti" type="button" data-pretraga-ocisti hidden aria-label="<?php esc_attr_e( 'Obriši unos', 'farmaceut' ); ?>">
					<?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?>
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

			<section class="pretraga-popularne">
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

		<div class="pretraga-sloj__tijelo" data-pretraga-tipkanje hidden>
			<ul class="pretraga-pojmovi" data-pretraga-pojmovi></ul>
			<a class="pretraga-sve" data-pretraga-sve href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php farmaceut_ikona( 'search-sm.svg', 18, 18 ); ?>
				<span><?php esc_html_e( 'Prikaži sve rezultate', 'farmaceut' ); ?></span>
			</a>
			<section class="pretraga-prijedlozi">
				<h2 class="pretraga-sloj__naslov"><?php esc_html_e( 'Prijedlozi proizvoda', 'farmaceut' ); ?></h2>
				<ul class="pretraga-prijedlozi__popis" data-pretraga-proizvodi></ul>
			</section>
		</div>
	</div>
</div>
<template data-pretraga-sat><?php farmaceut_ikona( 'clock-rewind.svg', 18, 18 ); ?></template>
<template data-pretraga-lupa><?php farmaceut_ikona( 'search-sm.svg', 18, 18 ); ?></template>
