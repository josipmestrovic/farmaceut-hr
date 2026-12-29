<?php
/**
 * Stranica liste želja.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main">
	<?php echo Farmaceut_Wishlist_Prikaz::html_sadrzaja(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup je escapan u predlošku. ?>
</main>
<?php
get_footer();
