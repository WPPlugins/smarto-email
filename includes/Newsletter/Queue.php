<?php
/**
 * The send queue of the campaigns.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the plugin's own tables, always read fresh; a WHERE put together here holds only placeholders.

/**
 * One row per campaign and subscriber. pending: waits. sent: handed to the mail system.
 * failed: the mail system refused it. skipped: the person left or was deleted before their turn.
 */
class Queue {

	/**
	 * Puts everyone the campaign goes to in the queue. People already in it are left alone.
	 *
	 * @param array $campaign Campaign.
	 * @return int How many people are in the queue.
	 */
	public static function fill( array $campaign ) {
		global $wpdb;
		list( $where, $values ) = Segments::audience( $campaign['lists'], isset( $campaign['segment_id'] ) ? (int) $campaign['segment_id'] : 0 );
		$wpdb->query(
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- the values of the filter are added below.
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $where is built in Segments and holds only placeholders.
				"INSERT IGNORE INTO %i ( campaign_id, subscriber_id, status ) SELECT %d, s.id, 'pending' FROM %i s WHERE {$where}",
				array_merge( array( Tables::name( 'queue' ), $campaign['id'], Tables::name( 'subscribers' ) ), $values )
			)
		);
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE campaign_id = %d', Tables::name( 'queue' ), $campaign['id'] ) );
	}

	/**
	 * The next people of a campaign, with who they are.
	 *
	 * @param int $campaign_id Campaign id.
	 * @param int $limit       How many.
	 * @return array Rows with queue_id and the subscriber columns. The subscriber columns are empty when the person was deleted.
	 */
	public static function batch( $campaign_id, $limit ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT q.id AS queue_id, s.* FROM %i q LEFT JOIN %i s ON s.id = q.subscriber_id WHERE q.campaign_id = %d AND q.status = 'pending' ORDER BY q.id ASC LIMIT %d",
				Tables::name( 'queue' ),
				Tables::name( 'subscribers' ),
				$campaign_id,
				$limit
			),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Notes the result of one send.
	 *
	 * @param int    $id     Queue row id.
	 * @param string $status sent, failed or skipped.
	 * @param string $error  Optional. Why it failed.
	 * @param string $token  Optional. Tracking token of the email.
	 */
	public static function mark( $id, $status, $error = '', $token = '' ) {
		global $wpdb;
		$wpdb->update(
			Tables::name( 'queue' ),
			array(
				'status'  => $status,
				'sent_at' => gmdate( 'Y-m-d H:i:s' ),
				'error'   => mb_substr( wp_strip_all_tags( (string) $error ), 0, 255 ),
				'token'   => preg_match( '/^[a-f0-9]{32}$/', (string) $token ) ? $token : '',
			),
			array( 'id' => (int) $id )
		);
	}

	/**
	 * Sets the failed sends of a campaign back to pending.
	 *
	 * @param int $campaign_id Campaign id.
	 * @return int How many were set back.
	 */
	public static function retry_failed( $campaign_id ) {
		global $wpdb;
		return (int) $wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'pending', error = '' WHERE campaign_id = %d AND status = 'failed'", Tables::name( 'queue' ), $campaign_id ) );
	}

	/**
	 * How many people of a campaign still wait.
	 *
	 * @param int $campaign_id Campaign id.
	 * @return int
	 */
	public static function pending( $campaign_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE campaign_id = %d AND status = 'pending'", Tables::name( 'queue' ), $campaign_id ) );
	}

	/**
	 * Whether a subscriber is in the queue of a campaign.
	 *
	 * @param int $campaign_id   Campaign id.
	 * @param int $subscriber_id Subscriber id.
	 * @return bool
	 */
	public static function has( $campaign_id, $subscriber_id ) {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE campaign_id = %d AND subscriber_id = %d', Tables::name( 'queue' ), $campaign_id, $subscriber_id ) );
	}

	/**
	 * The numbers of several campaigns.
	 *
	 * @param int[] $campaign_ids Campaign ids.
	 * @return array Campaign id => { total, sent, failed, pending, skipped, opened, clicked }.
	 */
	public static function stats( array $campaign_ids ) {
		global $wpdb;
		$campaign_ids = Lists::ids( $campaign_ids );
		$empty        = array_fill_keys( array( 'total', 'sent', 'failed', 'pending', 'skipped', 'opened', 'clicked' ), 0 );
		$stats        = array_fill_keys( $campaign_ids, $empty );
		if ( ! $campaign_ids ) {
			return $stats;
		}
		$marks = implode( ',', array_fill( 0, count( $campaign_ids ), '%d' ) );
		$rows  = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- one %d per id is added below.
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $marks holds only %d placeholders, one per id.
				"SELECT campaign_id, COUNT(*) AS total, SUM( status = 'sent' ) AS sent, SUM( status = 'failed' ) AS failed, SUM( status = 'pending' ) AS pending, SUM( status = 'skipped' ) AS skipped, SUM( opens > 0 ) AS opened, SUM( clicks > 0 ) AS clicked FROM %i WHERE campaign_id IN ( {$marks} ) GROUP BY campaign_id",
				array_merge( array( Tables::name( 'queue' ) ), $campaign_ids )
			),
			ARRAY_A
		);
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$id = (int) $row['campaign_id'];
			foreach ( $empty as $key => $zero ) {
				$stats[ $id ][ $key ] = (int) $row[ $key ];
			}
		}
		return $stats;
	}

	/**
	 * The sends of a campaign that failed, newest first.
	 *
	 * @param int $campaign_id Campaign id.
	 * @return array List of { email, error }.
	 */
	public static function failures( $campaign_id ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.email, q.error FROM %i q JOIN %i s ON s.id = q.subscriber_id WHERE q.campaign_id = %d AND q.status = 'failed' ORDER BY q.id DESC LIMIT 20",
				Tables::name( 'queue' ),
				Tables::name( 'subscribers' ),
				$campaign_id
			),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Counts an open of a campaign email.
	 *
	 * @param string $token Tracking token of the email.
	 */
	public static function count_open( $token ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET opens = opens + 1 WHERE token = %s', Tables::name( 'queue' ), $token ) );
	}

	/**
	 * Counts a click in a campaign email. A click also shows the email was opened.
	 *
	 * @param string $token Tracking token of the email.
	 */
	public static function count_click( $token ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET clicks = clicks + 1, opens = GREATEST( opens, 1 ) WHERE token = %s', Tables::name( 'queue' ), $token ) );
	}
}
