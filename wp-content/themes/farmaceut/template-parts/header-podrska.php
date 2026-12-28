<?php
/**
 * Padajući izbornik podrške na desktopu.
 *
 * @package Farmaceut
 */
?>
<div class="zaglavlje-padajuci" data-padajuci>
	<button class="zaglavlje-padajuci__gumb" type="button" aria-expanded="false" aria-controls="zaglavlje-podrska-izbornik" data-padajuci-gumb>
		<?php farmaceut_ikona( 'help-circle.svg', 24, 24 ); ?>
		<?php farmaceut_ikona( 'chevron-down-header.svg', 18, 18 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'Podrška', 'farmaceut' ); ?></span>
	</button>
	<div class="zaglavlje-padajuci__ploca" id="zaglavlje-podrska-izbornik" hidden data-padajuci-ploca>
		<a class="zaglavlje-padajuci__stavka" href="<?php echo esc_url( home_url( '/kontakt/' ) ); ?>">
			<span class="zaglavlje-padajuci__ikona"><?php farmaceut_ikona( 'phone.svg', 24, 24 ); ?></span>
			<?php esc_html_e( 'Kontakt', 'farmaceut' ); ?>
		</a>
		<a class="zaglavlje-padajuci__stavka" href="<?php echo esc_url( home_url( '/podrska/' ) ); ?>">
			<span class="zaglavlje-padajuci__ikona"><?php farmaceut_ikona( 'message-question-circle.svg', 24, 24 ); ?></span>
			<?php esc_html_e( 'Centar za podršku', 'farmaceut' ); ?>
		</a>
		<span class="zaglavlje-padajuci__stavka zaglavlje-padajuci__stavka--mirna">
			<span class="zaglavlje-padajuci__ikona"><?php farmaceut_ikona( 'message-chat-square.svg', 24, 24 ); ?></span>
			<?php esc_html_e( 'Forum zdravlja', 'farmaceut' ); ?>
		</span>
		<span class="zaglavlje-padajuci__stavka zaglavlje-padajuci__stavka--mirna">
			<span class="zaglavlje-padajuci__ikona"><?php farmaceut_ikona( 'layout-alt-02.svg', 24, 24 ); ?></span>
			<?php esc_html_e( 'Portal zdravlja', 'farmaceut' ); ?>
		</span>
	</div>
</div>
