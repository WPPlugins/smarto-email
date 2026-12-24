<?php
/**
 * Reads and writes the campaigns.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WPSmarto\Email\Emails\Repository as Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the plugin's own tables, always read fresh.

/**
 * A campaign is one email design sent to the people on the chosen lists, narrowed down by a segment when one is chosen.
 * draft: being prepared. scheduled: waits for its time. sending: on its way. paused: stopped by hand. sent: done.
 */
class Campaigns {

	const STATUSES = array( 'draft', 'scheduled', 'sending', 'paused', 'sent' );
	const PER_PAGE = 20;

	/**
	 * Finds a campaign.
	 *
	 * @param int $id Campaign id.
	 * @return array|null
	 */
	public static function find( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', Tables::name( 'campaigns' ), $id ), ARRAY_A );
		if ( ! is_array( $row ) ) {
			return null;
		}
		$items = self::complete( array( self::shape( $row ) ) );
		return $items[0];
	}

	/**
	 * One page of campaigns, newest first.
	 *
	 * @param int $page     Page number.
	 * @param int $per_page Campaigns per page.
	 * @return array { items, total, pages }
	 */
	public static function page( $page = 1, $per_page = self::PER_PAGE ) {
		global $wpdb;
		$size  = max( 1, (int) $per_page );
		$page  = max( 1, (int) $page );
		$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', Tables::name( 'campaigns' ) ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d OFFSET %d', Tables::name( 'campaigns' ), $size, ( $page - 1 ) * $size ), ARRAY_A );
		return array(
			'items' => self::complete( array_map( array( __CLASS__, 'shape' ), is_array( $rows ) ? $rows : array() ) ),
			'total' => $total,
			'pages' => (int) ceil( $total / $size ),
		);
	}

	/**
	 * The campaigns with a given status, oldest first.
	 *
	 * @param string $status Status.
	 * @return array
	 */
	public static function with_status( $status ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE status = %s ORDER BY id ASC', Tables::name( 'campaigns' ), $status ), ARRAY_A );
		return array_map( array( __CLASS__, 'shape' ), is_array( $rows ) ? $rows : array() );
	}

	/**
	 * Adds a campaign as a draft.
	 *
	 * @param array $fields name, subject, email_id, lists, segment_id.
	 * @return int The new id, or 0.
	 */
	public static function create( array $fields ) {
		global $wpdb;
		$row               = self::clean( $fields );
		$row['status']     = 'draft';
		$row['created_at'] = gmdate( 'Y-m-d H:i:s' );
		return $wpdb->insert( Tables::name( 'campaigns' ), $row ) ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Changes the given fields of a campaign.
	 *
	 * @param int   $id     Campaign id.
	 * @param array $fields name, subject, email_id, lists, segment_id.
	 */
	public static function update( $id, array $fields ) {
		global $wpdb;
		$row = self::clean( $fields );
		if ( $row ) {
			$wpdb->update( Tables::name( 'campaigns' ), $row, array( 'id' => (int) $id ) );
		}
	}

	/**
	 * Sets the status and the times that belong to it.
	 *
	 * @param int    $id     Campaign id.
	 * @param string $status New status.
	 * @param array  $times  Optional. scheduled_at, started_at, finished_at as GMT text or null.
	 */
	public static function set_status( $id, $status, array $times = array() ) {
		global $wpdb;
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return;
		}
		$row = array_intersect_key( $times, array_flip( array( 'scheduled_at', 'started_at', 'finished_at' ) ) );
		$wpdb->update( Tables::name( 'campaigns' ), array_merge( $row, array( 'status' => $status ) ), array( 'id' => (int) $id ) );
	}

	/**
	 * Notes that someone unsubscribed from a link in this campaign.
	 *
	 * @param int $id Campaign id.
	 */
	public static function count_unsubscribe( $id ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET unsubscribes = unsubscribes + 1 WHERE id = %d', Tables::name( 'campaigns' ), $id ) );
	}

	/**
	 * Deletes a campaign and its queue.
	 *
	 * @param int $id Campaign id.
	 */
	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( Tables::name( 'campaigns' ), array( 'id' => (int) $id ), array( '%d' ) );
		$wpdb->delete( Tables::name( 'queue' ), array( 'campaign_id' => (int) $id ), array( '%d' ) );
	}

	/**
	 * A row as the app reads it.
	 *
	 * @param array $row Database row.
	 * @return array
	 */
	public static function shape( array $row ) {
		return array(
			'id'           => (int) $row['id'],
			'name'         => (string) $row['name'],
			'subject'      => (string) $row['subject'],
			'email_id'     => (int) $row['email_id'],
			'lists'        => Lists::ids( (string) $row['lists'] ),
			'segment_id'   => isset( $row['segment_id'] ) ? (int) $row['segment_id'] : 0,
			'status'       => (string) $row['status'],
			'unsubscribes' => (int) $row['unsubscribes'],
			'created'      => self::time( $row['created_at'] ),
			'scheduled'    => self::time( $row['scheduled_at'] ),
			'scheduled_at' => self::local( $row['scheduled_at'] ),
			'started'      => self::time( $row['started_at'] ),
			'finished'     => self::time( $row['finished_at'] ),
		);
	}

	/**
	 * Adds the name of the email design, the numbers and the audience.
	 *
	 * @param array $items Shaped campaigns.
	 * @return array
	 */
	private static function complete( array $items ) {
		$stats = Queue::stats( wp_list_pluck( $items, 'id' ) );
		foreach ( $items as $index => $item ) {
			$email                           = $item['email_id'] ? Emails::find( $item['email_id'] ) : null;
			$items[ $index ]['email_name']   = $email ? get_the_title( $email ) : '';
			$items[ $index ]['stats']        = $stats[ $item['id'] ];
			$segment                         = $item['segment_id'] ? Segments::find( $item['segment_id'] ) : null;
			$items[ $index ]['segment_name'] = $segment ? $segment['name'] : '';
			$items[ $index ]['audience']     = in_array( $item['status'], array( 'draft', 'scheduled' ), true ) ? Subscribers::audience( $item['lists'], $item['segment_id'] ) : $stats[ $item['id'] ]['total'];
		}
		return $items;
	}

	/**
	 * The columns of the given fields, cleaned.
	 *
	 * @param array $fields Raw fields.
	 * @return array
	 */
	private static function clean( array $fields ) {
		$row = array();
		if ( isset( $fields['name'] ) ) {
			$row['name'] = mb_substr( sanitize_text_field( (string) $fields['name'] ), 0, 190 );
		}
		if ( isset( $fields['subject'] ) ) {
			$row['subject'] = mb_substr( sanitize_text_field( (string) $fields['subject'] ), 0, 255 );
		}
		if ( isset( $fields['email_id'] ) ) {
			$row['email_id'] = absint( $fields['email_id'] );
		}
		if ( isset( $fields['lists'] ) ) {
			$row['lists'] = implode( ',', array_slice( Lists::existing( $fields['lists'] ), 0, 30 ) );
		}
		if ( isset( $fields['segment_id'] ) ) {
			$row['segment_id'] = Segments::find( absint( $fields['segment_id'] ) ) ? absint( $fields['segment_id'] ) : 0;
		}
		return $row;
	}

	/**
	 * A stored GMT time as the site shows dates, in the time zone of the site.
	 *
	 * @param mixed $value Column value.
	 * @return string
	 */
	private static function local( $value ) {
		if ( empty( $value ) || '0000-00-00 00:00:00' === $value ) {
			return '';
		}
		return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $value . ' UTC' ) );
	}

	/**
	 * A stored GMT time as ISO text.
	 *
	 * @param mixed $value Column value.
	 * @return string
	 */
	private static function time( $value ) {
		return empty( $value ) || '0000-00-00 00:00:00' === $value ? '' : str_replace( ' ', 'T', (string) $value ) . 'Z';
	}
}
