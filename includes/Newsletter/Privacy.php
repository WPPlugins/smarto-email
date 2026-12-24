<?php
/**
 * Subscriber data in the personal data tools of WordPress.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WPSmarto\Email\Tracking\Optout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds subscribers to Tools > Export Personal Data and Tools > Erase Personal Data.
 */
class Privacy {

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
	}

	/**
	 * Registers the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function exporters( $exporters ) {
		$exporters['smarto-email'] = array(
			'exporter_friendly_name' => __( 'Smarto Email subscriber', 'smarto-email' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Registers the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function erasers( $erasers ) {
		$erasers['smarto-email'] = array(
			'eraser_friendly_name' => __( 'Smarto Email subscriber', 'smarto-email' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * What is stored about an address.
	 *
	 * @param string $email Email address.
	 * @return array
	 */
	public static function export( $email ) {
		$person = Subscribers::find_by_email( $email );
		$items  = array();
		if ( $person ) {
			$names = array();
			$lists = Lists::of_subscribers( array( $person['id'] ) );
			foreach ( Lists::all() as $list ) {
				if ( in_array( $list['id'], $lists[ $person['id'] ], true ) ) {
					$names[] = $list['name'];
				}
			}
			$rows = array(
				__( 'Email address', 'smarto-email' ) => $person['email'],
				__( 'First name', 'smarto-email' )    => $person['first_name'],
				__( 'Last name', 'smarto-email' )     => $person['last_name'],
				__( 'Status', 'smarto-email' )        => $person['status'],
				__( 'Signed up', 'smarto-email' )     => $person['created'],
				__( 'Confirmed', 'smarto-email' )     => $person['confirmed'],
				__( 'Unsubscribed', 'smarto-email' )  => $person['unsubscribed'],
				__( 'Lists', 'smarto-email' )         => implode( ', ', $names ),
			);
			$values = Fields::of( array( $person['id'] ) );
			foreach ( Fields::all() as $field ) {
				if ( isset( $values[ $person['id'] ][ $field['key'] ] ) ) {
					$rows[ $field['label'] ] = Fields::shown( $field['type'], $values[ $person['id'] ][ $field['key'] ] );
				}
			}
			$data = array();
			foreach ( $rows as $name => $value ) {
				if ( '' !== $value ) {
					$data[] = array(
						'name'  => $name,
						'value' => $value,
					);
				}
			}
			$items[] = array(
				'group_id'    => 'smarto-email-subscriber',
				'group_label' => __( 'Newsletter subscription', 'smarto-email' ),
				'item_id'     => 'smarto-email-subscriber-' . $person['id'],
				'data'        => $data,
			);
		}
		if ( Optout::has( $email ) ) {
			$items[] = array(
				'group_id'    => 'smarto-email-tracking',
				'group_label' => __( 'Email tracking', 'smarto-email' ),
				'item_id'     => 'smarto-email-tracking-' . md5( strtolower( trim( (string) $email ) ) ),
				'data'        => array(
					array(
						'name'  => __( 'Opens and clicks', 'smarto-email' ),
						'value' => __( 'Not counted for this address', 'smarto-email' ),
					),
				),
			);
		}
		return array(
			'data' => $items,
			'done' => true,
		);
	}

	/**
	 * Deletes what is stored about an address.
	 *
	 * @param string $email Email address.
	 * @return array
	 */
	public static function erase( $email ) {
		$person = Subscribers::find_by_email( $email );
		if ( $person ) {
			Subscribers::delete( $person['id'] );
		}
		$listed = Optout::remove( $email );
		return array(
			'items_removed'  => $person || $listed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
