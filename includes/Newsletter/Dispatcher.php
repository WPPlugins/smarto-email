<?php
/**
 * Sends the campaigns, a few emails at a time.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WP_Error;
use WPSmarto\Email\Core\Settings;
use WPSmarto\Email\Emails\Repository as Emails;
use WPSmarto\Email\Tracking\Tracker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Works in the background on the WordPress schedule. Each run sends at most the number of emails
 * set under "Emails per minute", then plans the next run. A pause or an unsubscribe counts from the next email on.
 */
class Dispatcher {

	const HOOK = 'smarto_email_campaign_tick';
	const LOCK = 'smarto_email_campaign_lock';

	const RUN_SECONDS = 20;

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( self::HOOK, array( __CLASS__, 'tick' ) );
		add_action( 'smarto_email_email_opened', array( Queue::class, 'count_open' ) );
		add_action( 'smarto_email_link_clicked', array( Queue::class, 'count_click' ) );
	}

	/**
	 * Starts a campaign now or at a later time.
	 *
	 * @param int    $id Campaign id.
	 * @param string $at Optional. When to send. A text like 2027-01-31T09:30 is read in the time zone of the site. Empty sends now.
	 * @return array|WP_Error The campaign.
	 */
	public static function start( $id, $at = '' ) {
		$campaign = Campaigns::find( $id );
		if ( ! $campaign ) {
			return self::not_found();
		}
		if ( 'draft' !== $campaign['status'] ) {
			return new WP_Error( 'smarto_email_campaign_started', __( 'This campaign was already started.', 'smarto-email' ), array( 'status' => 409 ) );
		}
		$ready = self::ready( $campaign );
		if ( is_wp_error( $ready ) ) {
			return $ready;
		}

		if ( '' !== trim( (string) $at ) ) {
			$time = self::moment( (string) $at );
			if ( ! $time || $time < time() + MINUTE_IN_SECONDS ) {
				return new WP_Error( 'smarto_email_bad_time', __( 'Choose a time that is at least a minute from now.', 'smarto-email' ), array( 'status' => 400 ) );
			}
			Campaigns::set_status( $campaign['id'], 'scheduled', array( 'scheduled_at' => gmdate( 'Y-m-d H:i:s', $time ) ) );
			self::plan();
		} else {
			self::begin( $campaign );
			self::plan( true );
		}
		return Campaigns::find( $campaign['id'] );
	}

	/**
	 * Pauses a campaign that is sending, or takes a scheduled one back to a draft.
	 *
	 * @param int $id Campaign id.
	 * @return array|WP_Error The campaign.
	 */
	public static function pause( $id ) {
		$campaign = Campaigns::find( $id );
		if ( ! $campaign ) {
			return self::not_found();
		}
		if ( 'sending' === $campaign['status'] ) {
			Campaigns::set_status( $campaign['id'], 'paused' );
		} elseif ( 'scheduled' === $campaign['status'] ) {
			Campaigns::set_status( $campaign['id'], 'draft', array( 'scheduled_at' => null ) );
		}
		self::plan();
		return Campaigns::find( $campaign['id'] );
	}

	/**
	 * Goes on with a paused campaign, or sends the failed emails of a finished one again.
	 *
	 * @param int $id Campaign id.
	 * @return array|WP_Error The campaign.
	 */
	public static function resume( $id ) {
		$campaign = Campaigns::find( $id );
		if ( ! $campaign ) {
			return self::not_found();
		}
		if ( 'paused' === $campaign['status'] || ( 'sent' === $campaign['status'] && Queue::retry_failed( $campaign['id'] ) ) ) {
			Campaigns::set_status( $campaign['id'], 'sending', array( 'finished_at' => null ) );
			self::plan( true );
		}
		return Campaigns::find( $campaign['id'] );
	}

	/**
	 * One run of the background work.
	 */
	public static function tick() {
		if ( get_transient( self::LOCK ) ) {
			self::plan();
			return;
		}
		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );
		try {
			self::run();
		} finally {
			delete_transient( self::LOCK );
		}
		self::plan();
	}

	/**
	 * Plans the next run: soon while a campaign is sending, otherwise at the time of the next scheduled campaign.
	 *
	 * @param bool $now Whether the next run should start right away.
	 */
	public static function plan( $now = false ) {
		wp_clear_scheduled_hook( self::HOOK );
		if ( Campaigns::with_status( 'sending' ) ) {
			wp_schedule_single_event( time() + ( $now ? 0 : MINUTE_IN_SECONDS ), self::HOOK );
			return;
		}
		$times = array_filter( array_map( 'strtotime', wp_list_pluck( Campaigns::with_status( 'scheduled' ), 'scheduled' ) ) );
		if ( $times ) {
			wp_schedule_single_event( max( time(), min( $times ) ), self::HOOK );
		}
	}

	/**
	 * Makes sure a run is planned when there is work. Called when the campaigns are looked at.
	 */
	public static function ensure() {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			self::plan();
		}
	}

	/**
	 * Removes the planned run.
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
		delete_transient( self::LOCK );
	}

	/**
	 * Sends a test of a campaign to one address. The person asking stands in for the subscriber.
	 *
	 * @param array  $campaign Campaign.
	 * @param string $to       Address the test goes to.
	 * @return true|WP_Error
	 */
	public static function test( array $campaign, $to ) {
		$ready = self::ready( $campaign, false );
		if ( is_wp_error( $ready ) ) {
			return $ready;
		}
		$user   = wp_get_current_user();
		$person = array(
			'id'         => 0,
			'email'      => $to,
			'first_name' => (string) $user->first_name,
			'last_name'  => (string) $user->last_name,
			'token'      => 'preview',
		);
		/* translators: %s: subject line of the email. */
		$campaign['subject'] = sprintf( __( '[Test] %s', 'smarto-email' ), $campaign['subject'] );
		return self::deliver( $campaign, Emails::document( $campaign['email_id'] ), $person, 'test' );
	}

	/**
	 * Starts the scheduled campaigns that are due and works on the ones that are sending.
	 */
	private static function run() {
		foreach ( Campaigns::with_status( 'scheduled' ) as $campaign ) {
			if ( '' === $campaign['scheduled'] || strtotime( $campaign['scheduled'] ) <= time() ) {
				self::begin( $campaign );
			}
		}

		$budget   = max( 1, (int) Settings::get( 'campaign_batch' ) );
		$deadline = time() + self::RUN_SECONDS;
		foreach ( Campaigns::with_status( 'sending' ) as $campaign ) {
			if ( $budget < 1 || time() >= $deadline ) {
				break;
			}
			$budget -= self::work( $campaign, $budget, $deadline );
			$current = Campaigns::find( $campaign['id'] );
			if ( $current && 'sending' === $current['status'] && 0 === Queue::pending( $campaign['id'] ) ) {
				Campaigns::set_status( $campaign['id'], 'sent', array( 'finished_at' => gmdate( 'Y-m-d H:i:s' ) ) );
			}
		}
	}

	/**
	 * Fills the queue and marks the campaign as sending.
	 *
	 * @param array $campaign Campaign.
	 */
	private static function begin( array $campaign ) {
		Queue::fill( $campaign );
		Campaigns::set_status( $campaign['id'], 'sending', array( 'started_at' => gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Sends the next emails of one campaign.
	 *
	 * @param array $campaign Campaign.
	 * @param int   $limit    How many emails at most.
	 * @param int   $deadline Time to stop at.
	 * @return int How many emails were tried.
	 */
	private static function work( array $campaign, $limit, $deadline ) {
		if ( ! Emails::find( $campaign['email_id'] ) ) {
			Campaigns::set_status( $campaign['id'], 'paused' );
			return 0;
		}
		$document = Emails::document( $campaign['email_id'] );
		$tried    = 0;

		foreach ( Queue::batch( $campaign['id'], $limit ) as $row ) {
			if ( time() >= $deadline ) {
				break;
			}
			if ( empty( $row['id'] ) || 'subscribed' !== $row['status'] ) {
				Queue::mark( $row['queue_id'], 'skipped' );
				continue;
			}
			++$tried;
			Tracker::forget();
			$result = self::deliver( $campaign, $document, Subscribers::shape( $row ), 'campaign' );
			if ( is_wp_error( $result ) ) {
				Queue::mark( $row['queue_id'], 'failed', $result->get_error_message() );
			} else {
				Queue::mark( $row['queue_id'], 'sent', '', Tracker::last_token() );
			}
		}
		return $tried;
	}

	/**
	 * Builds the email for one person and hands it to the mail system.
	 *
	 * @param array  $campaign Campaign.
	 * @param array  $document Email document.
	 * @param array  $person   Subscriber.
	 * @param string $source   What the email log shows as the source.
	 * @return true|WP_Error
	 */
	private static function deliver( array $campaign, array $document, array $person, $source ) {
		$data = array(
			'subscriber'      => $person,
			'unsubscribe_url' => Subscription::unsubscribe_url( $person, $campaign['id'] ),
			'campaign'        => $campaign,
		);

		/**
		 * Filters the data the merge tags of a campaign email are filled with.
		 *
		 * @param array $data     Send data.
		 * @param array $campaign Campaign.
		 * @param array $person   Subscriber.
		 */
		$data = (array) apply_filters( 'smarto_email_campaign_data', $data, $campaign, $person );
		return Delivery::send( $person, $campaign['subject'], $document, $source, $data, $campaign['id'], $campaign['email_id'] );
	}

	/**
	 * Whether a campaign has what it needs to be sent.
	 *
	 * @param array $campaign Campaign.
	 * @param bool  $audience Whether to check that someone would get it.
	 * @return true|WP_Error
	 */
	private static function ready( array $campaign, $audience = true ) {
		if ( '' === trim( $campaign['subject'] ) ) {
			return new WP_Error( 'smarto_email_no_subject', __( 'Give the campaign a subject line first.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		if ( ! Emails::find( $campaign['email_id'] ) ) {
			return new WP_Error( 'smarto_email_no_design', __( 'Choose the email this campaign sends first.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		if ( $audience && 0 === Subscribers::audience( $campaign['lists'], $campaign['segment_id'] ) ) {
			$nobody = $campaign['segment_id'] ? __( 'Nobody who is subscribed fits the lists and the segment of this campaign right now.', 'smarto-email' ) : __( 'Nobody is subscribed to the chosen lists yet.', 'smarto-email' );
			return new WP_Error( 'smarto_email_no_audience', $nobody, array( 'status' => 400 ) );
		}
		return true;
	}

	/**
	 * Reads a date and time. Without a time zone in the text, it is the time of the site.
	 *
	 * @param string $at Date and time text.
	 * @return int Unix time, or 0.
	 */
	private static function moment( $at ) {
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?$/', $at ) ) {
			$date = date_create_immutable( $at, wp_timezone() );
			return $date ? $date->getTimestamp() : 0;
		}
		return (int) strtotime( $at );
	}

	/**
	 * The error for a campaign that is gone.
	 *
	 * @return WP_Error
	 */
	public static function not_found() {
		return new WP_Error( 'smarto_email_not_found', __( 'That campaign no longer exists.', 'smarto-email' ), array( 'status' => 404 ) );
	}
}
