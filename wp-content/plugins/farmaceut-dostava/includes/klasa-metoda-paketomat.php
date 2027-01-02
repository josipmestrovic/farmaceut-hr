<?php
/**
 * WooCommerce metoda dostave za GLS paketomat.
 *
 * @package Farmaceut_Dostava
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ravna stopa za dostavu u paketomat ili ParcelShop.
 */
class Farmaceut_Dostava_Metoda_Paketomat extends WC_Shipping_Method {

	/**
	 * Postavlja identifikator i postavke.
	 *
	 * @param int $instance_id Instance id.
	 */
	public function __construct( $instance_id = 0 ) {
		$this->id                 = 'farmaceut_paketomat';
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = __( 'GLS paketomat', 'farmaceut-dostava' );
		$this->method_description = __( 'Dostava u GLS paketomat ili ParcelShop. Cijena se uređuje u zoni dostave.', 'farmaceut-dostava' );
		$this->supports           = array(
			'shipping-zones',
			'instance-settings',
			'instance-settings-modal',
		);
		$this->init();
	}

	/**
	 * Učitava postavke instance.
	 */
	public function init(): void {
		$this->init_form_fields();
		$this->init_settings();
		$this->title      = $this->get_option( 'title', __( 'GLS paketomat', 'farmaceut-dostava' ) );
		$this->tax_status = $this->get_option( 'tax_status', 'taxable' );
		$this->enabled    = $this->get_option( 'enabled', 'yes' );
		add_action(
			'woocommerce_update_options_shipping_' . $this->id,
			function () {
				$this->process_admin_options();
			}
		);
	}

	/**
	 * Polja postavki. Zadana cijena prati primjer iz Figme i može se promijeniti.
	 */
	public function init_form_fields(): void {
		$this->instance_form_fields = array(
			'title'      => array(
				'title'   => __( 'Naziv', 'farmaceut-dostava' ),
				'type'    => 'text',
				'default' => __( 'GLS paketomat', 'farmaceut-dostava' ),
			),
			'tax_status' => array(
				'title'   => __( 'Porezni status', 'farmaceut-dostava' ),
				'type'    => 'select',
				'default' => 'taxable',
				'options' => array(
					'taxable' => __( 'Oporezivo', 'farmaceut-dostava' ),
					'none'    => __( 'Bez poreza', 'farmaceut-dostava' ),
				),
			),
			'cost'       => array(
				'title'       => __( 'Cijena', 'farmaceut-dostava' ),
				'type'        => 'text',
				'default'     => '2.50',
				'description' => __( 'Iznos bez PDV-a kad trgovina cijene vodi bez poreza. Prazno znači besplatno.', 'farmaceut-dostava' ),
			),
		);
	}

	/**
	 * Dodaje stopu paketu.
	 *
	 * @param array<string,mixed> $package Package.
	 */
	public function calculate_shipping( $package = array() ): void {
		$cijena = $this->get_option( 'cost', '2.50' );
		$this->add_rate(
			array(
				'id'      => $this->get_rate_id(),
				'label'   => $this->title,
				'cost'    => '' === $cijena ? 0 : $cijena,
				'package' => $package,
			)
		);
	}
}
