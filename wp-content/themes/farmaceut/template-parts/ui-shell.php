<?php
/**
 * Ljuska modala i toasta.
 *
 * @package Farmaceut
 */
?>
<div id="farmaceut-toast-spremnik" class="toast-spremnik" aria-live="polite" aria-relevant="additions" data-ikona-provjera="<?php echo esc_url( get_template_directory_uri() . '/assets/ikone/check-circle-broken.svg' ); ?>" data-ikona-zatvori="<?php echo esc_url( get_template_directory_uri() . '/assets/ikone/x-close.svg' ); ?>"></div>

<div id="farmaceut-modal" class="modal" hidden>
	<div class="modal__pozadina" data-farmaceut-modal-zatvori></div>
	<div class="modal__dijalog" role="dialog" aria-modal="true" aria-labelledby="farmaceut-modal-naslov">
		<div class="modal__zaglavlje">
			<h2 id="farmaceut-modal-naslov" class="modal__naslov"><?php esc_html_e( 'Obavijest', 'farmaceut' ); ?></h2>
			<button type="button" class="modal__zatvori" data-farmaceut-modal-zatvori aria-label="<?php esc_attr_e( 'Zatvori', 'farmaceut' ); ?>">
				<span class="modal__zatvori-krug">
					<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/ikone/x-close.svg' ); ?>" alt="" width="18" height="18">
				</span>
			</button>
		</div>
		<div class="modal__sadrzaj">
			<p><?php esc_html_e( 'Ovo je ljuska modala. Sadržaj dolazi iz pojedinog ekrana.', 'farmaceut' ); ?></p>
			<button type="button" class="gumb" data-farmaceut-modal-zatvori><?php esc_html_e( 'U redu', 'farmaceut' ); ?></button>
		</div>
	</div>
</div>
