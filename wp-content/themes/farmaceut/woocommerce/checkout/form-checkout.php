<?php
/**
 * Obrazac blagajne.
 *
 * @package Farmaceut
 *
 * @var WC_Checkout $checkout Checkout object.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_before_checkout_form', $checkout );

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'Za narudžbu se moraš prijaviti.', 'farmaceut' ) ) );
	return;
}

$farmaceut_gost    = ! is_user_logged_in();
$farmaceut_racun   = $farmaceut_gost && $checkout->is_registration_enabled();
$farmaceut_sazetak = farmaceut_blagajna_sazetak();
$farmaceut_kupon   = farmaceut_kosarica_primijenjeni_kupon();
$farmaceut_raspon  = farmaceut_kosarica_raspon_dostave();
$farmaceut_rok     = farmaceut_kosarica_rok_dostave();
if ( WC()->cart ) {
	WC()->cart->calculate_shipping();
}
$farmaceut_paketi          = WC()->shipping() ? WC()->shipping()->get_packages() : array();
$farmaceut_odabrano        = farmaceut_blagajna_odabrana_dostava();
$farmaceut_paketomat       = farmaceut_blagajna_odabran_paketomat();
$farmaceut_paketomat_naziv = farmaceut_blagajna_paketomat();
$farmaceut_paketomat_id    = farmaceut_blagajna_paketomat_id();
$farmaceut_zupanije        = farmaceut_blagajna_zupanije();
$farmaceut_slike           = array();
foreach ( WC()->cart->get_cart() as $farmaceut_stavka ) {
	$farmaceut_proizvod = isset( $farmaceut_stavka['data'] ) && $farmaceut_stavka['data'] instanceof WC_Product ? $farmaceut_stavka['data'] : null;
	if ( $farmaceut_proizvod ) {
		$farmaceut_slike[] = $farmaceut_proizvod->get_image( 'woocommerce_gallery_thumbnail' );
	}
	if ( count( $farmaceut_slike ) >= 3 ) {
		break;
	}
}
?>
<div class="blagajna" data-blagajna>
	<h1 class="blagajna__naslov screen-reader-text"><?php esc_html_e( 'Blagajna', 'farmaceut' ); ?></h1>

	<form name="checkout" id="checkout" method="post" class="checkout woocommerce-checkout blagajna__forma" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" data-blagajna-forma>
		<div class="blagajna__stupac">
			<section class="blagajna-sazetak-mob" data-blagajna-sazetak-mob>
				<div class="blagajna-proizvodi-red">
					<div class="blagajna-proizvodi-red__slike">
						<?php foreach ( $farmaceut_slike as $farmaceut_slika ) : ?>
							<span class="blagajna-proizvodi-red__slika"><?php echo wp_kses_post( $farmaceut_slika ); ?></span>
						<?php endforeach; ?>
					</div>
					<button class="blagajna-ikona" type="button" data-blagajna-proizvodi aria-haspopup="dialog" aria-controls="blagajna-proizvodi" aria-expanded="false">
						<span class="blagajna-ikona__krug"><?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Proizvodi za kupnju', 'farmaceut' ); ?></span>
					</button>
				</div>
				<div class="blagajna-cijena-red">
					<p class="blagajna-cijena-red__iznos">
						<span><?php esc_html_e( 'Ukupna cijena:', 'farmaceut' ); ?></span>
						<strong data-blagajna-ukupno><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['ukupno'] ) ); ?></strong>
					</p>
					<button class="blagajna-detalji" type="button" data-blagajna-detalji aria-haspopup="dialog" aria-controls="blagajna-detalji" aria-expanded="false">
						<span><?php esc_html_e( 'Detalji', 'farmaceut' ); ?></span>
						<span class="blagajna-ikona__krug"><?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?></span>
					</button>
				</div>
			</section>

			<section class="blagajna-sekcija blagajna-sekcija--kontakt" aria-labelledby="blagajna-kontakt">
				<div class="blagajna-sekcija__zaglavlje">
					<h2 class="blagajna-sekcija__naslov" id="blagajna-kontakt"><?php esc_html_e( 'Kontakt informacije', 'farmaceut' ); ?></h2>
					<?php if ( $farmaceut_gost ) : ?>
						<span class="blagajna-sekcija__crta" aria-hidden="true"></span>
						<button class="gumb gumb--link" type="button" data-blagajna-prijava aria-haspopup="dialog" aria-controls="blagajna-prijava" aria-expanded="false"><?php esc_html_e( 'Već imaš račun? Prijavi se', 'farmaceut' ); ?></button>
					<?php endif; ?>
				</div>
				<?php
				farmaceut_blagajna_polje(
					'billing_email',
					array(
						'type'         => 'email',
						'label'        => __( 'E-mail', 'farmaceut' ),
						'pomoc'        => __( 'Samo za potrebe dostave', 'farmaceut' ),
						'required'     => true,
						'autocomplete' => 'email',
					),
					farmaceut_blagajna_vrijednost( 'billing_email' )
				);
				farmaceut_blagajna_polje(
					'billing_phone',
					array(
						'type'         => 'tel',
						'label'        => __( 'Broj telefona', 'farmaceut' ),
						'pomoc'        => __( 'Samo za potrebe dostave', 'farmaceut' ),
						'placeholder'  => '+385 98 123 4567',
						'required'     => true,
						'autocomplete' => 'tel',
					),
					farmaceut_blagajna_vrijednost( 'billing_phone' )
				);
				?>
				<?php if ( $farmaceut_racun ) : ?>
					<label class="blagajna-kvacica">
						<input type="checkbox" name="createaccount" value="1" <?php checked( $checkout->get_value( 'createaccount' ), 1 ); ?>>
						<span><?php esc_html_e( 'Automatski mi napravi korisnički račun', 'farmaceut' ); ?></span>
					</label>
				<?php endif; ?>
			</section>

			<section class="blagajna-sekcija" id="adresa-za-dostavu" aria-labelledby="blagajna-dostava-naslov">
				<div class="blagajna-sekcija__zaglavlje">
					<h2 class="blagajna-sekcija__naslov" id="blagajna-dostava-naslov"><?php esc_html_e( 'Adresa za dostavu', 'farmaceut' ); ?></h2>
					<span class="blagajna-sekcija__crta" aria-hidden="true"></span>
					<p class="blagajna-sekcija__pomoc"><?php esc_html_e( 'Samo unutar Hrvatske', 'farmaceut' ); ?></p>
				</div>
				<input type="hidden" name="shipping_country" value="HR">
				<input type="hidden" name="billing_country" value="HR">
				<input type="hidden" name="ship_to_different_address" value="1">
				<div class="blagajna-red">
					<?php
					farmaceut_blagajna_polje(
						'shipping_first_name',
						array(
							'label'        => __( 'Ime', 'farmaceut' ),
							'required'     => true,
							'autocomplete' => 'shipping given-name',
						),
						farmaceut_blagajna_vrijednost( 'shipping_first_name' )
					);
					farmaceut_blagajna_polje(
						'shipping_last_name',
						array(
							'label'        => __( 'Prezime', 'farmaceut' ),
							'required'     => true,
							'autocomplete' => 'shipping family-name',
						),
						farmaceut_blagajna_vrijednost( 'shipping_last_name' )
					);
					?>
				</div>
				<?php
				farmaceut_blagajna_polje(
					'shipping_address_1',
					array(
						'label'        => __( 'Ulica i kućni broj', 'farmaceut' ),
						'required'     => true,
						'autocomplete' => 'shipping address-line1',
					),
					farmaceut_blagajna_vrijednost( 'shipping_address_1' )
				);
				farmaceut_blagajna_polje(
					'shipping_address_2',
					array(
						'label'        => __( 'Stan, kat, ulaz', 'farmaceut' ),
						'pomoc'        => __( 'Neobavezno', 'farmaceut' ),
						'autocomplete' => 'shipping address-line2',
					),
					farmaceut_blagajna_vrijednost( 'shipping_address_2' )
				);
				?>
				<div class="blagajna-red blagajna-red--posta">
					<?php
					farmaceut_blagajna_polje(
						'shipping_postcode',
						array(
							'label'        => __( 'Poštanski broj', 'farmaceut' ),
							'required'     => true,
							'autocomplete' => 'shipping postal-code',
						),
						farmaceut_blagajna_vrijednost( 'shipping_postcode' )
					);
					farmaceut_blagajna_polje(
						'shipping_city',
						array(
							'label'        => __( 'Grad', 'farmaceut' ),
							'required'     => true,
							'autocomplete' => 'shipping address-level2',
						),
						farmaceut_blagajna_vrijednost( 'shipping_city' )
					);
					?>
				</div>
				<?php
				farmaceut_blagajna_polje(
					'shipping_state',
					array(
						'type'         => 'select',
						'label'        => __( 'Županija', 'farmaceut' ),
						'required'     => true,
						'options'      => $farmaceut_zupanije,
						'autocomplete' => 'shipping address-level1',
					),
					farmaceut_blagajna_vrijednost( 'shipping_state' )
				);
				?>
			</section>

			<section class="blagajna-sekcija" aria-labelledby="blagajna-naplata-naslov">
				<h2 class="blagajna-sekcija__naslov" id="blagajna-naplata-naslov"><?php esc_html_e( 'Adresa za naplatu', 'farmaceut' ); ?></h2>
				<p class="blagajna-naplata-pomoc">
					<?php esc_html_e( 'Označi ako ti adresa za naplatu nije ista kao i', 'farmaceut' ); ?>
					<a href="#adresa-za-dostavu"><?php esc_html_e( 'adresa za dostavu', 'farmaceut' ); ?></a>.
				</p>
				<label class="blagajna-kvacica">
					<input type="checkbox" name="farmaceut_izmijeni_naplatu" value="1" data-blagajna-izmijeni-naplatu <?php checked( function_exists( 'farmaceut_potvrda_druga_naplata' ) && farmaceut_potvrda_druga_naplata() ); ?>>
					<span><?php esc_html_e( 'Izmijeni adresu za naplatu', 'farmaceut' ); ?></span>
				</label>
				<input type="hidden" name="farmaceut_ista_naplata" value="<?php echo ( function_exists( 'farmaceut_potvrda_druga_naplata' ) && farmaceut_potvrda_druga_naplata() ) ? '' : '1'; ?>" data-blagajna-ista>
				<div class="blagajna-naplata-polja" data-blagajna-naplata <?php echo ( function_exists( 'farmaceut_potvrda_druga_naplata' ) && farmaceut_potvrda_druga_naplata() ) ? '' : 'hidden'; ?>>
					<div class="blagajna-red">
						<?php
						farmaceut_blagajna_polje(
							'billing_first_name',
							array(
								'label'        => __( 'Ime', 'farmaceut' ),
								'autocomplete' => 'billing given-name',
							),
							farmaceut_blagajna_vrijednost( 'billing_first_name' )
						);
						farmaceut_blagajna_polje(
							'billing_last_name',
							array(
								'label'        => __( 'Prezime', 'farmaceut' ),
								'autocomplete' => 'billing family-name',
							),
							farmaceut_blagajna_vrijednost( 'billing_last_name' )
						);
						?>
					</div>
					<?php
					farmaceut_blagajna_polje(
						'billing_address_1',
						array(
							'label'        => __( 'Ulica i kućni broj', 'farmaceut' ),
							'autocomplete' => 'billing address-line1',
						),
						farmaceut_blagajna_vrijednost( 'billing_address_1' )
					);
					farmaceut_blagajna_polje(
						'billing_address_2',
						array(
							'label'        => __( 'Stan, kat, ulaz', 'farmaceut' ),
							'pomoc'        => __( 'Neobavezno', 'farmaceut' ),
							'autocomplete' => 'billing address-line2',
						),
						farmaceut_blagajna_vrijednost( 'billing_address_2' )
					);
					?>
					<div class="blagajna-red blagajna-red--posta">
						<?php
						farmaceut_blagajna_polje(
							'billing_postcode',
							array(
								'label'        => __( 'Poštanski broj', 'farmaceut' ),
								'autocomplete' => 'billing postal-code',
							),
							farmaceut_blagajna_vrijednost( 'billing_postcode' )
						);
						farmaceut_blagajna_polje(
							'billing_city',
							array(
								'label'        => __( 'Grad', 'farmaceut' ),
								'autocomplete' => 'billing address-level2',
							),
							farmaceut_blagajna_vrijednost( 'billing_city' )
						);
						?>
					</div>
					<?php
					farmaceut_blagajna_polje(
						'billing_state',
						array(
							'type'    => 'select',
							'label'   => __( 'Županija', 'farmaceut' ),
							'options' => $farmaceut_zupanije,
						),
						farmaceut_blagajna_vrijednost( 'billing_state' )
					);
					?>
				</div>
			</section>

			<section class="blagajna-sekcija" aria-labelledby="blagajna-nacin-dostave">
				<h2 class="blagajna-sekcija__naslov" id="blagajna-nacin-dostave"><?php esc_html_e( 'Način dostave', 'farmaceut' ); ?></h2>
				<div class="blagajna-dostava" data-blagajna-dostava>
					<?php
					$farmaceut_ima_metodu = false;
					foreach ( $farmaceut_paketi as $farmaceut_indeks => $farmaceut_paket ) {
						$farmaceut_metode = isset( $farmaceut_paket['rates'] ) && is_array( $farmaceut_paket['rates'] ) ? $farmaceut_paket['rates'] : array();
						foreach ( $farmaceut_metode as $farmaceut_metoda ) {
							if ( ! $farmaceut_metoda instanceof WC_Shipping_Rate ) {
								continue;
							}
							$farmaceut_ima_metodu = true;
							$farmaceut_id         = $farmaceut_metoda->get_id();
							$farmaceut_naziv      = $farmaceut_metoda->get_label();
							$farmaceut_je_paket   = farmaceut_blagajna_je_paketomat( $farmaceut_id, $farmaceut_naziv );
							$farmaceut_cijena     = (float) $farmaceut_metoda->get_cost();
							if ( WC()->cart && WC()->cart->display_prices_including_tax() ) {
								$farmaceut_cijena += (float) $farmaceut_metoda->get_shipping_tax();
							}
							$farmaceut_oznaceno = $farmaceut_odabrano === $farmaceut_id;
							if ( '' === $farmaceut_odabrano && ! isset( $farmaceut_prva ) ) {
								$farmaceut_oznaceno = true;
								$farmaceut_prva     = true;
							}
							?>
							<label class="blagajna-opcija<?php echo $farmaceut_oznaceno ? ' blagajna-opcija--odabrana' : ''; ?>">
								<input class="shipping_method" type="radio" name="shipping_method[<?php echo esc_attr( (string) $farmaceut_indeks ); ?>]" data-index="<?php echo esc_attr( (string) $farmaceut_indeks ); ?>" id="shipping_method_<?php echo esc_attr( (string) $farmaceut_indeks ); ?>_<?php echo esc_attr( sanitize_title( $farmaceut_id ) ); ?>" value="<?php echo esc_attr( $farmaceut_id ); ?>" <?php checked( $farmaceut_oznaceno ); ?> data-paketomat="<?php echo $farmaceut_je_paket ? '1' : '0'; ?>">
								<span class="blagajna-opcija__tijelo">
									<span class="blagajna-opcija__naziv"><?php echo esc_html( $farmaceut_naziv ); ?></span>
									<span class="blagajna-opcija__rok" data-blagajna-rok-paketomat="<?php echo $farmaceut_je_paket ? '1' : '0'; ?>"><?php echo esc_html( $farmaceut_je_paket ? ( '' !== $farmaceut_paketomat_naziv ? __( '1 – 5 radnih dana', 'farmaceut' ) : __( '2 – 5 radnih dana', 'farmaceut' ) ) : __( '1 – 3 radna dana', 'farmaceut' ) ); ?></span>
								</span>
								<span class="blagajna-opcija__cijena">
									<?php if ( $farmaceut_cijena <= 0 ) : ?>
										<?php esc_html_e( 'Besplatno', 'farmaceut' ); ?>
									<?php else : ?>
										<?php echo wp_kses_post( wc_price( $farmaceut_cijena ) ); ?>
									<?php endif; ?>
								</span>
								<?php if ( $farmaceut_je_paket ) : ?>
									<span class="blagajna-paketomat-odabir" data-blagajna-paketomat-odabir <?php echo ( $farmaceut_oznaceno && '' !== $farmaceut_paketomat_naziv ) ? '' : 'hidden'; ?>>
										<span class="blagajna-paketomat-odabir__natpis"><?php esc_html_e( 'Odabrani paketomat:', 'farmaceut' ); ?></span>
										<strong data-blagajna-paketomat-prikaz><?php echo esc_html( $farmaceut_paketomat_naziv ); ?></strong>
									</span>
									<button class="gumb gumb--outline blagajna-paketomat" type="button" data-blagajna-paketomat <?php echo $farmaceut_oznaceno ? '' : 'hidden'; ?>>
										<span data-blagajna-paketomat-gumb><?php echo esc_html( '' !== $farmaceut_paketomat_naziv ? __( 'Promijeni paketomat', 'farmaceut' ) : __( 'Odaberi paketomat', 'farmaceut' ) ); ?></span>
										<?php farmaceut_ikona( 'marker-pin-01.svg', 18, 18 ); ?>
									</button>
								<?php endif; ?>
							</label>
							<?php
						}
					}
					if ( ! $farmaceut_ima_metodu ) {
						echo '<p class="blagajna-sekcija__pomoc">' . esc_html__( 'Način dostave bit će dostupan nakon unosa adrese.', 'farmaceut' ) . '</p>';
					}
					?>
				</div>
				<input type="hidden" name="farmaceut_paketomat" value="<?php echo esc_attr( $farmaceut_paketomat_naziv ); ?>" data-blagajna-paketomat-vrijednost>
				<input type="hidden" name="farmaceut_paketomat_id" value="<?php echo esc_attr( $farmaceut_paketomat_id ); ?>" data-blagajna-paketomat-id>

				<div class="blagajna-info">
					<p class="blagajna-info__naslov"><?php esc_html_e( 'Informacije o dostavi', 'farmaceut' ); ?></p>
					<p class="blagajna-info__blok" data-blagajna-pouzece-info <?php echo $farmaceut_paketomat ? '' : 'hidden'; ?>>
						<?php farmaceut_ikona( 'info-circle.svg', 24, 24 ); ?>
						<span><?php esc_html_e( 'Kod dostave u paketomat narudžbu nije moguće platiti pouzećem.', 'farmaceut' ); ?></span>
					</p>
					<?php if ( '' !== $farmaceut_raspon ) : ?>
						<p class="blagajna-info__blok blagajna-info__blok--zeleno">
							<?php farmaceut_ikona( 'kosarica-dostava.svg', 24, 24 ); ?>
							<span>
								<?php esc_html_e( 'Očekivana dostava:', 'farmaceut' ); ?>
								<strong><?php echo esc_html( $farmaceut_raspon ); ?></strong>
							</span>
						</p>
					<?php endif; ?>
					<?php if ( $farmaceut_ima_metodu ) : ?>
						<p class="blagajna-info__blok blagajna-info__blok--zeleno" data-blagajna-besplatno <?php echo (float) $farmaceut_sazetak['dostava'] <= 0 ? '' : 'hidden'; ?>>
							<?php farmaceut_ikona( 'korist-dostava.svg', 24, 24 ); ?>
							<span><strong><?php esc_html_e( 'Besplatna dostava', 'farmaceut' ); ?></strong> <?php esc_html_e( 'ostvarena', 'farmaceut' ); ?></span>
						</p>
					<?php endif; ?>
					<?php if ( is_array( $farmaceut_rok ) ) : ?>
						<p
							class="blagajna-info__blok blagajna-info__blok--rok"
							data-rok
							data-rok-kraj="<?php echo esc_attr( (string) (int) $farmaceut_rok['kraj'] ); ?>"
							data-rok-sada="<?php echo esc_attr( (string) (int) $farmaceut_rok['sada'] ); ?>"
						>
							<?php farmaceut_ikona( 'kosarica-rok.svg', 24, 24 ); ?>
							<span>
								<?php esc_html_e( 'Naruči unutar', 'farmaceut' ); ?>
								<strong data-rok-tekst aria-live="off"><?php echo esc_html( (string) $farmaceut_rok['tekst'] ); ?></strong>
								<?php esc_html_e( 'i šaljemo već danas!', 'farmaceut' ); ?>
								<span class="screen-reader-text" data-rok-najava aria-live="polite"></span>
							</span>
						</p>
					<?php endif; ?>
				</div>
			</section>

			<section class="blagajna-sekcija" aria-labelledby="blagajna-ostalo">
				<div class="blagajna-sekcija__zaglavlje">
					<h2 class="blagajna-sekcija__naslov" id="blagajna-ostalo"><?php esc_html_e( 'Ostalo', 'farmaceut' ); ?></h2>
					<span class="blagajna-sekcija__crta" aria-hidden="true"></span>
					<p class="blagajna-sekcija__pomoc"><?php esc_html_e( 'Neobavezno', 'farmaceut' ); ?></p>
				</div>
				<label class="blagajna-kvacica">
					<input type="checkbox" data-blagajna-kupon-kvacica <?php checked( '' !== $farmaceut_kupon ); ?>>
					<span><?php esc_html_e( 'Imaš kod za popust?', 'farmaceut' ); ?></span>
				</label>
				<div class="blagajna-kupon" data-blagajna-kupon <?php echo '' !== $farmaceut_kupon ? '' : 'hidden'; ?>>
					<?php if ( '' !== $farmaceut_kupon ) : ?>
						<p class="blagajna-kupon__uspjeh">
							<span>
								<?php esc_html_e( 'Kod', 'farmaceut' ); ?>
								<strong><?php echo esc_html( strtoupper( $farmaceut_kupon ) ); ?></strong>
								<?php esc_html_e( 'je primijenjen.', 'farmaceut' ); ?>
							</span>
							<button class="kosarica-ikona" type="button" data-blagajna-kupon-ukloni>
								<span class="kosarica-ikona__krug"><?php farmaceut_ikona( 'trash-01.svg', 18, 18 ); ?></span>
								<span class="screen-reader-text"><?php esc_html_e( 'Ukloni kod', 'farmaceut' ); ?></span>
							</button>
						</p>
					<?php else : ?>
						<label class="screen-reader-text" for="blagajna-kupon-polje"><?php esc_html_e( 'Kod za popust', 'farmaceut' ); ?></label>
						<input id="blagajna-kupon-polje" class="polje__unos" type="text" data-blagajna-kupon-polje autocomplete="off" placeholder="<?php esc_attr_e( 'npr. ZIMA20', 'farmaceut' ); ?>">
						<button class="gumb" type="button" data-blagajna-kupon-primijeni><?php esc_html_e( 'Primijeni', 'farmaceut' ); ?></button>
					<?php endif; ?>
					<p class="blagajna-kupon__greska" data-blagajna-kupon-greska hidden></p>
				</div>
				<label class="blagajna-kvacica">
					<input type="checkbox" name="farmaceut_newsletter" value="1">
					<span><?php esc_html_e( 'Šalji mi novosti i popuste putem e-maila', 'farmaceut' ); ?></span>
				</label>
				<label class="blagajna-kvacica">
					<input type="checkbox" data-blagajna-napomena-kvacica <?php checked( '' !== farmaceut_blagajna_vrijednost( 'order_comments' ) ); ?>>
					<span><?php esc_html_e( 'Želiš ostaviti napomenu?', 'farmaceut' ); ?></span>
				</label>
				<div data-blagajna-napomena <?php echo '' !== farmaceut_blagajna_vrijednost( 'order_comments' ) ? '' : 'hidden'; ?>>
					<?php
					farmaceut_blagajna_polje(
						'order_comments',
						array(
							'type'  => 'textarea',
							'label' => __( 'Napomena', 'farmaceut' ),
						),
						farmaceut_blagajna_vrijednost( 'order_comments' )
					);
					?>
				</div>
			</section>

			<section class="blagajna-sekcija" aria-labelledby="blagajna-placanje-naslov">
				<h2 class="blagajna-sekcija__naslov" id="blagajna-placanje-naslov"><?php esc_html_e( 'Način plaćanja', 'farmaceut' ); ?></h2>
				<?php woocommerce_checkout_payment(); ?>
			</section>
		</div>

		<aside class="blagajna__sazetak" id="order_review">
			<?php woocommerce_order_review(); ?>
		</aside>

		<section class="blagajna-potvrda-mob">
			<h2 class="blagajna-sekcija__naslov"><?php esc_html_e( 'Potvrda narudžbe', 'farmaceut' ); ?></h2>
			<div class="blagajna-proizvodi-red">
				<div class="blagajna-proizvodi-red__slike">
					<?php foreach ( $farmaceut_slike as $farmaceut_slika ) : ?>
						<span class="blagajna-proizvodi-red__slika"><?php echo wp_kses_post( $farmaceut_slika ); ?></span>
					<?php endforeach; ?>
				</div>
				<button class="blagajna-ikona" type="button" data-blagajna-proizvodi aria-haspopup="dialog" aria-controls="blagajna-proizvodi">
					<span class="blagajna-ikona__krug"><?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Proizvodi za kupnju', 'farmaceut' ); ?></span>
				</button>
			</div>
			<div class="blagajna-cijena-red">
				<p class="blagajna-cijena-red__iznos">
					<span><?php esc_html_e( 'Ukupna cijena:', 'farmaceut' ); ?></span>
					<strong data-blagajna-ukupno><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['ukupno'] ) ); ?></strong>
				</p>
				<button class="blagajna-detalji" type="button" data-blagajna-detalji aria-haspopup="dialog" aria-controls="blagajna-detalji">
					<span><?php esc_html_e( 'Detalji', 'farmaceut' ); ?></span>
					<span class="blagajna-ikona__krug"><?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?></span>
				</button>
			</div>
			<button class="gumb blagajna-potvrda-mob__gumb" type="submit" name="woocommerce_checkout_place_order" value="<?php esc_attr_e( 'Plati i naruči', 'farmaceut' ); ?>"><?php esc_html_e( 'Plati i naruči', 'farmaceut' ); ?></button>
			<p class="blagajna-uvjeti">
				<?php esc_html_e( 'Klikom na „Plati i naruči” prihvaćaš', 'farmaceut' ); ?>
				<a href="<?php echo esc_url( farmaceut_blagajna_url_uvjeta() ); ?>"><?php esc_html_e( 'Uvjete poslovanja', 'farmaceut' ); ?></a>
				<?php esc_html_e( 'i', 'farmaceut' ); ?>
				<a href="<?php echo esc_url( home_url( '/pravila-privatnosti/' ) ); ?>"><?php esc_html_e( 'Politiku privatnosti', 'farmaceut' ); ?></a>
				<?php esc_html_e( 'web trgovine farmaceut.hr.', 'farmaceut' ); ?>
			</p>
		</section>

		<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
	</form>
	<noscript>
		<form class="blagajna-kupon-bez-js" method="post" action="<?php echo esc_url( wc_get_checkout_url() ); ?>">
			<?php wp_nonce_field( 'farmaceut-kupon', 'farmaceut_kupon_nonce' ); ?>
			<label for="blagajna-kupon-bez-js"><?php esc_html_e( 'Kod za popust', 'farmaceut' ); ?></label>
			<input id="blagajna-kupon-bez-js" class="polje__unos" type="text" name="farmaceut_kupon" autocomplete="off" placeholder="<?php esc_attr_e( 'npr. ZIMA20', 'farmaceut' ); ?>">
			<?php if ( '' !== $farmaceut_kupon ) : ?>
				<button class="gumb gumb--outline" type="submit" name="farmaceut_kupon_akcija" value="ukloni"><?php esc_html_e( 'Ukloni kod', 'farmaceut' ); ?></button>
			<?php else : ?>
				<button class="gumb" type="submit" name="farmaceut_kupon_akcija" value="primijeni"><?php esc_html_e( 'Primijeni', 'farmaceut' ); ?></button>
			<?php endif; ?>
		</form>
	</noscript>
</div>
<?php
do_action( 'woocommerce_after_checkout_form', $checkout );
