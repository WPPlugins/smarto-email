<?php
/**
 * What happened with the emails sent from one design, added up.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Tracking;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the plugin's own table, written on every send, open and click.

/**
 * One row per email design. The numbers stay when the log entries they came from are deleted.
 * "Opened" and "clicked" count emails, not single opens: an email opened five times counts once.
 */
class Totals {

	const COLUMNS = array( 'opened', 'clicked' );

	/**
	 * Table name with the site prefix.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'smarto_email_totals';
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
			email_id bigint(20) unsigned NOT NULL,
			sent int(10) unsigned NOT NULL DEFAULT 0,
			tracked int(10) unsigned NOT NULL DEFAULT 0,
			opened int(10) unsigned NOT NULL DEFAULT 0,
			clicked int(10) unsigned NOT NULL DEFAULT 0,
			last_sent_at datetime DEFAULT NULL,
			PRIMARY KEY  (email_id)
			) {$charset};"
		);
	}

	/**
	 * Counts an email that went out.
	 *
	 * @param int  $email_id Email design.
	 * @param bool $tracked  Whether opens or clicks of it are counted.
	 */
	public static function count_sent( $email_id, $tracked ) {
		global $wpdb;
		$email_id = absint( $email_id );
		if ( ! $email_id ) {
			return;
		}
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i ( email_id, sent, tracked, last_sent_at ) VALUES ( %d, 1, %d, %s ) ON DUPLICATE KEY UPDATE sent = sent + 1, tracked = tracked + %d, last_sent_at = VALUES( last_sent_at )',
				self::table(),
				$email_id,
				$tracked ? 1 : 0,
				gmdate( 'Y-m-d H:i:s' ),
				$tracked ? 1 : 0
			)
		);
	}

	/**
	 * Counts the first open or the first click of one sent email.
	 *
	 * @param int    $email_id Email design.
	 * @param string $column   opened or clicked.
	 */
	public static function bump( $email_id, $column ) {
		global $wpdb;
		$email_id = absint( $email_id );
		if ( ! $email_id || ! in_array( $column, self::COLUMNS, true ) ) {
			return;
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET %i = %i + 1 WHERE email_id = %d', self::table(), $column, $column, $email_id ) );
	}

	/**
	 * The totals of some designs.
	 *
	 * @param int[] $email_ids Email designs.
	 * @return array Totals by email id. Designs that were never sent are left out.
	 */
	public static function of( array $email_ids ) {
		global $wpdb;
		$email_ids = array_values( array_filter( array_map( 'absint', $email_ids ) ) );
		if ( ! $email_ids ) {
			return array();
		}
		$marks = implode( ',', array_fill( 0, count( $email_ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- only the list of %d placeholders is put in.
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE email_id IN ( {$marks} )", array_merge( array( self::table() ), $email_ids ) ), ARRAY_A );
		$totals = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$totals[ (int) $row['email_id'] ] = array(
				'sent'      => (int) $row['sent'],
				'tracked'   => (int) $row['tracked'],
				'opened'    => (int) $row['opened'],
				'clicked'   => (int) $row['clicked'],
				'last_sent' => $row['last_sent_at'] ? str_replace( ' ', 'T', (string) $row['last_sent_at'] ) . 'Z' : '',
			);
		}
		return $totals;
	}

	/**
	 * Forgets the totals of a design that was deleted.
	 *
	 * @param int $email_id Email design.
	 */
	public static function delete( $email_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'email_id' => absint( $email_id ) ), array( '%d' ) );
	}
}
