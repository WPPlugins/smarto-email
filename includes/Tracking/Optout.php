<?php
/**
 * The people whose opens and clicks are never counted.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Tracking;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the plugin's own table, read for every tracked email.

/**
 * An email to one of these addresses goes out as it was written: no open image and no changed links.
 * A person lands here through the unsubscribe page or because someone with access added the address.
 */
class Optout {

	const PER_PAGE = 20;

	/**
	 * Table name with the site prefix.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'smarto_email_untracked';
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
			email varchar(190) NOT NULL DEFAULT '',
			origin varchar(20) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY email (email)
			) {$charset};"
		);
	}

	/**
	 * Whether an address is on the list.
	 *
	 * @param string $email Email address.
	 * @return bool
	 */
	public static function has( $email ) {
		return self::any( array( $email ) );
	}

	/**
	 * Whether one of the recipients of an email is on the list.
	 *
	 * @param string|array $recipients Addresses as wp_mail() takes them, also in the form "Name <address>".
	 * @return bool
	 */
	public static function any( $recipients ) {
		global $wpdb;
		$emails = self::addresses( $recipients );
		if ( ! $emails ) {
			return false;
		}
		$marks = implode( ',', array_fill( 0, count( $emails ), '%s' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- only the list of %s placeholders is put in.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE email IN ( {$marks} ) LIMIT 1", array_merge( array( self::table() ), $emails ) ) );
	}

	/**
	 * Adds an address.
	 *
	 * @param string $email  Email address.
	 * @param string $origin Who added it: admin or person.
	 * @return bool False when the address is not valid.
	 */
	public static function add( $email, $origin = 'admin' ) {
		global $wpdb;
		$email = self::clean( $email );
		if ( '' === $email ) {
			return false;
		}
		if ( ! self::has( $email ) ) {
			$wpdb->insert(
				self::table(),
				array(
					'email'      => $email,
					'origin'     => 'person' === $origin ? 'person' : 'admin',
					'created_at' => gmdate( 'Y-m-d H:i:s' ),
				)
			);
		}
		return true;
	}

	/**
	 * Takes an address off the list.
	 *
	 * @param string $email Email address.
	 * @return bool Whether it was on the list.
	 */
	public static function remove( $email ) {
		global $wpdb;
		return (bool) $wpdb->delete( self::table(), array( 'email' => strtolower( trim( (string) $email ) ) ), array( '%s' ) );
	}

	/**
	 * One page of the list, newest first.
	 *
	 * @param string $search Part of an address.
	 * @param int    $page   Page number.
	 * @return array { items, total, pages }
	 */
	public static function page( $search = '', $page = 1 ) {
		global $wpdb;
		$like  = '%' . $wpdb->esc_like( trim( (string) $search ) ) . '%';
		$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE email LIKE %s', self::table(), $like ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT email, origin, created_at FROM %i WHERE email LIKE %s ORDER BY id DESC LIMIT %d OFFSET %d',
				self::table(),
				$like,
				self::PER_PAGE,
				( max( 1, (int) $page ) - 1 ) * self::PER_PAGE
			),
			ARRAY_A
		);
		$items = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$items[] = array(
				'email'  => (string) $row['email'],
				'origin' => (string) $row['origin'],
				'added'  => str_replace( ' ', 'T', (string) $row['created_at'] ) . 'Z',
			);
		}
		return array(
			'items' => $items,
			'total' => $total,
			'pages' => (int) ceil( $total / self::PER_PAGE ),
		);
	}

	/**
	 * The plain addresses in a list of recipients.
	 *
	 * @param string|array $recipients Addresses as wp_mail() takes them.
	 * @return string[]
	 */
	private static function addresses( $recipients ) {
		$items  = is_array( $recipients ) ? $recipients : explode( ',', (string) $recipients );
		$emails = array();
		foreach ( $items as $item ) {
			$item = is_string( $item ) ? $item : '';
			if ( preg_match( '/<([^>]+)>/', $item, $match ) ) {
				$item = $match[1];
			}
			$email = self::clean( $item );
			if ( '' !== $email ) {
				$emails[] = $email;
			}
		}
		return array_values( array_unique( $emails ) );
	}

	/**
	 * An address in the form it is stored in, or '' when it is not one.
	 *
	 * @param string $email Email address.
	 * @return string
	 */
	private static function clean( $email ) {
		$email = strtolower( trim( (string) $email ) );
		return is_email( $email ) && strlen( $email ) <= 190 ? $email : '';
	}
}
