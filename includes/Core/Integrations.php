<?php
/**
 * Loads the support for other plugins and themes.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each supported plugin or theme is a folder in includes/integrations/plugins or includes/integrations/themes
 * with an integration.php that says how to detect it, which files to load and what to boot.
 * Nothing of an integration loads while its plugin or theme is not active.
 */
class Integrations {

	/**
	 * Manifests of the integrations that are running, by slug.
	 *
	 * @var array
	 */
	private static $active = array();

	/**
	 * Loads the bundled integrations.
	 */
	public static function boot() {
		self::load( SMARTO_EMAIL_PATH . 'includes/integrations' );
	}

	/**
	 * Loads every integration inside a folder that holds "plugins" and "themes" folders.
	 *
	 * @param string $directory Folder to look in.
	 */
	public static function load( $directory ) {
		foreach ( array( 'plugins', 'themes' ) as $kind ) {
			$files = glob( trailingslashit( $directory ) . $kind . '/*/integration.php' );
			foreach ( $files ? $files : array() as $file ) {
				$manifest = require $file;
				if ( ! is_array( $manifest ) || empty( $manifest['slug'] ) || ! self::detected( $manifest ) ) {
					continue;
				}

				$folder = trailingslashit( dirname( $file ) );
				foreach ( isset( $manifest['files'] ) ? (array) $manifest['files'] : array() as $name ) {
					require_once $folder . $name;
				}

				$slug                  = sanitize_key( $manifest['slug'] );
				$manifest['kind']      = 'plugins' === $kind ? 'plugin' : 'theme';
				$manifest['directory'] = $folder;
				if ( isset( self::$active[ $slug ] ) ) {
					self::$active[ $slug ]['extended'] = true;
				} else {
					self::$active[ $slug ] = $manifest;
				}

				if ( isset( $manifest['boot'] ) && is_callable( $manifest['boot'] ) ) {
					call_user_func( $manifest['boot'] );
				}
			}
		}
	}

	/**
	 * Whether the plugin or theme of a manifest is active.
	 *
	 * @param array $manifest Manifest.
	 * @return bool
	 */
	private static function detected( array $manifest ) {
		$detect = isset( $manifest['detect'] ) && is_array( $manifest['detect'] ) ? $manifest['detect'] : array();
		if ( ! $detect ) {
			return false;
		}
		foreach ( $detect as $kind => $name ) {
			if ( 'class' === $kind && ! class_exists( $name ) ) {
				return false;
			}
			if ( 'function' === $kind && ! function_exists( $name ) ) {
				return false;
			}
			if ( 'constant' === $kind && ! defined( $name ) ) {
				return false;
			}
			if ( 'theme' === $kind && get_template() !== $name ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether an integration is running.
	 *
	 * @param string $slug Integration slug.
	 * @return bool
	 */
	public static function is_active( $slug ) {
		return isset( self::$active[ $slug ] );
	}

	/**
	 * The integrations that are running.
	 *
	 * @return array Manifests by slug.
	 */
	public static function active() {
		return self::$active;
	}
}
