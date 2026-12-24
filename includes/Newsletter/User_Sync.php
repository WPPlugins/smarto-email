<?php
/**
 * Adds the WordPress users of the site to the subscribers.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WP_User;
use WPSmarto\Email\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Off until the site owner switches it on. New users and users who get a chosen role are added as they come,
 * the users the site already has are added in batches from the settings screen. Someone who is on the
 * subscribers already keeps their status, so a person who unsubscribed is never subscribed again from here.
 */
class User_Sync {

	const BATCH  = 200;
	const SOURCE = 'user';

	/**
	 * Hooks into WordPress.
	 */
	public static function boot() {
		add_action( 'user_register', array( __CLASS__, 'on_user' ), 20, 1 );
		add_action( 'set_user_role', array( __CLASS__, 'on_user' ), 20, 1 );
		add_action( 'add_user_role', array( __CLASS__, 'on_user' ), 20, 1 );
	}

	/**
	 * Takes a user who is new or got a role.
	 *
	 * @param int $user_id User id.
	 */
	public static function on_user( $user_id ) {
		if ( ! Settings::get( 'sync_users' ) ) {
			return;
		}
		$user = get_userdata( (int) $user_id );
		if ( $user && self::wanted( $user ) ) {
			self::take( $user );
		}
	}

	/**
	 * Adds one batch of the users the site already has.
	 *
	 * @param int $offset How many users were looked at before.
	 * @return array added, kept, skipped, next, total and done.
	 */
	public static function run( $offset ) {
		$offset = max( 0, (int) $offset );
		$roles  = self::roles();
		$args   = array(
			'number'      => self::BATCH,
			'offset'      => $offset,
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'count_total' => true,
		);
		if ( $roles ) {
			$args['role__in'] = $roles;
		}
		$query  = new \WP_User_Query( $args );
		$counts = array(
			'added'   => 0,
			'kept'    => 0,
			'skipped' => 0,
		);
		$users  = $query->get_results();
		foreach ( $users as $user ) {
			++$counts[ self::take( $user ) ];
		}
		$next  = $offset + count( $users );
		$total = (int) $query->get_total();
		return $counts + array(
			'next'  => $next,
			'total' => $total,
			'done'  => ! $users || $next >= $total,
		);
	}

	/**
	 * What the settings screen shows: the roles of the site and how many users each has.
	 *
	 * @return array roles (slug, name, count) and total.
	 */
	public static function state() {
		$counts = count_users();
		$roles  = array();
		foreach ( wp_roles()->get_names() as $slug => $name ) {
			$roles[] = array(
				'slug'  => $slug,
				'name'  => translate_user_role( $name ),
				'count' => isset( $counts['avail_roles'][ $slug ] ) ? (int) $counts['avail_roles'][ $slug ] : 0,
			);
		}
		return array(
			'roles' => $roles,
			'total' => (int) $counts['total_users'],
		);
	}

	/**
	 * The roles the site owner chose, without those that are gone.
	 *
	 * @return string[] Empty for every role.
	 */
	private static function roles() {
		$roles = Settings::get( 'sync_roles' );
		return array_values( array_filter( is_array( $roles ) ? $roles : array(), array( wp_roles(), 'is_role' ) ) );
	}

	/**
	 * Whether a user has one of the chosen roles.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	private static function wanted( WP_User $user ) {
		$roles = self::roles();
		return ! $roles || array_intersect( $roles, (array) $user->roles );
	}

	/**
	 * Puts a user on the subscribers.
	 *
	 * @param WP_User $user User.
	 * @return string added, kept (was subscribed already) or skipped.
	 */
	private static function take( WP_User $user ) {
		if ( ! is_email( $user->user_email ) ) {
			return 'skipped';
		}
		$lists  = Lists::existing( array( (int) Settings::get( 'sync_list' ) ) );
		$person = Subscribers::find_by_email( $user->user_email );
		if ( $person ) {
			if ( 'subscribed' !== $person['status'] ) {
				return 'skipped';
			}
			Lists::add_subscriber( $person['id'], $lists );
			return 'kept';
		}
		$result = Subscription::subscribe(
			$user->user_email,
			array(
				'trusted'    => true,
				'first_name' => (string) $user->first_name,
				'last_name'  => (string) $user->last_name,
				'lists'      => $lists,
				'source'     => self::SOURCE,
			)
		);
		return is_wp_error( $result ) ? 'skipped' : 'added';
	}
}
