<?php
/**
 * PHPStan bootstrap: konstante plugina i Action Scheduler stubovi.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once dirname( __DIR__ ) . '/wp-content/plugins/farmaceut-cjenik/farmaceut-cjenik.php';
require_once __DIR__ . '/phpstan-action-scheduler-stubs.php';
