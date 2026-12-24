<?php
/**
 * Tells an AI app what was wrong with a design it sent.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Abilities;

use WPSmarto\Email\Blocks\Registry;
use WPSmarto\Email\Document\Sanitizer;
use WPSmarto\Email\MergeTags\Registry as Tags;
use WPSmarto\Email\Renderer\Html_Renderer;
use WPSmarto\Email\Renderer\Size_Check;
use WPSmarto\Email\Renderer\Text_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sanitizer quietly drops or corrects what it does not accept, which is right for the builder.
 * An AI app needs to hear about it, so it can fix its design instead of guessing.
 */
class Check {

	const MAX_PROBLEMS = 40;

	/**
	 * Cleans a design and lists what was dropped or changed.
	 *
	 * @param mixed $raw Design as sent.
	 * @return array { document, problems }
	 */
	public static function clean( $raw ) {
		$problems = array();
		if ( ! is_array( $raw ) ) {
			return array(
				'document' => Sanitizer::sanitize( null ),
				'problems' => array( __( 'The design must be an object with settings and rows.', 'smarto-email' ) ),
			);
		}
		$document = Sanitizer::sanitize( $raw );
		$rows     = isset( $raw['rows'] ) && is_array( $raw['rows'] ) ? array_values( $raw['rows'] ) : array();

		if ( count( $rows ) !== count( $document['rows'] ) ) {
			$problems[] = __( 'Rows without columns were left out.', 'smarto-email' );
		}
		$settings = isset( $raw['settings'] ) && is_array( $raw['settings'] ) ? $raw['settings'] : array();
		foreach ( array( 'width', 'font' ) as $key ) {
			if ( isset( $settings[ $key ] ) && is_scalar( $settings[ $key ] ) && (string) $settings[ $key ] !== (string) $document['settings'][ $key ] ) {
				/* translators: 1: setting name, 2: value that was saved. */
				$problems[] = sprintf( __( 'settings.%1$s was changed to "%2$s" (allowed values are in design-guide).', 'smarto-email' ), $key, $document['settings'][ $key ] );
			}
		}
		if ( ! $document['rows'] ) {
			$problems[] = __( 'The design has no rows yet.', 'smarto-email' );
		}

		foreach ( $rows as $r => $row ) {
			$columns = is_array( $row ) && isset( $row['columns'] ) && is_array( $row['columns'] ) ? array_values( $row['columns'] ) : array();
			foreach ( $columns as $c => $column ) {
				$blocks = is_array( $column ) && isset( $column['blocks'] ) && is_array( $column['blocks'] ) ? array_values( $column['blocks'] ) : array();
				foreach ( $blocks as $b => $block ) {
					self::block( $block, sprintf( 'rows[%d].columns[%d].blocks[%d]', $r, $c, $b ), $problems );
				}
			}
		}

		return array(
			'document' => $document,
			'problems' => array_slice( array_values( array_unique( $problems ) ), 0, self::MAX_PROBLEMS ),
		);
	}

	/**
	 * Problems of one block: unknown type, unknown attributes and values that were corrected.
	 *
	 * @param mixed  $block    Block as sent.
	 * @param string $where    Path of the block.
	 * @param array  $problems Problems so far.
	 */
	private static function block( $block, $where, array &$problems ) {
		if ( ! is_array( $block ) || empty( $block['type'] ) || ! is_string( $block['type'] ) ) {
			/* translators: %s: place of the block in the design. */
			$problems[] = sprintf( __( '%s has no type and was left out.', 'smarto-email' ), $where );
			return;
		}
		$type = Registry::instance()->get( sanitize_key( $block['type'] ) );
		if ( ! $type ) {
			/* translators: 1: place of the block, 2: block type. */
			$problems[] = sprintf( __( '%1$s: there is no block "%2$s" on this site, so it is never sent. Use a type from design-guide.', 'smarto-email' ), $where, $block['type'] );
			return;
		}

		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$known = $type->attributes();
		$clean = $type->sanitize( $attrs );
		foreach ( $attrs as $key => $value ) {
			if ( ! isset( $known[ $key ] ) ) {
				/* translators: 1: place of the block, 2: attribute name, 3: block type. */
				$problems[] = sprintf( __( '%1$s: "%2$s" is not an attribute of %3$s and was left out.', 'smarto-email' ), $where, $key, $type->name() );
				continue;
			}
			if ( is_scalar( $value ) && is_scalar( $clean[ $key ] ) && (string) $value !== (string) $clean[ $key ] && ! is_bool( $clean[ $key ] ) ) {
				/* translators: 1: place of the block, 2: attribute name, 3: value that was saved. */
				$problems[] = sprintf( __( '%1$s: "%2$s" was changed to "%3$s" (allowed values are in design-guide).', 'smarto-email' ), $where, $key, wp_strip_all_tags( (string) $clean[ $key ] ) );
			}
		}
	}

	/**
	 * The email as it would be sent to the person looking, with its size and the merge tags this site does not know.
	 *
	 * @param array  $document Clean design.
	 * @param string $subject  Subject line.
	 * @param bool   $html     Whether to return the HTML too.
	 * @return array
	 */
	public static function preview( array $document, $subject, $html = false ) {
		$data     = apply_filters( 'smarto_email_preview_data', array( 'user' => wp_get_current_user() ) );
		$data     = is_array( $data ) ? $data : array();
		$args     = array(
			'subject' => (string) $subject,
			'data'    => $data,
			'preview' => true,
		);
		$rendered = Html_Renderer::render( $document, $args );
		$size     = Size_Check::measure( $rendered );
		$result   = array(
			'size_kb'      => number_format( $size['bytes'] / 1024, 1, '.', '' ),
			'limit_kb'     => (int) floor( $size['limit'] / 1024 ),
			'too_large'    => $size['over'],
			'text'         => Text_Renderer::render( $document, $args ),
			'unknown_tags' => self::unknown_tags( wp_json_encode( $document ) . ' ' . $subject ),
		);
		if ( $html ) {
			$result['html'] = $rendered;
		}
		return $result;
	}

	/**
	 * Merge tags that no part of the site fills.
	 *
	 * @param string $text Text to look in.
	 * @return string[]
	 */
	private static function unknown_tags( $text ) {
		preg_match_all( '/\{\{\s*([a-z0-9_]+)/', (string) $text, $matches );
		$unknown = array();
		foreach ( array_unique( $matches[1] ) as $tag ) {
			if ( ! Tags::instance()->has( $tag ) ) {
				$unknown[] = $tag;
			}
		}
		return $unknown;
	}
}
