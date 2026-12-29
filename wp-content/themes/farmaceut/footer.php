<?php
/**
 * Podnožje teme Farmaceut.
 *
 * @package Farmaceut
 */
?>
<?php if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) : ?>
<footer class="podnozje" role="contentinfo">
	<div class="podnozje__sadrzaj">
		<div class="podnozje__vrh">
			<div class="podnozje__brend">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php farmaceut_slika( 'logotip.svg', 298, 44, get_bloginfo( 'name' ), 'podnozje__logotip' ); ?>
				</a>
				<p class="podnozje__slogan"><?php esc_html_e( 'Pametan izbor za tvoje zdravlje.', 'farmaceut' ); ?></p>
			</div>
			<div class="podnozje__newsletter">
				<p class="podnozje__naslov"><?php esc_html_e( 'Prijavi se na newsletter', 'farmaceut' ); ?></p>
				<p class="podnozje__opis"><?php esc_html_e( 'Primaj novosti i popuste putem e-maila', 'farmaceut' ); ?></p>
				<form class="podnozje-newsletter" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="post" data-newsletter>
					<label class="screen-reader-text" for="podnozje-email"><?php esc_html_e( 'E-mail', 'farmaceut' ); ?></label>
					<input id="podnozje-email" class="podnozje-newsletter__polje" type="email" name="email" placeholder="<?php esc_attr_e( 'Upiši e-mail...', 'farmaceut' ); ?>" required>
					<button class="podnozje-newsletter__gumb" type="submit">
						<span class="podnozje-newsletter__krug" aria-hidden="true">
							<?php farmaceut_ikona( 'arrow-newsletter.svg', 24, 24 ); ?>
						</span>
						<span class="screen-reader-text"><?php esc_html_e( 'Prijavi se na newsletter', 'farmaceut' ); ?></span>
					</button>
				</form>
				<p class="podnozje-newsletter__poruka" data-newsletter-poruka hidden><?php esc_html_e( 'Prijava na newsletter još nije povezana.', 'farmaceut' ); ?></p>
			</div>
		</div>

		<div class="podnozje__stupci">
			<div class="podnozje__kontakt-blok">
				<div class="podnozje__kontakt-stupac">
					<p class="podnozje__naslov"><?php esc_html_e( 'Kontakt', 'farmaceut' ); ?></p>
					<p class="podnozje__kontakt">
						<?php farmaceut_ikona( 'phone-footer.svg', 24, 24 ); ?>
						<a href="tel:+385977025183">+385 97 702 5183</a>
					</p>
					<p class="podnozje__kontakt">
						<?php farmaceut_ikona( 'mail-01.svg', 24, 24 ); ?>
						<a href="mailto:info@farmaceut.hr">info@farmaceut.hr</a>
					</p>
				</div>
				<div class="podnozje__mreze-stupac">
					<p class="podnozje__naslov"><?php esc_html_e( 'Društvene mreže', 'farmaceut' ); ?></p>
					<div class="podnozje__mreze">
						<span class="podnozje__mreza"><?php farmaceut_slika( 'social-linkedin.svg', 30, 30, 'LinkedIn', 'podnozje__mreza-ikona' ); ?></span>
						<span class="podnozje__mreza"><?php farmaceut_slika( 'social-instagram.svg', 30, 30, 'Instagram', 'podnozje__mreza-ikona' ); ?></span>
						<span class="podnozje__mreza"><?php farmaceut_slika( 'social-facebook.svg', 30, 30, 'Facebook', 'podnozje__mreza-ikona' ); ?></span>
					</div>
				</div>
			</div>

			<nav class="podnozje__stupac" aria-label="<?php esc_attr_e( 'Navigacija', 'farmaceut' ); ?>">
				<p class="podnozje__naslov"><?php esc_html_e( 'Navigacija', 'farmaceut' ); ?></p>
				<a href="<?php echo esc_url( home_url( '/o-nama/' ) ); ?>"><?php esc_html_e( 'O nama', 'farmaceut' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/kontakt/' ) ); ?>"><?php esc_html_e( 'Kontakt', 'farmaceut' ); ?></a>
				<span><?php esc_html_e( 'Podaci o tvrtki', 'farmaceut' ); ?></span>
				<span><?php esc_html_e( 'Portal zdravlja', 'farmaceut' ); ?></span>
				<span><?php esc_html_e( 'Forum zdravlja', 'farmaceut' ); ?></span>
			</nav>

			<nav class="podnozje__stupac" aria-label="<?php esc_attr_e( 'Podrška', 'farmaceut' ); ?>">
				<p class="podnozje__naslov"><?php esc_html_e( 'Podrška', 'farmaceut' ); ?></p>
				<a href="<?php echo esc_url( home_url( '/refund_returns/' ) ); ?>"><?php esc_html_e( 'Povrati i reklamacije', 'farmaceut' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/dostava/' ) ); ?>"><?php esc_html_e( 'Dostava', 'farmaceut' ); ?></a>
				<span><?php esc_html_e( 'Kako kupiti', 'farmaceut' ); ?></span>
				<span><?php esc_html_e( 'Pitaj ljekarnika', 'farmaceut' ); ?></span>
				<a class="podnozje__podrska-link" href="<?php echo esc_url( home_url( '/podrska/' ) ); ?>">
					<?php esc_html_e( 'Centar za podršku', 'farmaceut' ); ?>
					<?php farmaceut_ikona( 'arrow-narrow-right.svg', 18, 18 ); ?>
				</a>
			</nav>

			<nav class="podnozje__stupac" aria-label="<?php esc_attr_e( 'Uvjeti i pravila', 'farmaceut' ); ?>">
				<p class="podnozje__naslov"><?php esc_html_e( 'Uvjeti i pravila', 'farmaceut' ); ?></p>
				<a href="<?php echo esc_url( home_url( '/uvjeti-poslovanja/' ) ); ?>"><?php esc_html_e( 'Uvjeti poslovanja', 'farmaceut' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/uvjeti-koristenja/' ) ); ?>"><?php esc_html_e( 'Uvjeti korištenja', 'farmaceut' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/pravila-privatnosti/' ) ); ?>"><?php esc_html_e( 'Politika privatnosti', 'farmaceut' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/politika-kolacica/' ) ); ?>"><?php esc_html_e( 'Politika kolačića', 'farmaceut' ); ?></a>
			</nav>
		</div>

		<div class="podnozje__pravno">
			<div class="podnozje__provjera">
				<p class="podnozje__podnaslov"><?php esc_html_e( 'Stručna provjera sadržaja', 'farmaceut' ); ?></p>
				<p class="podnozje__provjera-tekst">
					<?php esc_html_e( 'Svi zdravstveni savjeti, članci i opisi proizvoda na farmaceut.hr pripremljeni su i recenzirani pod nadzorom stručnih osoba. Sadržaj je isključivo informativnog karaktera i ne zamjenjuje stručni medicinski savjet, dijagnozu ili terapiju.', 'farmaceut' ); ?>
					<a href="<?php echo esc_url( home_url( '/strucna-provjera/' ) ); ?>"><?php esc_html_e( 'Saznaj više', 'farmaceut' ); ?></a>
				</p>
			</div>
			<div class="podnozje__placanje">
				<p class="podnozje__podnaslov"><?php esc_html_e( 'Siguran način plaćanja', 'farmaceut' ); ?></p>
				<div class="podnozje__kartice">
					<span class="podnozje__kartica podnozje__kartica--gpay">
						<?php farmaceut_slika( 'pay-gpay-g.svg', 12, 12, '', '' ); ?>
						<?php farmaceut_slika( 'pay-gpay-pay.svg', 18, 10, 'Google Pay', '' ); ?>
					</span>
					<?php farmaceut_slika( 'pay-apple.svg', 40, 27, 'Apple Pay', 'podnozje__kartica-slika' ); ?>
					<span class="podnozje__kartica"><?php farmaceut_slika( 'pay-paypal.svg', 24, 16, 'PayPal', '' ); ?></span>
					<span class="podnozje__kartica"><?php farmaceut_slika( 'pay-keks.webp', 31, 14, 'KeksPay', '' ); ?></span>
					<span class="podnozje__kartica"><?php farmaceut_slika( 'pay-bank.svg', 18, 18, __( 'Bankovna uplata', 'farmaceut' ), '' ); ?></span>
					<span class="podnozje__kartica"><?php farmaceut_slika( 'pay-cash.svg', 18, 18, __( 'Pouzeće', 'farmaceut' ), '' ); ?></span>
				</div>
				<div class="podnozje__kartice">
					<?php farmaceut_slika( 'pay-amex.svg', 40, 27, 'American Express', 'podnozje__kartica-slika' ); ?>
					<span class="podnozje__kartica"><?php farmaceut_slika( 'pay-diners.svg', 24, 16, 'Diners Club', '' ); ?></span>
					<?php farmaceut_slika( 'pay-visa.svg', 40, 27, 'Visa', 'podnozje__kartica-slika' ); ?>
					<span class="podnozje__kartica"><?php farmaceut_slika( 'pay-discover.svg', 32, 16, 'Discover', '' ); ?></span>
					<span class="podnozje__kartica"><?php farmaceut_slika( 'pay-maestro.svg', 28, 16, 'Maestro', '' ); ?></span>
					<span class="podnozje__kartica"><?php farmaceut_slika( 'pay-mastercard.svg', 28, 16, 'Mastercard', '' ); ?></span>
				</div>
			</div>
		</div>

		<div class="podnozje__kredit">
			<p><?php esc_html_e( 'Izrada web trgovine:', 'farmaceut' ); ?></p>
			<span class="podnozje__ecom-tekst"><?php esc_html_e( 'E-COM', 'farmaceut' ); ?></span>
			<?php farmaceut_ikona( 'arrow-narrow-up-right.svg', 18, 18 ); ?>
			<?php farmaceut_slika( 'ecom.svg', 63, 14, 'E-COM', 'podnozje__ecom' ); ?>
		</div>
	</div>
</footer>
<?php endif; ?>

<?php if ( function_exists( 'WC' ) ) : ?>
	<?php get_template_part( 'template-parts/popup-dodano' ); ?>
	<?php if ( function_exists( 'is_cart' ) && is_cart() ) : ?>
		<?php get_template_part( 'template-parts/popup-ukloni-kosaricu' ); ?>
		<?php get_template_part( 'template-parts/popup-kosarica-callout' ); ?>
		<?php get_template_part( 'template-parts/popup-kosarica-detalji' ); ?>
		<?php get_template_part( 'template-parts/popup-promo-kod' ); ?>
		<?php get_template_part( 'template-parts/kosarica-picker' ); ?>
	<?php endif; ?>
	<?php if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) : ?>
		<?php get_template_part( 'template-parts/popup-blagajna-proizvodi' ); ?>
		<?php get_template_part( 'template-parts/popup-blagajna-detalji' ); ?>
		<?php get_template_part( 'template-parts/popup-blagajna-prijava' ); ?>
		<?php get_template_part( 'template-parts/popup-blagajna-pouzece' ); ?>
		<?php get_template_part( 'template-parts/popup-blagajna-izlaz' ); ?>
		<?php get_template_part( 'template-parts/popup-blagajna-paketomat' ); ?>
	<?php endif; ?>
<?php endif; ?>

<?php get_template_part( 'template-parts/popup-zasto-racun' ); ?>
<?php if ( function_exists( 'is_account_page' ) && is_account_page() && is_user_logged_in() ) : ?>
	<?php get_template_part( 'template-parts/popup-racun-info' ); ?>
<?php endif; ?>
<?php get_template_part( 'template-parts/toast' ); ?>
<?php get_template_part( 'template-parts/pretraga-overlay' ); ?>

<?php wp_footer(); ?>
</body>
</html>
