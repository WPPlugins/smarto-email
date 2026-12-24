<?php
/**
 * Saved rows and blocks.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Saved;

use WP_Error;
use WPSmarto\Email\Document\Sanitizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rows and blocks kept for use in other emails. They live in one option that is not loaded on every page.
 */
class Store {

	const OPTION = 'smarto_email_saved';
	const MAX    = 100;
	const KINDS  = array( 'row', 'block' );

	/**
	 * All saved items, newest first.
	 *
	 * @return array Each: id, kind, title, data, created.
	 */
	public static function all() {
		$items = get_option( self::OPTION, array() );
		return is_array( $items ) ? array_values( $items ) : array();
	}

	/**
	 * Saves a row or a block.
	 *
	 * @param string $kind  row or block.
	 * @param string $title Name.
	 * @param mixed  $data  Raw row or block.
	 * @return array|WP_Error The saved item.
	 */
	public static function add( $kind, $title, $data ) {
		$kind  = in_array( $kind, self::KINDS, true ) ? $kind : '';
		$clean = '' !== $kind ? Sanitizer::part( $kind, $data ) : null;
		if ( ! $clean ) {
			return new WP_Error( 'smarto_email_bad_saved', __( 'That could not be saved.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		$items = self::all();
		if ( count( $items ) >= self::MAX ) {
			return new WP_Error(
				'smarto_email_saved_full',
				/* translators: %d: number of saved rows and blocks. */
				sprintf( __( 'You have %d saved rows and blocks. Delete one to save another.', 'smarto-email' ), self::MAX ),
				array( 'status' => 400 )
			);
		}

		$title = sanitize_text_field( (string) $title );
		$item  = array(
			'id'      => substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 12 ),
			'kind'    => $kind,
			'title'   => '' !== $title ? $title : ( 'row' === $kind ? __( 'Saved row', 'smarto-email' ) : __( 'Saved block', 'smarto-email' ) ),
			'data'    => $clean,
			'created' => gmdate( 'Y-m-d\TH:i:s\Z' ),
		);
		array_unshift( $items, $item );
		self::write( $items );
		return $item;
	}

	/**
	 * Renames a saved item.
	 *
	 * @param string $id    Item id.
	 * @param string $title New name.
	 * @return array|WP_Error The item.
	 */
	public static function rename( $id, $title ) {
		$title = sanitize_text_field( (string) $title );
		$items = self::all();
		foreach ( $items as $at => $item ) {
			if ( $item['id'] === $id ) {
				if ( '' !== $title ) {
					$items[ $at ]['title'] = $title;
					self::write( $items );
				}
				return $items[ $at ];
			}
		}
		return self::not_found();
	}

	/**
	 * Deletes a saved item.
	 *
	 * @param string $id Item id.
	 * @return true|WP_Error
	 */
	public static function delete( $id ) {
		$items = self::all();
		foreach ( $items as $at => $item ) {
			if ( $item['id'] === $id ) {
				unset( $items[ $at ] );
				self::write( $items );
				return true;
			}
		}
		return self::not_found();
	}

	/**
	 * Writes the list.
	 *
	 * @param array $items Saved items.
	 */
	private static function write( array $items ) {
		update_option( self::OPTION, array_values( $items ), false );
	}

	/**
	 * The "no such item" error.
	 *
	 * @return WP_Error
	 */
	private static function not_found() {
		return new WP_Error( 'smarto_email_saved_gone', __( 'That saved item no longer exists.', 'smarto-email' ), array( 'status' => 404 ) );
	}
}
