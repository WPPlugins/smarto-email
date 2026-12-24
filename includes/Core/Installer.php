<?php
/**
 * Install and upgrade routine.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Core;

use WPSmarto\Email\Log\Retention;
use WPSmarto\Email\Log\Table;
use WPSmarto\Email\Newsletter\Dispatcher;
use WPSmarto\Email\Newsletter\Tables as Newsletter_Tables;
use WPSmarto\Email\Tracking\Links;
use WPSmarto\Email\Tracking\Optout;
use WPSmarto\Email\Tracking\Totals;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs on activation and whenever the stored version is older than the code. Only ever adds.
 */
class Installer {

	const DB_VERSION = '8';
	const OPTION     = 'smarto_email_db_version';

	/**
	 * Activation hook.
	 */
	public static function activate() {
		self::install();
	}

	/**
	 * Deactivation hook. Stops the daily cleanup. No data is removed here.
	 */
	public static function deactivate() {
		Retention::unschedule();
		Dispatcher::unschedule();
	}

	/**
	 * Runs the install steps when the stored version is behind.
	 */
	public static function maybe_upgrade() {
		if ( self::DB_VERSION !== get_option( self::OPTION ) ) {
			self::install();
		}
	}

	/**
	 * Install steps. Safe to run more than once.
	 */
	private static function install() {
		Capabilities::grant();
		add_option( Settings::OPTION, Settings::defaults() );
		Table::install();
		Links::install();
		Totals::install();
		Optout::install();
		Newsletter_Tables::install();
		update_option( self::OPTION, self::DB_VERSION );
	}
}
