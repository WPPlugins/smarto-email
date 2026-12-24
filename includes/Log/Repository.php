<?php
/**
 * Reads and writes the email log.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Log;

use WPSmarto\Email\Tracking\Totals;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the log lives in its own table and must always be fresh.

/**
 * All queries on the log table.
 */
class Repository {

	const PER_PAGE     = 20;
	const EXPORT_LIMIT = 10000;
	const STATUSES = array( 'sent', 'failed' );

	/**
	 * Adds an entry.
	 *
	 * @param array $row Column values.
	 * @return int The new id, or 0.
	 */
	public static function insert( array $row ) {
		global $wpdb;
		$row  = array_merge(
			array(
				'created_at'   => gmdate( 'Y-m-d H:i:s' ),
				'status'       => 'sent',
				'recipients'   => '',
				'subject'      => '',
				'from_address' => '',
				'headers'      => '',
				'body'         => '',
				'alt_body'     => '',
				'is_html'      => 0,
				'source'       => '',
				'error'        => '',
				'attachments'  => '',
				'attachment_paths' => '',
				'resent_from'  => 0,
				'email_id'     => 0,
				'token'        => '',
			),
			$row
		);
		$done = $wpdb->insert( Table::name(), $row );
		return $done ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * One page of entries, newest first, without the bodies.
	 *
	 * @param array $args Optional. status, search, page, per_page.
	 * @return array { items, total, pages }
	 */
	public static function page( array $args = array() ) {
		global $wpdb;
		$status = isset( $args['status'] ) && in_array( $args['status'], self::STATUSES, true ) ? $args['status'] : '';
		$search = isset( $args['search'] ) ? trim( (string) $args['search'] ) : '';
		$page   = max( 1, isset( $args['page'] ) ? (int) $args['page'] : 1 );
		$size   = ! empty( $args['per_page'] ) ? max( 1, (int) $args['per_page'] ) : self::PER_PAGE;
		$like   = '%' . $wpdb->esc_like( $search ) . '%';

		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR subject LIKE %s OR recipients LIKE %s )",
				Table::name(),
				$status,
				$status,
				$search,
				$like,
				$like
			)
		);
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, created_at, status, recipients, subject, from_address, is_html, source, error, attachments, resent_from, token, opens, clicks, opened_at, ( body <> '' ) AS has_content
				FROM %i WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR subject LIKE %s OR recipients LIKE %s )
				ORDER BY id DESC LIMIT %d OFFSET %d",
				Table::name(),
				$status,
				$status,
				$search,
				$like,
				$like,
				$size,
				( $page - 1 ) * $size
			),
			ARRAY_A
		);

		return array(
			'items' => self::items( $rows ),
			'total' => $total,
			'pages' => (int) ceil( $total / $size ),
		);
	}

	/**
	 * The newest entries that match, without their content, for a file.
	 *
	 * @param array $args status and search, as for page().
	 * @return array
	 */
	public static function export( array $args = array() ) {
		global $wpdb;
		$status = isset( $args['status'] ) && in_array( $args['status'], self::STATUSES, true ) ? $args['status'] : '';
		$search = isset( $args['search'] ) ? trim( (string) $args['search'] ) : '';
		$like   = '%' . $wpdb->esc_like( $search ) . '%';

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, created_at, status, recipients, subject, from_address, is_html, source, error, attachments, resent_from, token, opens, clicks, opened_at, ( body <> '' ) AS has_content
				FROM %i WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR subject LIKE %s OR recipients LIKE %s )
				ORDER BY id DESC LIMIT %d",
				Table::name(),
				$status,
				$status,
				$search,
				$like,
				$like,
				self::EXPORT_LIMIT
			),
			ARRAY_A
		);
		return self::items( $rows );
	}

	/**
	 * How many entries there are, in all and per status.
	 *
	 * @return array { all, sent, failed }
	 */
	public static function counts() {
		global $wpdb;
		$counts = array(
			'all'    => 0,
			'sent'   => 0,
			'failed' => 0,
		);
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS total FROM %i GROUP BY status', Table::name() ), ARRAY_A );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$counts['all'] += (int) $row['total'];
			if ( isset( $counts[ $row['status'] ] ) ) {
				$counts[ $row['status'] ] = (int) $row['total'];
			}
		}
		return $counts;
	}

	/**
	 * One entry with its bodies and headers.
	 *
	 * @param int $id Entry id.
	 * @return array|null
	 */
	public static function find( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT *, ( body <> '' ) AS has_content FROM %i WHERE id = %d", Table::name(), $id ), ARRAY_A );
		if ( ! is_array( $row ) ) {
			return null;
		}
		$entry            = self::shape( $row );
		$entry['headers'] = (string) $row['headers'];
		$entry['body']    = (string) $row['body'];
		$entry['text']    = (string) $row['alt_body'];
		$entry['files']   = empty( $row['attachment_paths'] ) ? array() : explode( "\n", (string) $row['attachment_paths'] );

		/**
		 * Filters one log entry as the app reads it. An add-on adds what it shows about the email here.
		 *
		 * @param array $entry Entry.
		 * @param array $row   Its database row.
		 */
		return (array) apply_filters( 'smarto_email_log_entry', $entry, $row );
	}

	/**
	 * Counts an open of a tracked email.
	 *
	 * @param string $token Token of the email.
	 */
	public static function count_open( $token ) {
		global $wpdb;
		$entry = self::tracked( $token );
		if ( ! $entry ) {
			return;
		}
		if ( ! $entry['opens'] ) {
			Totals::bump( $entry['email_id'], 'opened' );
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET opens = opens + 1, opened_at = COALESCE( opened_at, %s ) WHERE token = %s', Table::name(), gmdate( 'Y-m-d H:i:s' ), $token ) );
	}

	/**
	 * Counts a click in a tracked email. A click also proves the email was opened.
	 *
	 * @param string $token Token of the email.
	 */
	public static function count_click( $token ) {
		global $wpdb;
		$entry = self::tracked( $token );
		if ( ! $entry ) {
			return;
		}
		if ( ! $entry['opens'] ) {
			Totals::bump( $entry['email_id'], 'opened' );
		}
		if ( ! $entry['clicks'] ) {
			Totals::bump( $entry['email_id'], 'clicked' );
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET clicks = clicks + 1, opens = GREATEST( opens, 1 ), opened_at = COALESCE( opened_at, %s ) WHERE token = %s', Table::name(), gmdate( 'Y-m-d H:i:s' ), $token ) );
	}

	/**
	 * The design and the counts of the entry a token belongs to.
	 *
	 * @param string $token Token of the email.
	 * @return array|null { email_id, opens, clicks }
	 */
	private static function tracked( $token ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT email_id, opens, clicks FROM %i WHERE token = %s LIMIT 1', Table::name(), $token ), ARRAY_A );
		return is_array( $row ) ? array_map( 'intval', $row ) : null;
	}

	/**
	 * Who the email with a token went to.
	 *
	 * @param string $token Token of the email.
	 * @return string The addresses as the log keeps them, or an empty text.
	 */
	public static function recipient_of( $token ) {
		global $wpdb;
		if ( '' === (string) $token ) {
			return '';
		}
		return (string) $wpdb->get_var( $wpdb->prepare( 'SELECT recipients FROM %i WHERE token = %s LIMIT 1', Table::name(), (string) $token ) );
	}

	/**
	 * How often the emails with the given tokens were opened and clicked, added up.
	 *
	 * @param string[] $tokens Tokens of tracked emails.
	 * @return array { opens, clicks }
	 */
	public static function activity( array $tokens ) {
		global $wpdb;
		$tokens = array_values( array_filter( array_map( 'strval', $tokens ) ) );
		$totals = array(
			'opens'  => 0,
			'clicks' => 0,
		);
		if ( ! $tokens ) {
			return $totals;
		}
		$marks = implode( ',', array_fill( 0, count( $tokens ), '%s' ) );
		$row   = $wpdb->get_row(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $marks holds only %s placeholders, one per token.
			$wpdb->prepare( "SELECT COALESCE( SUM( opens ), 0 ) AS opens, COALESCE( SUM( clicks ), 0 ) AS clicks FROM %i WHERE token IN ( {$marks} )", array_merge( array( Table::name() ), $tokens ) ),
			ARRAY_A
		);
		if ( is_array( $row ) ) {
			$totals['opens']  = (int) $row['opens'];
			$totals['clicks'] = (int) $row['clicks'];
		}
		return $totals;
	}

	/**
	 * Deletes one entry.
	 *
	 * @param int $id Entry id.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( Table::name(), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/**
	 * Deletes every entry.
	 */
	public static function clear() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Table::name() ) );
	}

	/**
	 * Deletes entries older than the given number of days.
	 *
	 * @param int $days Days to keep.
	 */
	public static function prune( $days ) {
		global $wpdb;
		$days = (int) $days;
		if ( $days < 1 ) {
			return;
		}
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', Table::name(), gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
	}

	/**
	 * Rows as the app reads them.
	 *
	 * @param array|null $rows Database rows.
	 * @return array
	 */
	private static function items( $rows ) {
		$rows = is_array( $rows ) ? $rows : array();

		/**
		 * Filters log entries as the app reads them. An add-on adds what it shows about each email here.
		 *
		 * @param array $items Entries.
		 * @param array $rows  Their database rows, in the same order.
		 */
		return (array) apply_filters( 'smarto_email_log_items', array_map( array( __CLASS__, 'shape' ), $rows ), $rows );
	}

	/**
	 * A row as the app reads it.
	 *
	 * @param array $row Database row.
	 * @return array
	 */
	private static function shape( array $row ) {
		return array(
			'id'          => (int) $row['id'],
			'created'     => str_replace( ' ', 'T', (string) $row['created_at'] ) . 'Z',
			'status'      => (string) $row['status'],
			'to'          => (string) $row['recipients'],
			'subject'     => (string) $row['subject'],
			'from'        => (string) $row['from_address'],
			'is_html'     => (bool) $row['is_html'],
			'source'      => (string) $row['source'],
			'error'       => (string) $row['error'],
			'attachments' => '' === $row['attachments'] ? array() : explode( "\n", (string) $row['attachments'] ),
			'resent_from' => (int) $row['resent_from'],
			'has_content' => ! empty( $row['has_content'] ),
			'tracked'     => '' !== (string) $row['token'],
		);
	}
}
