<?php
/**
 * Reads and writes the lists.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the plugin's own tables, always read fresh.

/**
 * A list is a named group of subscribers. A subscriber can be on any number of lists.
 */
class Lists {

	/**
	 * Every list with the number of people on it.
	 *
	 * @return array
	 */
	public static function all() {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.id, l.name, l.description, l.created_at,
					COUNT(s.id) AS total,
					COALESCE( SUM( s.status = 'subscribed' ), 0 ) AS subscribed
				FROM %i l
				LEFT JOIN %i m ON m.list_id = l.id
				LEFT JOIN %i s ON s.id = m.subscriber_id
				GROUP BY l.id ORDER BY l.name ASC",
				Tables::name( 'lists' ),
				Tables::name( 'list_subscribers' ),
				Tables::name( 'subscribers' )
			),
			ARRAY_A
		);

		$lists = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$lists[] = array(
				'id'          => (int) $row['id'],
				'name'        => (string) $row['name'],
				'description' => (string) $row['description'],
				'created'     => str_replace( ' ', 'T', (string) $row['created_at'] ) . 'Z',
				'total'       => (int) $row['total'],
				'subscribed'  => (int) $row['subscribed'],
			);
		}
		return $lists;
	}

	/**
	 * The ids of the lists that exist, out of the given ids.
	 *
	 * @param mixed $ids List ids, as an array or a comma separated text.
	 * @return int[]
	 */
	public static function existing( $ids ) {
		$ids = self::ids( $ids );
		if ( ! $ids ) {
			return array();
		}
		$known = wp_list_pluck( self::all(), 'id' );
		return array_values( array_intersect( $ids, $known ) );
	}

	/**
	 * Turns a value into a clean list of ids.
	 *
	 * @param mixed $ids Array or comma separated text.
	 * @return int[]
	 */
	public static function ids( $ids ) {
		if ( is_string( $ids ) ) {
			$ids = explode( ',', $ids );
		}
		return array_values( array_unique( array_filter( array_map( 'absint', is_array( $ids ) ? $ids : array() ) ) ) );
	}

	/**
	 * Adds a list.
	 *
	 * @param string $name        Name.
	 * @param string $description Optional. What the list is for.
	 * @return int The new id, or 0.
	 */
	public static function create( $name, $description = '' ) {
		global $wpdb;
		$done = $wpdb->insert(
			Tables::name( 'lists' ),
			array(
				'name'        => $name,
				'description' => $description,
				'created_at'  => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		return $done ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Renames a list or changes its description.
	 *
	 * @param int    $id          List id.
	 * @param string $name        Name.
	 * @param string $description What the list is for.
	 */
	public static function update( $id, $name, $description ) {
		global $wpdb;
		$wpdb->update(
			Tables::name( 'lists' ),
			array(
				'name'        => $name,
				'description' => $description,
			),
			array( 'id' => (int) $id )
		);
	}

	/**
	 * Deletes a list. The subscribers stay.
	 *
	 * @param int $id List id.
	 */
	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( Tables::name( 'lists' ), array( 'id' => (int) $id ), array( '%d' ) );
		$wpdb->delete( Tables::name( 'list_subscribers' ), array( 'list_id' => (int) $id ), array( '%d' ) );
	}

	/**
	 * Puts a subscriber on lists, on top of the lists they are already on.
	 *
	 * @param int   $subscriber_id Subscriber id.
	 * @param int[] $list_ids      List ids.
	 * @param bool  $by_person     Optional. Whether the person asked for it themselves, as with a sign-up form.
	 */
	public static function add_subscriber( $subscriber_id, array $list_ids, $by_person = false ) {
		global $wpdb;
		$joined = array();
		foreach ( self::ids( $list_ids ) as $list_id ) {
			$added = $wpdb->query(
				$wpdb->prepare(
					'INSERT IGNORE INTO %i ( list_id, subscriber_id, added_at ) VALUES ( %d, %d, %s )',
					Tables::name( 'list_subscribers' ),
					$list_id,
					$subscriber_id,
					gmdate( 'Y-m-d H:i:s' )
				)
			);
			if ( $added ) {
				$joined[] = $list_id;
			}
		}
		if ( $joined ) {
			/**
			 * Fires when a subscriber was put on lists they were not on before. The subscriber may still be waiting to confirm.
			 *
			 * @param int   $subscriber_id Subscriber id.
			 * @param int[] $list_ids      The lists that are new for this subscriber.
			 * @param bool  $by_person     Whether the person asked for it themselves.
			 */
			do_action( 'smarto_email_list_joined', (int) $subscriber_id, $joined, (bool) $by_person );
		}
	}

	/**
	 * Takes a subscriber off lists.
	 *
	 * @param int   $subscriber_id Subscriber id.
	 * @param int[] $list_ids      List ids.
	 */
	public static function remove_subscriber( $subscriber_id, array $list_ids ) {
		global $wpdb;
		$left = array();
		foreach ( self::ids( $list_ids ) as $list_id ) {
			$removed = $wpdb->delete(
				Tables::name( 'list_subscribers' ),
				array(
					'list_id'       => $list_id,
					'subscriber_id' => (int) $subscriber_id,
				),
				array( '%d', '%d' )
			);
			if ( $removed ) {
				$left[] = $list_id;
			}
		}
		if ( $left ) {
			/**
			 * Fires when a subscriber was taken off lists they were on.
			 *
			 * @param int   $subscriber_id Subscriber id.
			 * @param int[] $list_ids      The lists the subscriber is no longer on.
			 */
			do_action( 'smarto_email_list_left', (int) $subscriber_id, $left );
		}
	}

	/**
	 * Sets the lists of a subscriber to exactly the given ones.
	 *
	 * @param int   $subscriber_id Subscriber id.
	 * @param int[] $list_ids      List ids.
	 */
	public static function set_for_subscriber( $subscriber_id, array $list_ids ) {
		$list_ids = self::ids( $list_ids );
		$current  = self::of_subscribers( array( $subscriber_id ) );
		$current  = isset( $current[ (int) $subscriber_id ] ) ? $current[ (int) $subscriber_id ] : array();
		self::remove_subscriber( $subscriber_id, array_diff( $current, $list_ids ) );
		self::add_subscriber( $subscriber_id, array_diff( $list_ids, $current ) );
	}

	/**
	 * The list ids of several subscribers at once.
	 *
	 * @param int[] $subscriber_ids Subscriber ids.
	 * @return array Subscriber id => list ids.
	 */
	public static function of_subscribers( array $subscriber_ids ) {
		global $wpdb;
		$subscriber_ids = self::ids( $subscriber_ids );
		$map            = array_fill_keys( $subscriber_ids, array() );
		if ( ! $subscriber_ids ) {
			return $map;
		}
		$marks = implode( ',', array_fill( 0, count( $subscriber_ids ), '%d' ) );
		$rows  = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $marks holds only %d placeholders, one per id.
			$wpdb->prepare( "SELECT list_id, subscriber_id FROM %i WHERE subscriber_id IN ( {$marks} )", array_merge( array( Tables::name( 'list_subscribers' ) ), $subscriber_ids ) ),
			ARRAY_A
		);
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$map[ (int) $row['subscriber_id'] ][] = (int) $row['list_id'];
		}
		return $map;
	}
}
