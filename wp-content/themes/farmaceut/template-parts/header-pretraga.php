<?php
/**
 * Ulaz pretrage u zaglavlju. Fokus otvara overlay prema Figmi.
 *
 * @package Farmaceut
 *
 * @var array $args Argumenti predloška.
 */

$farmaceut_natpis = isset( $args['natpis'] ) ? $args['natpis'] : __( 'Pretraži...', 'farmaceut' );
$farmaceut_id     = 'zaglavlje-pretraga-' . sanitize_title( $farmaceut_natpis );
?>
<form class="zaglavlje-pretraga" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-pretraga-obrazac>
	<label class="screen-reader-text" for="<?php echo esc_attr( $farmaceut_id ); ?>"><?php esc_html_e( 'Pretraga', 'farmaceut' ); ?></label>
	<input
		id="<?php echo esc_attr( $farmaceut_id ); ?>"
		class="zaglavlje-pretraga__polje"
		type="search"
		name="s"
		placeholder="<?php echo esc_attr( $farmaceut_natpis ); ?>"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		autocomplete="off"
		data-pretraga-polje
	>
	<?php if ( function_exists( 'WC' ) ) : ?>
		<input type="hidden" name="post_type" value="product">
	<?php endif; ?>
	<button class="zaglavlje-pretraga__gumb" type="submit">
		<?php farmaceut_ikona( 'search-sm.svg', 24, 24 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'Pretraži', 'farmaceut' ); ?></span>
	</button>
</form>
