<?php
/**
 * Previews of what Smarto Email Pro adds.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Admin;

use WPSmarto\Email\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows a static page for Automations and a note for the code export while Pro is not active. Both can be turned off in the settings.
 */
class Pro_Preview {

	const URL = 'https://wpsmarto.com/smarto-email';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_filter( 'smarto_email_screens', array( __CLASS__, 'add_screen' ), 5 );
	}

	/**
	 * Whether Smarto Email Pro runs on this site.
	 *
	 * @return bool
	 */
	public static function pro_active() {
		/**
		 * Filters whether the Pro features run on this site.
		 *
		 * @param bool $active Whether they run.
		 */
		return (bool) apply_filters( 'smarto_email_pro_active', defined( 'SMARTO_EMAIL_PRO_VERSION' ) );
	}

	/**
	 * Whether the previews show.
	 *
	 * @return bool
	 */
	public static function shown() {
		$shown = ! self::pro_active() && (bool) Settings::get( 'pro_previews' );

		/**
		 * Filters whether the previews of Pro features show.
		 *
		 * @param bool $shown Whether they show.
		 */
		return (bool) apply_filters( 'smarto_email_pro_previews', $shown );
	}

	/**
	 * Adds the Automations page. Pro replaces it with the real screen under the same key.
	 *
	 * @param array $screens Screen key => menu label.
	 * @return array
	 */
	public static function add_screen( $screens ) {
		$screens = is_array( $screens ) ? $screens : array();
		if ( self::shown() ) {
			$screens['automations'] = __( 'Automations', 'smarto-email' );
		}
		return $screens;
	}

	/**
	 * What the app needs to know.
	 *
	 * @return array
	 */
	public static function data() {
		return array(
			'active'   => self::pro_active(),
			'previews' => self::shown(),
			'url'      => self::URL,
		);
	}
}
