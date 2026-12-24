<?php
/**
 * Merge tags of the newsletter.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WPSmarto\Email\MergeTags\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The unsubscribe link, the confirmation link and one tag for each custom field of the subscribers.
 * In a preview or a test the links lead to their pages without changing anyone, and the fields show a sample.
 */
class Tags {

	const FIELD = 'field_';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'smarto_email_register_merge_tags', array( __CLASS__, 'register' ) );
		add_filter( 'smarto_email_preview_data', array( __CLASS__, 'preview_data' ) );
	}

	/**
	 * Registers the tags.
	 *
	 * @param Registry $registry Merge tag registry.
	 */
	public static function register( Registry $registry ) {
		$registry->register(
			'unsubscribe_url',
			__( 'Unsubscribe link', 'smarto-email' ),
			__( 'Newsletter', 'smarto-email' ),
			static function ( $data ) {
				return isset( $data['unsubscribe_url'] ) ? (string) $data['unsubscribe_url'] : '';
			}
		);
		$registry->register(
			Confirmation::TAG,
			__( 'Confirmation link', 'smarto-email' ),
			__( 'Newsletter', 'smarto-email' ),
			static function ( $data ) {
				return isset( $data[ Confirmation::TAG ] ) ? (string) $data[ Confirmation::TAG ] : '';
			}
		);
		foreach ( Fields::all() as $field ) {
			$registry->register(
				self::FIELD . $field['key'],
				$field['label'],
				__( 'Subscriber fields', 'smarto-email' ),
				static function ( $data ) use ( $field ) {
					if ( isset( $data['subscriber_fields'][ $field['key'] ] ) ) {
						return Fields::shown( $field['type'], (string) $data['subscriber_fields'][ $field['key'] ] );
					}
					$values = isset( $data['subscriber']['id'] ) ? Fields::of_one( $data['subscriber']['id'] ) : array();
					return isset( $values[ $field['key'] ] ) ? Fields::shown( $field['type'], $values[ $field['key'] ] ) : '';
				}
			);
		}
	}

	/**
	 * Gives previews and tests links that belong to nobody.
	 *
	 * @param array $data Send data.
	 * @return array
	 */
	public static function preview_data( $data ) {
		$data = is_array( $data ) ? $data : array();
		if ( empty( $data['unsubscribe_url'] ) ) {
			$data['unsubscribe_url'] = add_query_arg( Subscription::UNSUBSCRIBE_ARG, 'preview', home_url( '/' ) );
		}
		if ( empty( $data[ Confirmation::TAG ] ) ) {
			$data[ Confirmation::TAG ] = add_query_arg( Subscription::CONFIRM_ARG, 'preview', home_url( '/' ) );
		}
		if ( empty( $data['subscriber_fields'] ) && empty( $data['subscriber'] ) ) {
			$samples = array(
				'text'   => __( 'Sample text', 'smarto-email' ),
				'number' => '42',
				'date'   => wp_date( 'Y-m-d' ),
			);
			foreach ( Fields::all() as $field ) {
				$data['subscriber_fields'][ $field['key'] ] = $samples[ $field['type'] ];
			}
		}
		return $data;
	}
}
