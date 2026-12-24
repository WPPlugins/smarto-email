<?php
/**
 * Reads and writes the subscribers.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the plugin's own tables, always read fresh; a WHERE put together here holds only placeholders.

/**
 * All queries on the subscribers table.
 * pending: signed up and not confirmed yet. subscribed: gets campaigns. unsubscribed: never gets a campaign.
 */
class Subscribers {

	const PER_PAGE = 20;
	const STATUSES = array( 'subscribed', 'pending', 'unsubscribed' );

	/**
	 * Finds a subscriber by id.
	 *
	 * @param int $id Subscriber id.
	 * @return array|null
	 */
	public static function find( $id ) {
		global $wpdb;
		return self::one( $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', Tables::name( 'subscribers' ), $id ), ARRAY_A ) );
	}

	/**
	 * Finds a subscriber by email address.
	 *
	 * @param string $email Email address.
	 * @return array|null
	 */
	public static function find_by_email( $email ) {
		global $wpdb;
		return self::one( $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s', Tables::name( 'subscribers' ), strtolower( trim( $email ) ) ), ARRAY_A ) );
	}

	/**
	 * Finds a subscriber by the token of their links.
	 *
	 * @param string $token Token.
	 * @return array|null
	 */
	public static function find_by_token( $token ) {
		global $wpdb;
		if ( ! preg_match( '/^[a-f0-9]{32}$/', (string) $token ) ) {
			return null;
		}
		return self::one( $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE token = %s', Tables::name( 'subscribers' ), $token ), ARRAY_A ) );
	}

	/**
	 * Adds a subscriber.
	 *
	 * @param string $email Email address, already checked.
	 * @param array  $args  Optional. first_name, last_name, status, source.
	 * @return int The new id, or 0.
	 */
	public static function insert( $email, array $args = array() ) {
		global $wpdb;
		$status = isset( $args['status'] ) && in_array( $args['status'], self::STATUSES, true ) ? $args['status'] : 'pending';
		$now    = gmdate( 'Y-m-d H:i:s' );
		$done   = $wpdb->insert(
			Tables::name( 'subscribers' ),
			array(
				'email'           => strtolower( trim( $email ) ),
				'first_name'      => isset( $args['first_name'] ) ? self::name( $args['first_name'] ) : '',
				'last_name'       => isset( $args['last_name'] ) ? self::name( $args['last_name'] ) : '',
				'status'          => $status,
				'token'           => bin2hex( random_bytes( 16 ) ),
				'source'          => isset( $args['source'] ) ? sanitize_key( $args['source'] ) : '',
				'created_at'      => $now,
				'confirmed_at'    => 'subscribed' === $status ? $now : null,
				'unsubscribed_at' => 'unsubscribed' === $status ? $now : null,
			)
		);
		return $done ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Changes the name or the address of a subscriber.
	 *
	 * @param int   $id     Subscriber id.
	 * @param array $fields email, first_name, last_name.
	 */
	public static function update( $id, array $fields ) {
		global $wpdb;
		$row = array();
		if ( isset( $fields['email'] ) ) {
			$row['email'] = strtolower( trim( $fields['email'] ) );
		}
		foreach ( array( 'first_name', 'last_name' ) as $key ) {
			if ( isset( $fields[ $key ] ) ) {
				$row[ $key ] = self::name( $fields[ $key ] );
			}
		}
		if ( $row ) {
			$wpdb->update( Tables::name( 'subscribers' ), $row, array( 'id' => (int) $id ) );
		}
	}

	/**
	 * Changes the status of a subscriber and notes when it happened.
	 *
	 * @param int    $id     Subscriber id.
	 * @param string $status New status.
	 */
	public static function set_status( $id, $status ) {
		global $wpdb;
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return;
		}
		$row = array( 'status' => $status );
		if ( 'subscribed' === $status ) {
			$row['confirmed_at']    = gmdate( 'Y-m-d H:i:s' );
			$row['unsubscribed_at'] = null;
		} elseif ( 'unsubscribed' === $status ) {
			$row['unsubscribed_at'] = gmdate( 'Y-m-d H:i:s' );
		}
		$wpdb->update( Tables::name( 'subscribers' ), $row, array( 'id' => (int) $id ) );
	}

	/**
	 * Deletes a subscriber, takes them off every list and deletes the values of their fields.
	 *
	 * @param int $id Subscriber id.
	 */
	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( Tables::name( 'subscribers' ), array( 'id' => (int) $id ), array( '%d' ) );
		$wpdb->delete( Tables::name( 'list_subscribers' ), array( 'subscriber_id' => (int) $id ), array( '%d' ) );
		Fields::delete_of( $id );
	}

	/**
	 * One page of subscribers, newest first.
	 *
	 * @param array $args Optional. status, list, segment, search, page, per_page.
	 * @return array { items, total, pages }
	 */
	public static function page( array $args = array() ) {
		global $wpdb;
		$status = isset( $args['status'] ) && in_array( $args['status'], self::STATUSES, true ) ? $args['status'] : '';
		$list   = isset( $args['list'] ) ? absint( $args['list'] ) : 0;
		$search = isset( $args['search'] ) ? trim( (string) $args['search'] ) : '';
		$page   = max( 1, isset( $args['page'] ) ? (int) $args['page'] : 1 );
		$size   = isset( $args['per_page'] ) ? max( 1, (int) $args['per_page'] ) : self::PER_PAGE;
		$like   = '%' . $wpdb->esc_like( $search ) . '%';
		$where  = "( %s = '' OR s.status = %s )
			AND ( %s = '' OR s.email LIKE %s OR s.first_name LIKE %s OR s.last_name LIKE %s )
			AND ( %d = 0 OR EXISTS ( SELECT 1 FROM %i m WHERE m.subscriber_id = s.id AND m.list_id = %d ) )";
		$values = array( Tables::name( 'subscribers' ), $status, $status, $search, $like, $like, $like, $list, Tables::name( 'list_subscribers' ), $list );
		if ( ! empty( $args['segment'] ) ) {
			list( $part, $more ) = Segments::where_of( absint( $args['segment'] ) );
			$where              .= ' AND ' . $part;
			$values              = array_merge( $values, $more );
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $where is the fixed text above plus the filter of a segment, and holds only placeholders.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i s WHERE {$where}", $values ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT s.* FROM %i s WHERE {$where} ORDER BY s.id DESC LIMIT %d OFFSET %d", array_merge( $values, array( $size, ( $page - 1 ) * $size ) ) ),
			ARRAY_A
		);
		// phpcs:enable
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- as at the top of the file.

		$items = array_map( array( __CLASS__, 'shape' ), is_array( $rows ) ? $rows : array() );
		$lists = Lists::of_subscribers( wp_list_pluck( $items, 'id' ) );
		$extra = Fields::of( wp_list_pluck( $items, 'id' ) );
		foreach ( $items as $index => $item ) {
			$items[ $index ]['lists']  = $lists[ $item['id'] ];
			$items[ $index ]['fields'] = (object) $extra[ $item['id'] ];
		}

		return array(
			'items' => $items,
			'total' => $total,
			'pages' => (int) ceil( $total / $size ),
		);
	}

	/**
	 * How many subscribers there are, in all and per status.
	 *
	 * @return array { all, subscribed, pending, unsubscribed }
	 */
	public static function counts() {
		global $wpdb;
		$counts = array_merge( array( 'all' => 0 ), array_fill_keys( self::STATUSES, 0 ) );
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS total FROM %i GROUP BY status', Tables::name( 'subscribers' ) ), ARRAY_A );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$counts['all'] += (int) $row['total'];
			if ( isset( $counts[ $row['status'] ] ) ) {
				$counts[ $row['status'] ] = (int) $row['total'];
			}
		}
		return $counts;
	}

