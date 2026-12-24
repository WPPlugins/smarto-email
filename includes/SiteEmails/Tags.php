<?php
/**
 * Merge tags of the site emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\SiteEmails;

use WPSmarto\Email\MergeTags\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the tags each site email declares. Their values come from the "vars" entry of the send data,
 * which Takeover fills in when WordPress sends the email.
 */
class Tags {

	/**
	 * Registers the tags.
	 *
	 * @param Registry $registry Merge tag registry.
	 */
	public static function register( Registry $registry ) {
		$group = __( 'This email', 'smarto-email' );
		$tags  = array();

		foreach ( Types::all() as $key => $type ) {
			$multiline = isset( $type['multiline'] ) ? (array) $type['multiline'] : array();
			foreach ( isset( $type['tags'] ) ? (array) $type['tags'] : array() as $tag => $label ) {
				if ( ! isset( $tags[ $tag ] ) ) {
					$tags[ $tag ] = array(
						'label'     => $label,
						'scope'     => array(),
						'multiline' => false,
					);
				}
				$tags[ $tag ]['scope'][] = $key;
				if ( in_array( $tag, $multiline, true ) ) {
					$tags[ $tag ]['multiline'] = true;
				}
			}
		}

		foreach ( $tags as $tag => $definition ) {
			$registry->register(
				$tag,
				$definition['label'],
				$group,
				static function ( $data ) use ( $tag ) {
					return isset( $data['vars'][ $tag ] ) && is_scalar( $data['vars'][ $tag ] ) ? (string) $data['vars'][ $tag ] : '';
				},
				array(
					'scope'     => $definition['scope'],
					'multiline' => $definition['multiline'],
				)
			);
		}
	}

	/**
	 * Adds sample values to the data of a preview or test send, so the tags show something.
	 *
	 * @param array $data Send data.
	 * @return array
	 */
	public static function preview_data( $data ) {
		$data         = is_array( $data ) ? $data : array();
		$vars         = isset( $data['vars'] ) && is_array( $data['vars'] ) ? $data['vars'] : array();
		$data['vars'] = $vars + Types::samples();
		return $data;
	}
}
