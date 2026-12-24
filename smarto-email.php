<?php
/**
 * Plugin Name:       Smarto Email – Email Builder, WooCommerce Email Customizer & Newsletter
 * Description:       Design your site's emails in a visual builder: drag and drop blocks, one-click looks, ready templates, live preview and test sends.
 * Version:           1.0.0
 * Requires at least: 6.9
 * Requires PHP:      8.0
 * Author:            WP Smarto
 * Author URI:        https://wpsmarto.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smarto-email
 * Domain Path:       /languages
 *
 * @package WPSmarto\Email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SMARTO_EMAIL_VERSION', '1.0.0' );
define( 'SMARTO_EMAIL_FILE', __FILE__ );
define( 'SMARTO_EMAIL_PATH', plugin_dir_path( __FILE__ ) );
define( 'SMARTO_EMAIL_URL', plugin_dir_url( __FILE__ ) );

require_once SMARTO_EMAIL_PATH . 'includes/Core/Autoloader.php';
WPSmarto\Email\Core\Autoloader::register();

register_activation_hook( __FILE__, array( 'WPSmarto\\Email\\Core\\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WPSmarto\\Email\\Core\\Installer', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'WPSmarto\\Email\\Core\\Plugin', 'boot' ) );
