<?php
/**
 * Deletes old log entries once a day.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Log;

use WPSmarto\Email\Core\Settings;
use WPSmarto\Email\Tracking\Links;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Daily cleanup. A retention of 0 days keeps everything.
 */
class Retention {

	const HOOK = 'smarto_email_prune_log';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( self::HOOK, array( __CLASS__, 'prune' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
	}

	/**
	 * Makes sure the daily event exists.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
		}
	}

	/**
	 * Removes the daily event.
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Deletes what is older than the retention setting.
	 */
	public static function prune() {
		$days = (int) Settings::get( 'log_retention_days' );
		Repository::prune( $days );
		if ( $days > 0 ) {
			Links::prune();
		}
	}
}
