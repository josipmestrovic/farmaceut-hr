<?php
/**
 * Chipovi varijacija.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_grupe = isset( $args['grupe'] ) && is_array( $args['grupe'] ) ? $args['grupe'] : array();
$farmaceut_mreza = ! empty( $args['mreza'] );
?>
<?php foreach ( $farmaceut_grupe as $farmaceut_grupa ) : ?>
	<div class="pdp-opcije__grupa" data-pdp-grupa="<?php echo esc_attr( sanitize_title( $farmaceut_grupa['naziv'] ) ); ?>">
		<p class="pdp-opcije__sazetak">
			<span class="pdp-opcije__oznaka"><?php echo esc_html( $farmaceut_grupa['oznaka'] ); ?>:</span>
			<span class="pdp-opcije__odabrano" data-pdp-odabrano></span>
		</p>
		<div class="pdp-opcije__red<?php echo $farmaceut_mreza ? ' pdp-opcije__red--mreza' : ''; ?>" role="list">
			<?php foreach ( $farmaceut_grupa['opcije'] as $farmaceut_opcija ) : ?>
				<button
					type="button"
					class="pdp-cip<?php echo ! empty( $farmaceut_grupa['okus'] ) ? ' pdp-cip--okus' : ' pdp-cip--velicina'; ?><?php echo '' !== $farmaceut_opcija['nedostupno'] ? ' pdp-cip--nedostupno' : ''; ?>"
					data-pdp-cip
					data-atribut="<?php echo esc_attr( sanitize_title( $farmaceut_grupa['naziv'] ) ); ?>"
					data-vrijednost="<?php echo esc_attr( $farmaceut_opcija['vrijednost'] ); ?>"
					data-naziv="<?php echo esc_attr( $farmaceut_opcija['naziv'] ); ?>"
					data-nedostupno="<?php echo esc_attr( $farmaceut_opcija['nedostupno'] ); ?>"
					aria-pressed="false"
					<?php disabled( '' !== $farmaceut_opcija['nedostupno'] ); ?>
				>
					<?php if ( ! empty( $farmaceut_grupa['okus'] ) && '' !== $farmaceut_opcija['slika'] ) : ?>
						<img class="pdp-cip__slika" src="<?php echo esc_url( $farmaceut_opcija['slika'] ); ?>" alt="" width="50" height="50">
					<?php endif; ?>
					<span class="pdp-cip__tekst">
						<span class="pdp-cip__naziv"><?php echo esc_html( $farmaceut_opcija['naziv'] ); ?></span>
						<?php if ( empty( $farmaceut_grupa['okus'] ) && '' !== $farmaceut_opcija['cijena'] ) : ?>
							<span class="pdp-cip__cijena"><?php echo wp_kses_post( $farmaceut_opcija['cijena'] ); ?></span>
						<?php endif; ?>
						<?php if ( empty( $farmaceut_grupa['okus'] ) && '' !== $farmaceut_opcija['jedinicna'] ) : ?>
							<span class="pdp-cip__jedinicna"><?php echo esc_html( $farmaceut_opcija['jedinicna'] ); ?></span>
						<?php endif; ?>
					</span>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
<?php endforeach; ?>
