<?php
/**
 * Prednosti kupovine na naslovnici.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_koristi = array(
	array(
		'ikona'  => 'korist-dostava.svg',
		'naslov' => __( 'Besplatna dostava', 'farmaceut' ),
		'opis'   => __( 'Za sve narudžbe iznad 40 €', 'farmaceut' ),
	),
	array(
		'ikona'  => 'korist-povrat.svg',
		'naslov' => __( 'Siguran povrat do 14 dana', 'farmaceut' ),
		'opis'   => __( 'Bez dodatnih pitanja', 'farmaceut' ),
	),
	array(
		'ikona'  => 'korist-nagrade.svg',
		'naslov' => __( 'Nagrade', 'farmaceut' ),
		'opis'   => __( 'Ostavi recenziju i ostvari popust', 'farmaceut' ),
	),
);
?>
<section class="naslovnica-sekcija naslovnica-koristi" aria-labelledby="naslovnica-koristi">
	<div class="naslovnica-sekcija__zaglavlje naslovnica-sekcija__zaglavlje--sredina">
		<h2 class="naslovnica-sekcija__naslov" id="naslovnica-koristi"><?php esc_html_e( 'Zašto kupovati kod nas?', 'farmaceut' ); ?></h2>
	</div>
	<ul class="naslovnica-koristi__popis">
		<?php foreach ( $farmaceut_koristi as $farmaceut_korist ) : ?>
			<li class="naslovnica-korist">
				<?php farmaceut_ikona( $farmaceut_korist['ikona'], 24, 24 ); ?>
				<div>
					<p class="naslovnica-korist__naslov"><?php echo esc_html( $farmaceut_korist['naslov'] ); ?></p>
					<p class="naslovnica-korist__opis"><?php echo esc_html( $farmaceut_korist['opis'] ); ?></p>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
