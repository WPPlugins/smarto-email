<?php
/**
 * Subscribing, confirming and unsubscribing.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WP_Error;
use WPSmarto\Email\Core\Settings;
use WPSmarto\Email\Sending\Sender;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rules of the newsletter in one place. Nobody who unsubscribed gets a campaign again
 * unless they ask for it themselves or the site owner sets them back by hand.
 */
class Subscription {

	const CONFIRM_ARG     = 'smarto_email_confirm';
	const UNSUBSCRIBE_ARG = 'smarto_email_unsubscribe';

	const CONFIRM_PAUSE = 300;

	/**
	 * Subscribes an address.
	 *
	 * @param string $email Email address.
	 * @param array  $args  Optional. first_name, last_name, fields (values of custom fields by key), lists, source, and trusted (true when the site owner adds the person, so no confirmation is asked).
	 * @return array|WP_Error { id, status }
	 */
	public static function subscribe( $email, array $args = array() ) {
		$email = sanitize_email( (string) $email );
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'smarto_email_bad_address', __( 'Enter a valid email address.', 'smarto-email' ), array( 'status' => 400 ) );
		}

		$trusted = ! empty( $args['trusted'] );
		$lists   = Lists::existing( isset( $args['lists'] ) ? $args['lists'] : array() );
		$confirm = ! $trusted && Settings::get( 'double_opt_in' );
		$person  = Subscribers::find_by_email( $email );

		if ( ! $person ) {
			$args['status'] = $confirm ? 'pending' : 'subscribed';
			$id             = Subscribers::insert( $email, $args );
			if ( ! $id ) {
				return new WP_Error( 'smarto_email_not_saved', __( 'The subscriber could not be saved.', 'smarto-email' ), array( 'status' => 500 ) );
			}
			Lists::add_subscriber( $id, $lists, ! $trusted );
			Fields::set( $id, isset( $args['fields'] ) ? $args['fields'] : array(), true );
			return self::finish( Subscribers::find( $id ), $args['status'], true, ! $trusted );
		}

		if ( $trusted ) {
			self::apply( $person, $lists, $args, false );
		} else {
			// A public sign-up does not prove the address belongs to the sender, so the changes wait for the confirmation link.
			self::hold( $person, $lists, $args );
		}

		if ( 'subscribed' === $person['status'] ) {
			if ( ! $trusted ) {
				self::send_confirmation( $person );
			}
			return self::result( $person );
		}
		// An address we already have changes from a public sign-up only after its owner confirms it.
		$status = $trusted ? 'subscribed' : 'pending';
		return self::finish( $person, $status, $status !== $person['status'], ! $trusted );
	}

	/**
	 * Confirms a subscription from the link in the confirmation email.
	 *
	 * @param string $token Token of the subscriber.
	 * @return array|null The subscriber, or nothing when the link is not known.
	 */
	public static function confirm( $token ) {
		$person = Subscribers::find_by_token( $token );
		if ( ! $person ) {
			return null;
		}
		if ( 'pending' === $person['status'] ) {
			self::set( $person, 'subscribed', true );
		}
		if ( 'unsubscribed' !== $person['status'] ) {
			self::release( $person );
		}
		return Subscribers::find( $person['id'] );
	}

	/**
	 * Unsubscribes from the link in a campaign.
	 *
	 * @param string $token       Token of the subscriber.
	 * @param int    $campaign_id Optional. The campaign the link was in.
	 * @return array|null The subscriber, or nothing when the link is not known.
	 */
	public static function unsubscribe( $token, $campaign_id = 0 ) {
		$person = Subscribers::find_by_token( $token );
		if ( ! $person ) {
			return null;
		}
		if ( 'unsubscribed' !== $person['status'] ) {
			self::set( $person, 'unsubscribed', true );
			if ( $campaign_id && Queue::has( $campaign_id, $person['id'] ) ) {
				Campaigns::count_unsubscribe( $campaign_id );
			}
		}
		return Subscribers::find( $person['id'] );
	}

	/**
	 * Subscribes again from the unsubscribe page. The token shows the person owns the address.
	 *
	 * @param string $token Token of the subscriber.
	 * @return array|null
	 */
	public static function resubscribe( $token ) {
		$person = Subscribers::find_by_token( $token );
		if ( $person && 'subscribed' !== $person['status'] ) {
			self::set( $person, 'subscribed', true );
		}
		return $person ? Subscribers::find( $person['id'] ) : null;
	}

	/**
	 * Changes the status and tells the rest of the site.
	 *
	 * @param array  $person    Subscriber.
	 * @param string $status    New status.
	 * @param bool   $by_person Optional. Whether the person did it themselves, as with a form or a link in an email.
	 */
	public static function set( array $person, $status, $by_person = false ) {
		if ( $status === $person['status'] ) {
			return;
		}
		Subscribers::set_status( $person['id'], $status );
		if ( 'pending' === $person['status'] ) {
			delete_transient( self::pause_key( $person['email'] ) );
		}

		/**
		 * Fires when the status of a subscriber changed.
		 *
		 * @param int    $subscriber_id Subscriber id.
		 * @param string $status        subscribed, pending or unsubscribed.
		 * @param string $before        The status before. Empty for a new subscriber.
		 * @param bool   $by_person     Whether the person did it themselves.
		 */
		do_action( 'smarto_email_subscriber_status', $person['id'], $status, $person['status'], (bool) $by_person );
	}

	/**
	 * The address that confirms a subscription.
	 *
	 * @param array $person Subscriber.
	 * @return string
	 */
	public static function confirm_url( array $person ) {
		return add_query_arg( self::CONFIRM_ARG, $person['token'], home_url( '/' ) );
	}

	/**
	 * The address that unsubscribes.
	 *
	 * @param array $person      Subscriber.
	 * @param int   $campaign_id Optional. The campaign the link is in.
	 * @return string
	 */
	public static function unsubscribe_url( array $person, $campaign_id = 0 ) {
		$args = array( self::UNSUBSCRIBE_ARG => $person['token'] );
		if ( $campaign_id ) {
			$args['c'] = (int) $campaign_id;
		}
		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * The name under which the pause between two confirmation emails is kept.
	 *
	 * @param string $email Email address.
	 * @return string
	 */
	private static function pause_key( $email ) {
		return 'smarto_email_confirm_' . md5( $email );
	}

	/**
	 * Sends the email that asks to confirm. At most one per address every five minutes.
	 *
	 * @param array $person Subscriber.
	 * @return bool Whether an email was sent.
	 */
	public static function send_confirmation( array $person ) {
		$key = self::pause_key( $person['email'] );
		if ( get_transient( $key ) ) {
			return false;
		}
		set_transient( $key, 1, self::CONFIRM_PAUSE );

		$message = Confirmation::message();
		$data    = array(
			'subscriber'      => $person,
			Confirmation::TAG => self::confirm_url( $person ),
		);
		return true === Sender::send_document( $person['email'], $message['subject'], $message['document'], $data, 'confirm', $message['email_id'] );
	}

	/**
	 * Applies the status after a sign-up and sends the confirmation when one is needed.
	 *
	 * @param array  $person  Subscriber.
	 * @param string $status  Status the person gets.
	 * @param bool   $changed   Whether the status is new for this person.
	 * @param bool   $by_person Whether the person signed up themselves.
	 * @return array
	 */
	private static function finish( array $person, $status, $changed, $by_person ) {
		if ( $status !== $person['status'] ) {
			self::set( $person, $status, $by_person );
			$person['status'] = $status;
		} elseif ( $changed && 'subscribed' === $status ) {
			/** This action is documented in includes/Newsletter/Subscription.php */
			do_action( 'smarto_email_subscriber_status', $person['id'], $status, '', (bool) $by_person );
		}
		if ( 'pending' === $status ) {
			self::send_confirmation( $person );
		}
		return self::result( $person );
	}

	/**
	 * Puts a subscriber on lists and fills the names and fields they do not have yet.
	 *
	 * @param array $person    Subscriber.
	 * @param int[] $lists     List ids.
	 * @param array $args      Sign-up values.
	 * @param bool  $by_person Whether the person asked for it themselves.
	 */
	private static function apply( array $person, array $lists, array $args, $by_person ) {
		Lists::add_subscriber( $person['id'], $lists, $by_person );
		Subscribers::update( $person['id'], self::missing_names( $person, $args ) );
		Fields::set( $person['id'], isset( $args['fields'] ) ? $args['fields'] : array(), true );
	}

	/**
	 * The name under which the changes of a public sign-up wait for the confirmation link.
	 *
	 * @param int $id Subscriber id.
	 * @return string
	 */
	private static function hold_key( $id ) {
		return 'smarto_email_hold_' . absint( $id );
	}

	/**
	 * Keeps the changes of a public sign-up for an address we already have until its owner confirms them.
	 *
	 * @param array $person Subscriber.
	 * @param int[] $lists  List ids.
	 * @param array $args   Sign-up values.
	 */
	private static function hold( array $person, array $lists, array $args ) {
		$held = get_transient( self::hold_key( $person['id'] ) );
		$held = is_array( $held ) ? $held : array();

		$fields = isset( $args['fields'] ) && is_array( $args['fields'] ) ? $args['fields'] : array();
		$names  = self::missing_names( $person, $args );
		$held   = array(
			'lists'      => array_values( array_unique( array_merge( isset( $held['lists'] ) ? (array) $held['lists'] : array(), $lists ) ) ),
			'first_name' => isset( $names['first_name'] ) ? $names['first_name'] : ( isset( $held['first_name'] ) ? $held['first_name'] : '' ),
			'last_name'  => isset( $names['last_name'] ) ? $names['last_name'] : ( isset( $held['last_name'] ) ? $held['last_name'] : '' ),
			'fields'     => array_merge( isset( $held['fields'] ) ? (array) $held['fields'] : array(), $fields ),
		);
		set_transient( self::hold_key( $person['id'] ), $held, WEEK_IN_SECONDS );
	}

	/**
	 * Applies the changes that waited for the confirmation link.
	 *
	 * @param array $person Subscriber.
	 */
	private static function release( array $person ) {
		$key  = self::hold_key( $person['id'] );
		$held = get_transient( $key );
		if ( ! is_array( $held ) ) {
			return;
		}
		delete_transient( $key );
		self::apply( Subscribers::find( $person['id'] ), Lists::existing( isset( $held['lists'] ) ? (array) $held['lists'] : array() ), $held, true );
	}

	/**
	 * The names a sign-up brings that the subscriber does not have yet.
	 *
	 * @param array $person Subscriber.
	 * @param array $args   Sign-up values.
	 * @return array
	 */
	private static function missing_names( array $person, array $args ) {
		$fields = array();
		foreach ( array( 'first_name', 'last_name' ) as $key ) {
			if ( '' === $person[ $key ] && ! empty( $args[ $key ] ) ) {
				$fields[ $key ] = $args[ $key ];
			}
		}
		return $fields;
	}

	/**
	 * What subscribe() answers.
	 *
	 * @param array $person Subscriber.
	 * @return array
	 */
	private static function result( array $person ) {
		return array(
			'id'     => $person['id'],
			'status' => $person['status'],
		);
	}
}
