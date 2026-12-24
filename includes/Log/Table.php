<?php
/**
 * The email log table.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Log;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the table. Later versions only add columns here.
 */
class Table {

	/**
	 * Table name with the site prefix.
	 *
	 * @return string
	 */
	public static function name() {
		global $wpdb;
		return $wpdb->prefix . 'smarto_email_log';
	}

	/**
	 * Creates or updates the table.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::name();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			status varchar(20) NOT NULL DEFAULT 'sent',
			recipients text NOT NULL,
			subject text NOT NULL,
			from_address varchar(255) NOT NULL DEFAULT '',
			headers text NOT NULL,
			body longtext NOT NULL,
			alt_body longtext NOT NULL,
			is_html tinyint(1) NOT NULL DEFAULT 0,
			source varchar(40) NOT NULL DEFAULT '',
			error text NOT NULL,
			attachments text NOT NULL,
			attachment_paths text NOT NULL,
			resent_from bigint(20) unsigned NOT NULL DEFAULT 0,
			email_id bigint(20) unsigned NOT NULL DEFAULT 0,
			token varchar(32) NOT NULL DEFAULT '',
			opens int(10) unsigned NOT NULL DEFAULT 0,
			clicks int(10) unsigned NOT NULL DEFAULT 0,
			opened_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY status (status),
			KEY token (token)
			) {$charset};"
		);
	}
}
