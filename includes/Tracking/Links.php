<?php
/**
 * The links of tracked emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Tracking;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the plugin's own table, read and written on every click.

/**
 * A tracked link in an email points at this site with the id of a row here, never with the address itself,
 * so a click can only lead to an address that was in an email this site sent.
 */
class Links {

	const KEEP_DAYS = 365;

	/**
	 * Table name with the site prefix.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'smarto_email_links';
	}

	/**
	 * Creates or updates the table.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			token varchar(32) NOT NULL DEFAULT '',
			url text NOT NULL,
			url_hash varchar(32) NOT NULL DEFAULT '',
			clicks int(10) unsigned NOT NULL DEFAULT 0,
			clicked_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY token_url (token,url_hash),
			KEY created_at (created_at)
			) {$charset};"
		);
	}

	/**
	 * Saves a link of an email and returns its id.
	 *
	 * @param string $token Token of the email.
	 * @param string $url   Address the link leads to.
	 * @return int 0 when it could not be saved.
	 */
	public static function add( $token, $url ) {
		global $wpdb;
		$hash = md5( $url );
		$id   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE token = %s AND url_hash = %s', self::table(), $token, $hash ) );
		if ( $id ) {
			return $id;
		}
		$done = $wpdb->insert(
			self::table(),
			array(
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
				'token'      => $token,
				'url'        => $url,
				'url_hash'   => $hash,
			)
		);
		return $done ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Counts a click and returns the address to go to.
	 *
	 * @param string $token Token of the email.
	 * @param int    $id    Link id.
	 * @return string Empty when the link is unknown.
	 */
	public static function click( $token, $id ) {
		global $wpdb;
		$url = $wpdb->get_var( $wpdb->prepare( 'SELECT url FROM %i WHERE id = %d AND token = %s', self::table(), $id, $token ) );
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET clicks = clicks + 1, clicked_at = %s WHERE id = %d', self::table(), gmdate( 'Y-m-d H:i:s' ), $id ) );
		return $url;
	}

	/**
	 * Deletes links of emails sent long ago. Links outlive the log entries, so links in older emails keep working.
	 */
	public static function prune() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', self::table(), gmdate( 'Y-m-d H:i:s', time() - self::KEEP_DAYS * DAY_IN_SECONDS ) ) );
	}
}
