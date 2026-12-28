<?php
/**
 * Osnovni ulaz pretrage u zaglavlju.
 *
 * @package Farmaceut
 *
 * @var array $args Argumenti predloška.
 */

$farmaceut_natpis = isset( $args['natpis'] ) ? $args['natpis'] : __( 'Pretraži...', 'farmaceut' );
?>
<form class="zaglavlje-pretraga" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="zaglavlje-pretraga-<?php echo esc_attr( sanitize_title( $farmaceut_natpis ) ); ?>"><?php esc_html_e( 'Pretraga', 'farmaceut' ); ?></label>
	<input
		id="zaglavlje-pretraga-<?php echo esc_attr( sanitize_title( $farmaceut_natpis ) ); ?>"
		class="zaglavlje-pretraga__polje"
		type="search"
		name="s"
		placeholder="<?php echo esc_attr( $farmaceut_natpis ); ?>"
		value="<?php echo esc_attr( get_search_query() ); ?>"
	>
	<?php if ( function_exists( 'WC' ) ) : ?>
		<input type="hidden" name="post_type" value="product">
	<?php endif; ?>
	<button class="zaglavlje-pretraga__gumb" type="submit">
		<?php farmaceut_ikona( 'search-sm.svg', 24, 24 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'Pretraži', 'farmaceut' ); ?></span>
	</button>
</form>
