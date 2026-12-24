<?php
/**
 * Plugin settings.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Core;

use WP_Error;
use WPSmarto\Email\Emails\Repository as Emails;
use WPSmarto\Email\Newsletter\Lists;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and saves the settings option. New keys get a default that keeps current behavior.
 */
class Settings {

	const OPTION = 'smarto_email_settings';

	const FLAGS     = array( 'delete_on_uninstall', 'force_from', 'log_enabled', 'log_content', 'failure_alert', 'track_opens', 'track_clicks', 'double_opt_in', 'pages_brand', 'sync_users', 'pro_previews' );
	const ADDRESSES = array( 'from_email', 'reply_to', 'failure_alert_to' );
	const TEXTS     = array( 'page_confirmed_text', 'page_unsubscribe_text', 'page_unsubscribed_text' );

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'delete_on_uninstall' => false,
			'from_name'           => '',
			'from_email'          => '',
			'force_from'          => false,
			'reply_to'            => '',
			'log_enabled'         => true,
			'log_content'         => false,
			'log_retention_days'  => 30,
			'failure_alert'       => false,
			'failure_alert_to'    => '',
			'track_opens'         => false,
			'track_clicks'        => false,
			'double_opt_in'       => true,
			'campaign_batch'      => 30,
			'confirm_email_id'    => 0,
			'pages_brand'         => false,
			'sync_users'          => false,
			'sync_roles'          => array(),
			'sync_list'           => 0,
			'pro_previews'        => true,
		) + array_fill_keys( self::TEXTS, '' );
	}

	/**
	 * All settings, with defaults filled in.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed Null when the key does not exist.
	 */
	public static function get( $key ) {
		$settings = self::all();
		return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
	}

	/**
	 * Saves the given keys and leaves the others as they are.
	 *
	 * @param array $input Raw input.
	 * @return array|WP_Error The saved settings.
	 */
	public static function update( array $input ) {
		$settings = self::all();

		foreach ( self::FLAGS as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$settings[ $key ] = (bool) $input[ $key ];
			}
		}

		foreach ( self::ADDRESSES as $key ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$address = trim( (string) $input[ $key ] );
			if ( '' !== $address && ! is_email( $address ) ) {
				return new WP_Error( 'smarto_email_bad_address', __( 'Enter a valid email address.', 'smarto-email' ), array( 'status' => 400 ) );
			}
			$settings[ $key ] = sanitize_email( $address );
		}

		if ( array_key_exists( 'from_name', $input ) ) {
			$settings['from_name'] = sanitize_text_field( (string) $input['from_name'] );
		}
		if ( array_key_exists( 'log_retention_days', $input ) ) {
			$settings['log_retention_days'] = min( 3650, absint( $input['log_retention_days'] ) );
		}
		if ( array_key_exists( 'campaign_batch', $input ) ) {
			$settings['campaign_batch'] = max( 1, min( 500, absint( $input['campaign_batch'] ) ) );
		}

		if ( array_key_exists( 'confirm_email_id', $input ) ) {
			$email = absint( $input['confirm_email_id'] );
			if ( $email && ! Emails::find( $email ) ) {
				return new WP_Error( 'smarto_email_not_found', __( 'This email does not exist anymore.', 'smarto-email' ), array( 'status' => 400 ) );
			}
			$settings['confirm_email_id'] = $email;
		}
		if ( array_key_exists( 'sync_roles', $input ) ) {
			$roles                  = array_map( 'sanitize_key', is_array( $input['sync_roles'] ) ? $input['sync_roles'] : array() );
			$settings['sync_roles'] = array_values( array_unique( array_filter( $roles, array( wp_roles(), 'is_role' ) ) ) );
		}
		if ( array_key_exists( 'sync_list', $input ) ) {
			$list = absint( $input['sync_list'] );
			if ( $list && ! Lists::existing( array( $list ) ) ) {
				return new WP_Error( 'smarto_email_not_found', __( 'This list does not exist anymore.', 'smarto-email' ), array( 'status' => 400 ) );
			}
			$settings['sync_list'] = $list;
		}
		foreach ( self::TEXTS as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$settings[ $key ] = mb_substr( sanitize_text_field( (string) $input[ $key ] ), 0, 300 );
			}
		}

		update_option( self::OPTION, $settings );
		return $settings;
	}
}
