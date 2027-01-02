<?php
/**
 * E-mailovi za potvrdu prijave i povratak na zalihu.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Slanje brendiranih poruka.
 */
class Farmaceut_Zaliha_Mail {

	/**
	 * Šalje poruku za potvrdu prijave.
	 *
	 * @param string     $email    Recipient.
	 * @param WC_Product $proizvod Product or variation.
	 * @param string     $token    Raw confirm token.
	 * @return bool
	 */
	public static function potvrda( string $email, WC_Product $proizvod, string $token ): bool {
		$url = add_query_arg(
			array(
				'farmaceut_zaliha' => 'potvrda',
				'token'            => $token,
			),
			home_url( '/' )
		);

		$tijelo = self::omot(
			__( 'Potvrdi prijavu na obavijest', 'farmaceut-wishlist' ),
			array(
				__( 'Pozdrav,', 'farmaceut-wishlist' ),
				sprintf(
					/* translators: %s: product name */
					__( 'Zatražio si obavijest kad proizvod %s ponovno bude na zalihi.', 'farmaceut-wishlist' ),
					$proizvod->get_name()
				),
				__( 'Potvrdi e-mail adresu klikom na gumb ispod. Bez potvrde obavijest se ne šalje.', 'farmaceut-wishlist' ),
			),
			__( 'Potvrdi prijavu', 'farmaceut-wishlist' ),
			$url,
			__( 'Ako prijava nije poslana s tvoje strane, slobodno zanemari ovaj e-mail. Adresa neće dobiti obavijest o zalihi.', 'farmaceut-wishlist' ),
			'',
			''
		);

		return self::posalji( $email, __( 'Potvrdi prijavu na obavijest o zalihi', 'farmaceut-wishlist' ), $tijelo );
	}

	/**
	 * Šalje poruku da je proizvod ponovno na stanju.
	 *
	 * @param string     $email    Recipient.
	 * @param WC_Product $proizvod Product or variation.
	 * @param string     $token    Raw unsubscribe token.
	 * @return bool
	 */
	public static function dostupno( string $email, WC_Product $proizvod, string $token ): bool {
		$odjava = add_query_arg(
			array(
				'farmaceut_zaliha' => 'odjava',
				'token'            => $token,
			),
			home_url( '/' )
		);

		$tijelo = self::omot(
			__( 'Proizvod je ponovno na stanju', 'farmaceut-wishlist' ),
			array(
				__( 'Pozdrav,', 'farmaceut-wishlist' ),
				sprintf(
					/* translators: %s: product name */
					__( 'Proizvod %s ponovno je dostupan.', 'farmaceut-wishlist' ),
					$proizvod->get_name()
				),
				__( 'Otvori proizvod i naruči ga dok je na zalihi.', 'farmaceut-wishlist' ),
			),
			__( 'Pogledaj proizvod', 'farmaceut-wishlist' ),
			$proizvod->get_permalink(),
			__( 'Ako više ne želiš ovu obavijest, možeš se odjaviti.', 'farmaceut-wishlist' ),
			$odjava,
			__( 'Odjavi se', 'farmaceut-wishlist' )
		);

		return self::posalji( $email, __( 'Proizvod je ponovno na stanju', 'farmaceut-wishlist' ), $tijelo );
	}

	/**
	 * HTML omot prema zajedničkom zaglavlju i podnožju e-mailova.
	 *
	 * Boje i razmaci odgovaraju tokenima teme. Klijenti e-pošte ne čitaju CSS varijable.
	 *
	 * @param string   $naslov  Heading.
	 * @param string[] $odlomci Paragraphs.
	 * @param string   $gumb    Button label.
	 * @param string   $url     Button URL.
	 * @param string   $napomena Footnote.
	 * @param string   $dodatni_url Optional secondary URL.
	 * @param string   $dodatni_tekst Optional secondary link label.
	 * @return string
	 */
	private static function omot( string $naslov, array $odlomci, string $gumb, string $url, string $napomena, string $dodatni_url = '', string $dodatni_tekst = '' ): string {
		$logo  = get_template_directory_uri() . '/assets/slike/logotip.svg';
		$html  = '<!DOCTYPE html><html lang="hr"><body style="margin:0;padding:0;background:#ffffff;color:#333333;font-family:Arial,sans-serif;">';
		$html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ffffff;"><tr><td align="center">';
		$html .= '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:600px;max-width:100%;">';
		$html .= '<tr><td style="padding:16px 24px;border-bottom:1px solid #f2f2f2;background:#f9f9f9;">';
		$html .= '<a href="' . esc_url( home_url( '/' ) ) . '"><img src="' . esc_url( $logo ) . '" width="180" height="28" alt="farmaceut.hr"></a>';
		$html .= '</td></tr><tr><td style="padding:48px 24px;">';
		$html .= '<h1 style="margin:0 0 24px;font-size:24px;line-height:1.2;color:#1a1a1a;">' . esc_html( $naslov ) . '</h1>';
		foreach ( $odlomci as $odlomak ) {
			$html .= '<p style="margin:0 0 16px;font-size:16px;line-height:1.4;color:#333333;">' . esc_html( $odlomak ) . '</p>';
		}
		$html .= '<p style="margin:24px 0;"><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:12px 24px;border-radius:999px;background:#174f49;color:#ffffff;text-decoration:none;font-size:16px;">' . esc_html( $gumb ) . '</a></p>';
		$html .= '<p style="margin:0;font-size:14px;line-height:1.4;color:#666666;">' . esc_html( $napomena );
		if ( '' !== $dodatni_url && '' !== $dodatni_tekst ) {
			$html .= ' <a href="' . esc_url( $dodatni_url ) . '" style="color:#1967d2;">' . esc_html( $dodatni_tekst ) . '</a>';
		}
		$html .= '</p>';
		$html .= '</td></tr><tr><td style="padding:24px;background:#f9f9f9;font-size:12px;line-height:1.4;color:#333333;">';
		$html .= esc_html__( 'Automatska obavijest sustava farmaceut.hr', 'farmaceut-wishlist' );
		$html .= '<br><a href="' . esc_url( home_url( '/pravila-privatnosti/' ) ) . '" style="color:#1967d2;">' . esc_html__( 'Politika privatnosti', 'farmaceut-wishlist' ) . '</a>';
		$html .= '</td></tr></table></td></tr></table></body></html>';

		return $html;
	}

	/**
	 * Šalje HTML poruku s adresama iz Figma napomene za e-mailove kupcima.
	 *
	 * @param string $email   Recipient.
	 * @param string $predmet Subject.
	 * @param string $tijelo  HTML body.
	 * @return bool
	 */
	private static function posalji( string $email, string $predmet, string $tijelo ): bool {
		$zaglavlja = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: farmaceut.hr <obavijesti@farmaceut.hr>',
			'Reply-To: podrska@farmaceut.hr',
		);

		return (bool) wp_mail( $email, $predmet, $tijelo, $zaglavlja );
	}
}
