<?php
/**
 * Loads classes of the WPSmarto\Email namespace from includes/.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Maps WPSmarto\Email\Folder\Class_Name to includes/Folder/Class_Name.php.
 */
class Autoloader {

	const PREFIX = 'WPSmarto\\Email\\';

	/**
	 * Registers the autoloader.
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Loads one class file.
	 *
	 * @param string $class_name Full class name.
	 */
	public static function load( $class_name ) {
		if ( 0 !== strpos( $class_name, self::PREFIX ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( self::PREFIX ) );
		$file     = dirname( __DIR__ ) . '/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
