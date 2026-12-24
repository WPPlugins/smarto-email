<?php
/**
 * WooCommerce support.
 *
 * @package WPSmarto\Email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'slug'         => 'woocommerce',
	'name'         => 'WooCommerce',
	'type'         => 'plugin',
	'detect'       => array( 'class' => 'WooCommerce' ),
	'tested_up_to' => '11.3',
	'files'        => array(
		'Catalog.php',
		'Order_View.php',
		'Order_Tags.php',
		'Markup.php',
		'Starting_Designs.php',
		'Takeover.php',
		'Product_View.php',
		'Builder_Routes.php',
		'Adapter.php',
	),
	'boot'         => array( 'WPSmarto\\Email\\Integrations\\WooCommerce\\Adapter', 'boot' ),
);
