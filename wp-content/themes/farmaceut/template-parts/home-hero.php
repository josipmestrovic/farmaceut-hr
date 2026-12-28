<?php
/**
 * Hero karusel naslovnice.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_slajdovi = farmaceut_home_slajdovi();
if ( ! $farmaceut_slajdovi ) {
	return;
}

$farmaceut_uri  = get_template_directory_uri() . '/assets/slike/';
$farmaceut_prvi = $farmaceut_slajdovi[0];
$farmaceut_broj = count( $farmaceut_slajdovi );
?>
<section class="naslovnica-hero" aria-roledescription="<?php esc_attr_e( 'karusel', 'farmaceut' ); ?>" aria-label="<?php esc_attr_e( 'Istaknute ponude', 'farmaceut' ); ?>" data-home-hero>
	<div class="naslovnica-hero__okvir">
		<?php foreach ( $farmaceut_slajdovi as $farmaceut_i => $farmaceut_slajd ) : ?>
			<?php
			$farmaceut_aktivan = 0 === $farmaceut_i;
			$farmaceut_mobile  = $farmaceut_uri . $farmaceut_slajd['slika_mobile'];
			$farmaceut_desktop = $farmaceut_uri . $farmaceut_slajd['slika_desktop'];
			$farmaceut_pored   = $farmaceut_uri . $farmaceut_slajd['slika_sporedna'];
			?>
			<article
				class="naslovnica-hero__slajd<?php echo $farmaceut_aktivan ? ' is-aktivan' : ''; ?>"
				data-home-slajd
				data-url="<?php echo esc_url( $farmaceut_slajd['url'] ); ?>"
				data-cta="<?php echo esc_attr( $farmaceut_slajd['cta'] ); ?>"
				<?php echo $farmaceut_aktivan ? '' : ' hidden'; ?>
			>
				<div class="naslovnica-hero__glavni">
					<picture>
						<source media="(min-width: 1024px)" srcset="<?php echo esc_url( $farmaceut_desktop ); ?>">
						<img
							src="<?php echo esc_url( $farmaceut_mobile ); ?>"
							alt="<?php echo esc_attr( $farmaceut_slajd['naslov'] ); ?>"
							width="343"
							height="153"
							<?php echo $farmaceut_aktivan ? 'fetchpriority="high"' : 'loading="lazy"'; ?>
							decoding="async"
						>
					</picture>
					<div class="naslovnica-hero__tekst">
						<p class="naslovnica-hero__naslov">
							<?php if ( $farmaceut_slajd['istaknuto'] ) : ?>
								<span class="naslovnica-hero__istaknuto"><?php echo esc_html( $farmaceut_slajd['istaknuto'] ); ?></span>
							<?php endif; ?>
							<?php echo esc_html( $farmaceut_slajd['ostatak'] ? $farmaceut_slajd['ostatak'] : $farmaceut_slajd['naslov'] ); ?>
						</p>
					</div>
				</div>
				<div class="naslovnica-hero__sporedni">
					<img
						src="<?php echo esc_url( $farmaceut_pored ); ?>"
						alt=""
						width="687"
						height="455"
						loading="lazy"
						decoding="async"
					>
				</div>
			</article>
		<?php endforeach; ?>
	</div>

	<div class="naslovnica-hero__akcije">
		<div class="naslovnica-hero__paginacija">
			<div class="naslovnica-hero__kontrole">
				<button class="naslovnica-hero__kontrola" type="button" data-home-prethodni>
					<span class="naslovnica-hero__krug"><?php farmaceut_ikona( 'chevron-left-hero.svg', 20, 20 ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Prethodni slajd', 'farmaceut' ); ?></span>
				</button>
				<button class="naslovnica-hero__kontrola" type="button" data-home-pauza aria-pressed="false">
					<span class="naslovnica-hero__krug naslovnica-hero__krug--pauza" data-home-ikona-pauza><?php farmaceut_ikona( 'pauza-hero.svg', 20, 20 ); ?></span>
					<span class="naslovnica-hero__krug naslovnica-hero__krug--play" data-home-ikona-play hidden><?php farmaceut_ikona( 'play-hero.svg', 20, 20 ); ?></span>
					<span class="screen-reader-text" data-home-pauza-tekst><?php esc_html_e( 'Pauziraj karusel', 'farmaceut' ); ?></span>
				</button>
				<button class="naslovnica-hero__kontrola" type="button" data-home-sljedeci>
					<span class="naslovnica-hero__krug"><?php farmaceut_ikona( 'chevron-right-hero.svg', 20, 20 ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Sljedeći slajd', 'farmaceut' ); ?></span>
				</button>
			</div>
			<p class="naslovnica-hero__brojac" data-home-brojac aria-live="polite">1/<?php echo esc_html( (string) $farmaceut_broj ); ?></p>
		</div>
		<a class="gumb naslovnica-hero__cta" href="<?php echo esc_url( $farmaceut_prvi['url'] ); ?>" data-home-cta><?php echo esc_html( $farmaceut_prvi['cta'] ); ?></a>
	</div>
</section>
