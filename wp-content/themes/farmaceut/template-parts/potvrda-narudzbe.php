<?php
/**
 * Sadržaj potvrde narudžbe.
 *
 * @package Farmaceut
 *
 * @var array<string,mixed> $farmaceut_potvrda Confirmation data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_narudzba = $farmaceut_potvrda['narudzba'];
$farmaceut_stanje   = 'uspjeh';
if ( $farmaceut_potvrda['neuspjeh'] ) {
	$farmaceut_stanje = 'neuspjeh';
} elseif ( $farmaceut_potvrda['uplata'] || $farmaceut_potvrda['cekanje'] ) {
	$farmaceut_stanje = 'uplata';
} elseif ( $farmaceut_potvrda['zatvorena'] ) {
	$farmaceut_stanje = 'zatvorena';
}
?>
<div class="potvrda potvrda--<?php echo esc_attr( $farmaceut_stanje ); ?>" data-potvrda>
	<header class="potvrda__zaglavlje">
		<?php if ( $farmaceut_potvrda['neuspjeh'] ) : ?>
			<?php farmaceut_ikona( 'slash-circle-02.svg', 30, 30 ); ?>
			<h1 class="potvrda__naslov potvrda__naslov--greska"><?php esc_html_e( 'Narudžba nije uspješna.', 'farmaceut' ); ?></h1>
			<p class="potvrda__uvod"><?php esc_html_e( 'Plaćanje nije provedeno i tvoj račun nije terećen. Tvoja košarica je i dalje spremljena.', 'farmaceut' ); ?></p>
			<a class="gumb potvrda__ponovo" href="
			<?php
			echo esc_url(
				wp_nonce_url(
					add_query_arg(
						array(
							'farmaceut_ponovi' => '1',
							'narudzba'         => $farmaceut_narudzba->get_id(),
							'kljuc'            => $farmaceut_narudzba->get_order_key(),
						),
						$farmaceut_narudzba->get_checkout_order_received_url()
					),
					'farmaceut-ponovi-' . $farmaceut_narudzba->get_id()
				)
			);
			?>
													"><?php esc_html_e( 'Pokušaj ponovo', 'farmaceut' ); ?></a>
		<?php elseif ( $farmaceut_potvrda['cekanje'] ) : ?>
			<?php farmaceut_ikona( 'clock.svg', 30, 30 ); ?>
			<h1 class="potvrda__naslov"><?php esc_html_e( 'Plaćanje se još potvrđuje.', 'farmaceut' ); ?></h1>
			<div class="potvrda__poruka potvrda__poruka--uplata">
				<p><?php esc_html_e( 'Narudžba je zaprimljena. Pričekaj potvrdu plaćanja i nemoj ponovno plaćati dok se status ne promijeni.', 'farmaceut' ); ?></p>
			</div>
		<?php elseif ( $farmaceut_potvrda['zatvorena'] ) : ?>
			<?php farmaceut_ikona( 'info-circle.svg', 30, 30 ); ?>
			<h1 class="potvrda__naslov"><?php esc_html_e( 'Ova narudžba više nije aktivna.', 'farmaceut' ); ?></h1>
			<div class="potvrda__poruka">
				<p><?php esc_html_e( 'Narudžba je otkazana ili je iznos vraćen. Za novu kupnju kreni iz košarice.', 'farmaceut' ); ?></p>
			</div>
		<?php elseif ( $farmaceut_potvrda['uplata'] ) : ?>
			<?php farmaceut_ikona( 'clock.svg', 30, 30 ); ?>
			<h1 class="potvrda__naslov"><?php esc_html_e( 'Narudžba je zaprimljena –', 'farmaceut' ); ?> <span class="potvrda__ceka"><?php esc_html_e( 'čeka se uplata', 'farmaceut' ); ?></span></h1>
			<div class="potvrda__poruka potvrda__poruka--uplata">
				<p><?php esc_html_e( 'Podatke za uplatu i barkod poslali smo ti i na e-mail. Paket šaljemo čim evidentiramo uplatu.', 'farmaceut' ); ?></p>
				<p class="potvrda__sitno"><?php esc_html_e( 'Ako e-mail ne stigne za par minuta, provjeri mapu Promocije (Promotions) ili Neželjena pošta (Spam).', 'farmaceut' ); ?></p>
			</div>
		<?php else : ?>
			<?php farmaceut_ikona( 'check-circle-broken.svg', 30, 30 ); ?>
			<h1 class="potvrda__naslov potvrda__naslov--uspjeh"><?php esc_html_e( 'Narudžba je uspješna.', 'farmaceut' ); ?></h1>
			<div class="potvrda__poruka potvrda__poruka--uspjeh">
				<p><?php esc_html_e( 'Potvrda narudžbe poslana je na tvoj e-mail.', 'farmaceut' ); ?></p>
				<p class="potvrda__sitno"><?php esc_html_e( 'Ako e-mail ne stigne za par minuta, provjeri mapu Promocije (Promotions) ili Neželjena pošta (Spam).', 'farmaceut' ); ?></p>
			</div>
		<?php endif; ?>
	</header>

	<div class="potvrda__tijelo">
	<div class="potvrda__mreza">
		<?php if ( $farmaceut_potvrda['uplata'] ) : ?>
			<section class="potvrda__blok" aria-labelledby="potvrda-uplata">
				<h2 class="potvrda__blok-naslov" id="potvrda-uplata"><?php esc_html_e( 'Podaci za uplatu', 'farmaceut' ); ?> <?php farmaceut_ikona( 'bank.svg', 18, 18 ); ?></h2>
				<div class="potvrda__kartica">
					<?php
					$farmaceut_redovi = array(
						array( __( 'Primatelj:', 'farmaceut' ), (string) $farmaceut_potvrda['primatelj'], (string) $farmaceut_potvrda['primatelj'] ),
						array( __( 'IBAN:', 'farmaceut' ), (string) $farmaceut_potvrda['iban_prikaz'], (string) $farmaceut_potvrda['iban'] ),
						array( __( 'Iznos:', 'farmaceut' ), wp_strip_all_tags( wc_price( (float) $farmaceut_potvrda['ukupno'] ) ), wp_strip_all_tags( wc_price( (float) $farmaceut_potvrda['ukupno'] ) ) ),
						array( __( 'Model:', 'farmaceut' ), 'HR00', 'HR00' ),
						array( __( 'Poziv na broj:', 'farmaceut' ), (string) $farmaceut_potvrda['broj'], (string) $farmaceut_potvrda['broj'] ),
						array( __( 'Opis plaćanja:', 'farmaceut' ), sprintf( 'Narudžba #%s', $farmaceut_potvrda['broj'] ), sprintf( 'Narudžba #%s', $farmaceut_potvrda['broj'] ) ),
					);
					foreach ( $farmaceut_redovi as $farmaceut_red ) :
						?>
						<div class="potvrda__red">
							<p><span><?php echo esc_html( $farmaceut_red[0] ); ?></span> <strong><?php echo esc_html( $farmaceut_red[1] ); ?></strong></p>
							<button class="potvrda__kopiraj" type="button" data-potvrda-kopiraj="<?php echo esc_attr( $farmaceut_red[2] ); ?>">
								<?php farmaceut_ikona( 'copy-06.svg', 18, 18 ); ?>
								<span class="screen-reader-text"><?php esc_html_e( 'Kopiraj', 'farmaceut' ); ?></span>
							</button>
						</div>
					<?php endforeach; ?>
					<p class="potvrda__ili"><span><?php esc_html_e( 'ili', 'farmaceut' ); ?></span></p>
					<p class="potvrda__barkod-natpis"><?php esc_html_e( 'Skeniraj ili preuzmi barkod za mobilno bankarstvo', 'farmaceut' ); ?></p>
					<div class="potvrda__barkod" data-potvrda-barkod data-hub="<?php echo esc_attr( (string) $farmaceut_potvrda['hub'] ); ?>"></div>
					<button class="potvrda__preuzmi" type="button" data-potvrda-preuzmi data-naziv="<?php echo esc_attr( 'uplata-narudzba-' . $farmaceut_potvrda['broj'] . '.png' ); ?>">
						<?php farmaceut_ikona( 'download-01.svg', 18, 18 ); ?>
						<span><?php esc_html_e( 'Preuzmi barkod kao sliku', 'farmaceut' ); ?></span>
					</button>
				</div>
			</section>
		<?php endif; ?>

		<div class="potvrda__stupac">
			<?php if ( ! $farmaceut_potvrda['neuspjeh'] ) : ?>
				<section class="potvrda__blok" aria-labelledby="potvrda-detalji">
					<h2 class="potvrda__blok-naslov" id="potvrda-detalji"><?php esc_html_e( 'Detalji narudžbe', 'farmaceut' ); ?> <?php farmaceut_ikona( 'file-06.svg', 18, 18 ); ?></h2>
					<div class="potvrda__kartica">
						<p><span><?php esc_html_e( 'Broj narudžbe:', 'farmaceut' ); ?></span> <strong>#<?php echo esc_html( (string) $farmaceut_potvrda['broj'] ); ?></strong></p>
						<p><span><?php esc_html_e( 'Ukupan iznos:', 'farmaceut' ); ?></span> <strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_potvrda['ukupno'] ) ); ?></strong></p>
						<p><span><?php esc_html_e( 'Način plaćanja:', 'farmaceut' ); ?></span> <strong><?php echo esc_html( (string) $farmaceut_potvrda['placanje'] ); ?></strong></p>
						<p><span><?php esc_html_e( 'Način dostave:', 'farmaceut' ); ?></span> <strong><?php echo esc_html( (string) $farmaceut_potvrda['dostava'] ); ?></strong></p>
						<?php if ( ! empty( $farmaceut_potvrda['paketomat'] ) ) : ?>
							<p><span><?php esc_html_e( 'Paketomat:', 'farmaceut' ); ?></span> <strong><?php echo esc_html( (string) $farmaceut_potvrda['paketomat'] ); ?></strong></p>
						<?php endif; ?>
					</div>
				</section>
			<?php endif; ?>

			<section class="potvrda__blok" aria-labelledby="potvrda-dostava">
				<h2 class="potvrda__blok-naslov" id="potvrda-dostava">
					<?php echo esc_html( $farmaceut_potvrda['neuspjeh'] ? __( 'Razlog neuspjele narudžbe', 'farmaceut' ) : __( 'Informacije o dostavi', 'farmaceut' ) ); ?>
					<?php farmaceut_ikona( $farmaceut_potvrda['neuspjeh'] ? 'info-circle.svg' : 'truck-01.svg', 18, 18 ); ?>
				</h2>
				<div class="potvrda__kartica">
					<?php if ( $farmaceut_potvrda['neuspjeh'] ) : ?>
						<p><?php esc_html_e( 'Najčešći razlozi su odbijena transakcija od strane banke, istek vremena za potvrdu (3D Secure) ili privremena tehnička greška.', 'farmaceut' ); ?></p>
						<p><?php esc_html_e( 'Provjeri podatke kartice i pokušaj ponovo ili odaberi drugi način plaćanja.', 'farmaceut' ); ?></p>
					<?php elseif ( $farmaceut_potvrda['uplata'] || $farmaceut_potvrda['cekanje'] ) : ?>
						<p><?php esc_html_e( 'Tvoj paket kreće u pripremu čim evidentiramo uplatu. Očekivano vrijeme dostave nakon slanja je 1–2 radna dana.', 'farmaceut' ); ?></p>
						<p><?php esc_html_e( 'Čim paket napusti naše skladište, poslat ćemo ti SMS i e-mail s poveznicom za praćenje.', 'farmaceut' ); ?></p>
					<?php elseif ( $farmaceut_potvrda['zatvorena'] ) : ?>
						<p><?php esc_html_e( 'Ova narudžba se ne šalje.', 'farmaceut' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'Tvoj paket se već pakira. Očekivano vrijeme dostave je 1–2 radna dana.', 'farmaceut' ); ?></p>
						<p><?php esc_html_e( 'Čim paket napusti naše skladište, poslat ćemo ti e-mail s poveznicom za praćenje.', 'farmaceut' ); ?></p>
						<?php if ( $farmaceut_potvrda['pouzece'] ) : ?>
							<p><?php esc_html_e( 'Narudžbu plaćaš dostavnoj službi kod predaje paketa.', 'farmaceut' ); ?></p>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			</section>
		</div>
	</div>

	<div class="potvrda__dno">
	<section class="potvrda__pomoc">
		<div>
			<h2 class="potvrda__blok-naslov"><?php esc_html_e( 'Trebaš pomoć oko narudžbe?', 'farmaceut' ); ?></h2>
			<a class="gumb gumb--link" href="<?php echo esc_url( home_url( '/kontakt/' ) ); ?>"><?php esc_html_e( 'Kontaktiraj nas', 'farmaceut' ); ?> <?php farmaceut_ikona( 'arrow-narrow-right.svg', 18, 18 ); ?></a>
		</div>
		<div>
			<h2 class="potvrda__blok-naslov"><?php esc_html_e( 'Vidiš prostor za napredak web trgovine?', 'farmaceut' ); ?></h2>
			<p><?php esc_html_e( 'Ako si tijekom naručivanja primijetio/la detalj koji možemo poboljšati, slobodno nam napiši. Rado slušamo.', 'farmaceut' ); ?></p>
			<a class="gumb gumb--link" href="<?php echo esc_url( home_url( '/prijedlozi/' ) ); ?>"><?php esc_html_e( 'Napiši nam prijedlog', 'farmaceut' ); ?> <?php farmaceut_ikona( 'arrow-narrow-right.svg', 18, 18 ); ?></a>
		</div>
	</section>
	<?php if ( ! $farmaceut_potvrda['neuspjeh'] && ! $farmaceut_potvrda['cekanje'] && ! $farmaceut_potvrda['zatvorena'] && $farmaceut_potvrda['newsletter'] ) : ?>
		<section class="potvrda__newsletter" data-potvrda-newsletter>
			<h2 class="potvrda__newsletter-naslov"><?php esc_html_e( 'Želiš znati za iduće popuste?', 'farmaceut' ); ?></h2>
			<p><?php esc_html_e( 'Ostavi e-mail i saznaj prvi za nove akcije i savjete. Bez spama.', 'farmaceut' ); ?></p>
			<form class="potvrda__newsletter-forma" data-potvrda-newsletter-forma novalidate>
				<label class="screen-reader-text" for="potvrda-email"><?php esc_html_e( 'E-mail', 'farmaceut' ); ?></label>
				<input id="potvrda-email" class="polje__unos" type="email" name="email" placeholder="<?php esc_attr_e( 'Upiši e-mail...', 'farmaceut' ); ?>" value="<?php echo esc_attr( (string) $farmaceut_potvrda['email'] ); ?>">
				<button class="potvrda__newsletter-gumb" type="submit"><?php farmaceut_ikona( 'arrow-newsletter.svg', 24, 24 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Prijavi se na newsletter', 'farmaceut' ); ?></span></button>
			</form>
			<p class="potvrda__greska" data-potvrda-newsletter-greska hidden><?php esc_html_e( 'Upiši ispravnu e-mail adresu.', 'farmaceut' ); ?></p>
			<p class="potvrda__sitno"><?php esc_html_e( 'Tvoja e-mail adresa koristi se isključivo za slanje novosti i popusta. Odjava je moguća u bilo kojem trenutku.', 'farmaceut' ); ?></p>
			<div class="potvrda__newsletter-ceka" data-potvrda-newsletter-ceka hidden>
				<p><strong><?php esc_html_e( 'Još jedan korak do prijave!', 'farmaceut' ); ?></strong></p>
				<p data-potvrda-newsletter-mail></p>
			</div>
		</section>
	<?php endif; ?>
	</div>
	</div>
</div>