	/**
	 * How many people a campaign to the given lists and segment reaches right now.
	 *
	 * @param int[] $list_ids   List ids. Empty means every list.
	 * @param int   $segment_id Optional. Segment id.
	 * @return int
	 */
	public static function audience( array $list_ids, $segment_id = 0 ) {
		global $wpdb;
		list( $where, $values ) = Segments::audience( $list_ids, $segment_id );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $where is built in Segments and holds only placeholders.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i s WHERE {$where}", array_merge( array( Tables::name( 'subscribers' ) ), $values ) ) );
	}

	/**
	 * A row as the app and the sender read it.
	 *
	 * @param array $row Database row.
	 * @return array
	 */
	public static function shape( array $row ) {
		return array(
			'id'           => (int) $row['id'],
			'email'        => (string) $row['email'],
			'first_name'   => (string) $row['first_name'],
			'last_name'    => (string) $row['last_name'],
			'status'       => (string) $row['status'],
			'source'       => (string) $row['source'],
			'token'        => (string) $row['token'],
			'created'      => str_replace( ' ', 'T', (string) $row['created_at'] ) . 'Z',
			'confirmed'    => empty( $row['confirmed_at'] ) ? '' : str_replace( ' ', 'T', (string) $row['confirmed_at'] ) . 'Z',
			'unsubscribed' => empty( $row['unsubscribed_at'] ) ? '' : str_replace( ' ', 'T', (string) $row['unsubscribed_at'] ) . 'Z',
		);
	}

	/**
	 * A database row or nothing.
	 *
	 * @param mixed $row Query result.
	 * @return array|null
	 */
	private static function one( $row ) {
		return is_array( $row ) ? self::shape( $row ) : null;
	}

	/**
	 * A clean name of at most 100 characters.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function name( $value ) {
		return mb_substr( sanitize_text_field( (string) $value ), 0, 100 );
	}
}
