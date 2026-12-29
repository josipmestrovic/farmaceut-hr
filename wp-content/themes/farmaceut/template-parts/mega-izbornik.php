<?php
/**
 * Desktop ploče mega izbornika.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_mega = farmaceut_mega_podaci();
?>
<div class="mega-izbornik" data-mega hidden>
	<div class="mega-izbornik__ploca" data-mega-ploca="kategorije" hidden>
		<div class="mega-izbornik__stupci">
			<?php foreach ( $farmaceut_mega['kategorije'] as $farmaceut_stupac ) : ?>
				<div class="mega-izbornik__stupac">
					<a class="mega-izbornik__naslov" href="<?php echo esc_url( $farmaceut_stupac['url'] ); ?>">
						<?php echo esc_html( $farmaceut_stupac['naziv'] ); ?>
						<?php farmaceut_ikona( 'arrow-narrow-right.svg', 18, 18 ); ?>
					</a>
					<?php if ( $farmaceut_stupac['djeca'] ) : ?>
						<ul class="mega-izbornik__popis">
							<?php foreach ( $farmaceut_stupac['djeca'] as $farmaceut_dijete ) : ?>
								<li>
									<a class="mega-izbornik__stavka" href="<?php echo esc_url( $farmaceut_dijete['url'] ); ?>"><?php echo esc_html( $farmaceut_dijete['naziv'] ); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<span class="mega-izbornik__razdjelnik" aria-hidden="true"></span>
		<aside class="mega-izbornik__bocno">
			<a class="mega-izbornik__naslov" href="<?php echo esc_url( $farmaceut_mega['trgovina'] ); ?>">
				<?php esc_html_e( 'Pogledaj sve', 'farmaceut' ); ?>
				<?php farmaceut_ikona( 'arrow-narrow-right.svg', 18, 18 ); ?>
			</a>
			<p class="mega-izbornik__oznaka"><?php esc_html_e( 'Izdvojeno u kategoriji', 'farmaceut' ); ?></p>
			<a class="mega-izbornik__posebno mega-izbornik__posebno--akcija" href="<?php echo esc_url( $farmaceut_mega['akcija'] ); ?>">
				<?php esc_html_e( 'Na akciji', 'farmaceut' ); ?>
				<span class="oznaka-akcija" aria-hidden="true">%</span>
			</a>
			<a class="mega-izbornik__posebno mega-izbornik__posebno--naj" href="<?php echo esc_url( $farmaceut_mega['najprodavanije'] ); ?>">
				<?php esc_html_e( 'Najprodavanije', 'farmaceut' ); ?>
				<span class="oznaka-najprodavanije" aria-hidden="true"><?php farmaceut_ikona( 'trend-up-01.svg', 18, 18 ); ?></span>
			</a>
			<?php if ( $farmaceut_mega['istaknuti'] ) : ?>
				<p class="mega-izbornik__oznaka"><?php esc_html_e( 'Najpopularniji brend', 'farmaceut' ); ?></p>
				<a class="mega-izbornik__posebno mega-izbornik__posebno--brend" href="<?php echo esc_url( $farmaceut_mega['istaknuti'][0]['url'] ); ?>"><?php echo esc_html( $farmaceut_mega['istaknuti'][0]['naziv'] ); ?></a>
			<?php endif; ?>
		</aside>
	</div>

	<div class="mega-izbornik__ploca" data-mega-ploca="brendovi" hidden>
		<div class="mega-izbornik__stupci">
			<?php foreach ( farmaceut_mega_stupci( $farmaceut_mega['brendovi'], 4, 5 ) as $farmaceut_stupac ) : ?>
				<ul class="mega-izbornik__stupac mega-izbornik__popis">
					<?php foreach ( $farmaceut_stupac as $farmaceut_brend ) : ?>
						<li>
							<a class="mega-izbornik__stavka" href="<?php echo esc_url( $farmaceut_brend['url'] ); ?>"><?php echo esc_html( $farmaceut_brend['naziv'] ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endforeach; ?>
		</div>
		<span class="mega-izbornik__razdjelnik" aria-hidden="true"></span>
		<aside class="mega-izbornik__bocno">
			<a class="mega-izbornik__naslov" href="<?php echo esc_url( $farmaceut_mega['trgovina'] ); ?>">
				<?php esc_html_e( 'Pogledaj sve', 'farmaceut' ); ?>
				<?php farmaceut_ikona( 'arrow-narrow-right.svg', 18, 18 ); ?>
			</a>
			<?php if ( $farmaceut_mega['istaknuti'] ) : ?>
				<p class="mega-izbornik__oznaka"><?php esc_html_e( 'Najpopularniji brendovi', 'farmaceut' ); ?></p>
				<?php foreach ( $farmaceut_mega['istaknuti'] as $farmaceut_brend ) : ?>
					<a class="mega-izbornik__posebno mega-izbornik__posebno--brend" href="<?php echo esc_url( $farmaceut_brend['url'] ); ?>"><?php echo esc_html( $farmaceut_brend['naziv'] ); ?></a>
				<?php endforeach; ?>
			<?php endif; ?>
		</aside>
	</div>

	<?php if ( $farmaceut_mega['ima_ciljeve'] ) : ?>
		<div class="mega-izbornik__ploca" data-mega-ploca="ciljevi" hidden>
			<div class="mega-izbornik__stupci">
				<?php foreach ( $farmaceut_mega['ciljevi'] as $farmaceut_stupac ) : ?>
					<div class="mega-izbornik__stupac">
						<?php if ( $farmaceut_stupac['url'] ) : ?>
							<a class="mega-izbornik__naslov" href="<?php echo esc_url( $farmaceut_stupac['url'] ); ?>"><?php echo esc_html( $farmaceut_stupac['naziv'] ); ?></a>
						<?php else : ?>
							<p class="mega-izbornik__naslov"><?php echo esc_html( $farmaceut_stupac['naziv'] ); ?></p>
						<?php endif; ?>
						<ul class="mega-izbornik__popis">
							<?php foreach ( $farmaceut_stupac['djeca'] as $farmaceut_dijete ) : ?>
								<li>
									<a class="mega-izbornik__stavka" href="<?php echo esc_url( $farmaceut_dijete['url'] ); ?>"><?php echo esc_html( $farmaceut_dijete['naziv'] ); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
