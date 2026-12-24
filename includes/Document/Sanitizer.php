<?php
/**
 * Cleans a document before it is saved or rendered.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Document;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Blocks\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rebuilds the document from known keys only. Anything unknown is dropped, so no markup or code can ride along.
 * A block of a plugin that is not active is kept with plain values, and is never sent.
 */
class Sanitizer {

	/**
	 * Returns a clean document.
	 *
	 * @param mixed $document Raw document.
	 * @return array
	 */
	public static function sanitize( $document ) {
		if ( ! is_array( $document ) ) {
			return Schema::blank();
		}
		$document = Migrator::migrate( $document );

		$rows = array();
		if ( isset( $document['rows'] ) && is_array( $document['rows'] ) ) {
			foreach ( $document['rows'] as $row ) {
				$clean = self::row( $row );
				if ( $clean ) {
					$rows[] = $clean;
				}
			}
		}

		return array(
			'schema_version' => Schema::VERSION,
			'settings'       => self::settings( isset( $document['settings'] ) ? $document['settings'] : array() ),
			'rows'           => $rows,
		);
	}

	/**
	 * Email settings.
	 *
	 * @param mixed $input Raw settings.
	 * @return array
	 */
	private static function settings( $input ) {
		$defaults = Schema::settings();
		$input    = is_array( $input ) ? $input : array();

		$colors     = $defaults['colors'];
		$raw_colors = isset( $input['colors'] ) && is_array( $input['colors'] ) ? $input['colors'] : array();
		foreach ( $colors as $key => $default ) {
			$value = isset( $raw_colors[ $key ] ) ? sanitize_hex_color( $raw_colors[ $key ] ) : '';
			if ( $value ) {
				$colors[ $key ] = $value;
			}
		}

		$dark     = isset( $input['dark'] ) && is_array( $input['dark'] ) ? $input['dark'] : array();
		$night    = $defaults['dark']['colors'];
		$raw_dark = isset( $dark['colors'] ) && is_array( $dark['colors'] ) ? $dark['colors'] : array();
		foreach ( $night as $key => $default ) {
			$value = isset( $raw_dark[ $key ] ) ? sanitize_hex_color( $raw_dark[ $key ] ) : '';
			if ( $value ) {
				$night[ $key ] = $value;
			}
		}

		$font = isset( $input['font'] ) ? (string) $input['font'] : '';

		return array(
			'width'     => self::int( isset( $input['width'] ) ? $input['width'] : $defaults['width'], Schema::MIN_WIDTH, Schema::MAX_WIDTH ),
			'font'      => in_array( $font, Schema::FONTS, true ) ? $font : $defaults['font'],
			'look'      => isset( $input['look'] ) ? sanitize_key( $input['look'] ) : $defaults['look'],
			'preheader' => isset( $input['preheader'] ) ? sanitize_text_field( $input['preheader'] ) : '',
			'sender'    => self::sender( isset( $input['sender'] ) ? $input['sender'] : array() ),
			'tracking'  => isset( $input['tracking'] ) && 'off' === $input['tracking'] ? 'off' : 'on',
			'colors'    => $colors,
			'dark'      => array(
				'on'     => ! empty( $dark['on'] ),
				'colors' => $night,
			),
		);
	}

	/**
	 * The sender of this email. Empty values mean the sender of the site.
	 *
	 * @param mixed $input Raw sender.
	 * @return array
	 */
	private static function sender( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$sender = array(
			'name'     => isset( $input['name'] ) ? trim( sanitize_text_field( str_replace( array( '<', '>', '"' ), '', (string) $input['name'] ) ) ) : '',
			'email'    => '',
			'reply_to' => '',
		);
		foreach ( array( 'email', 'reply_to' ) as $key ) {
			$address = isset( $input[ $key ] ) ? sanitize_email( (string) $input[ $key ] ) : '';
			if ( is_email( $address ) ) {
				$sender[ $key ] = $address;
			}
		}
		return $sender;
	}

	/**
	 * One row.
	 *
	 * @param mixed $input Raw row.
	 * @return array|null
	 */
	private static function row( $input ) {
		if ( ! is_array( $input ) || empty( $input['columns'] ) || ! is_array( $input['columns'] ) ) {
			return null;
		}
		$defaults = Schema::row();
		$tone     = isset( $input['tone'] ) ? (string) $input['tone'] : '';

		$columns = array();
		foreach ( array_slice( $input['columns'], 0, Schema::MAX_COLUMNS ) as $column ) {
			if ( is_array( $column ) ) {
				$columns[] = self::column( $column );
			}
		}
		if ( ! $columns ) {
			return null;
		}

		$total = array_sum( wp_list_pluck( $columns, 'width' ) );
		if ( 100 !== $total ) {
			$even = (int) floor( 100 / count( $columns ) );
			foreach ( $columns as $i => $column ) {
				$columns[ $i ]['width'] = $even;
			}
			$columns[0]['width'] += 100 - $even * count( $columns );
		}

		return array(
			'id'        => self::id( isset( $input['id'] ) ? $input['id'] : '', 'r' ),
			'tone'      => in_array( $tone, Schema::TONES, true ) ? $tone : $defaults['tone'],
			'bg'        => self::color( isset( $input['bg'] ) ? $input['bg'] : '' ),
			'color'     => self::color( isset( $input['color'] ) ? $input['color'] : '' ),
			'padding_y' => self::int( isset( $input['padding_y'] ) ? $input['padding_y'] : $defaults['padding_y'], 0, 96 ),
			'padding_x' => self::int( isset( $input['padding_x'] ) ? $input['padding_x'] : $defaults['padding_x'], 0, 96 ),
			'stack'          => ! isset( $input['stack'] ) || (bool) $input['stack'],
			'hide'           => self::hide( isset( $input['hide'] ) ? $input['hide'] : '' ),
			'mobile_padding' => self::int( isset( $input['mobile_padding'] ) ? $input['mobile_padding'] : -1, -1, 96 ),
			'condition'      => Condition::sanitize( isset( $input['condition'] ) ? $input['condition'] : null ),
			'columns'        => $columns,
		);
	}

	/**
	 * One column.
	 *
	 * @param array $input Raw column.
	 * @return array
	 */
	private static function column( array $input ) {
		$blocks = array();

		if ( isset( $input['blocks'] ) && is_array( $input['blocks'] ) ) {
			foreach ( $input['blocks'] as $block ) {
				$clean = self::block( $block );
				if ( $clean ) {
					$blocks[] = $clean;
				}
			}
		}

		return array(
			'id'     => self::id( isset( $input['id'] ) ? $input['id'] : '', 'c' ),
			'width'  => self::int( isset( $input['width'] ) ? $input['width'] : 100, 10, 100 ),
			'blocks' => $blocks,
		);
	}

	/**
	 * One block.
	 *
	 * @param mixed $input Raw block.
	 * @return array|null
	 */
	private static function block( $input ) {
		if ( ! is_array( $input ) || empty( $input['type'] ) || ! is_string( $input['type'] ) ) {
			return null;
		}
		$name = sanitize_key( $input['type'] );
		if ( '' === $name || strlen( $name ) > 40 ) {
			return null;
		}
		$type  = Registry::instance()->get( $name );
		$size  = isset( $input['mobile_size'] ) ? (int) $input['mobile_size'] : 0;
		$attrs = isset( $input['attrs'] ) && is_array( $input['attrs'] ) ? $input['attrs'] : array();

		return array(
			'id'          => self::id( isset( $input['id'] ) ? $input['id'] : '', 'b' ),
			'type'        => $type ? $type->name() : $name,
			'hide'        => self::hide( isset( $input['hide'] ) ? $input['hide'] : '' ),
			'mobile_size' => $size > 0 ? self::int( $size, 10, 40 ) : 0,
			'condition'   => Condition::sanitize( isset( $input['condition'] ) ? $input['condition'] : null ),
			'attrs'       => $type ? $type->sanitize( $attrs ) : self::kept( $attrs ),
		);
	}

	/**
	 * The values of a block whose plugin is not active right now, such as an order block while the store plugin is off.
	 * The block is not sent, but it stays in the email and works again once its plugin is back.
	 *
	 * @param array $values Raw values.
	 * @param int   $depth  Optional. How deep the list is.
	 * @return array
	 */
	private static function kept( array $values, $depth = 0 ) {
		$clean = array();
		foreach ( array_slice( $values, 0, 60, true ) as $key => $value ) {
			$key = is_int( $key ) ? $key : sanitize_key( $key );
			if ( '' === $key ) {
				continue;
			}
			if ( is_array( $value ) ) {
				if ( $depth < 3 ) {
					$clean[ $key ] = self::kept( $value, $depth + 1 );
				}
			} elseif ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
				$clean[ $key ] = $value;
			} elseif ( is_string( $value ) ) {
				$value         = wp_check_invalid_utf8( $value );
				$clean[ $key ] = false === strpos( $value, '<' ) ? $value : wp_kses( $value, Base_Block::allowed_html() );
			}
		}
		return $clean;
	}

	/**
	 * A clean row or block on its own, for saved items.
	 *
	 * @param string $kind row or block.
	 * @param mixed  $data Raw row or block.
	 * @return array|null
	 */
	public static function part( $kind, $data ) {
		if ( 'row' === $kind ) {
			return self::row( $data );
		}
		$block = self::block( $data );
		return $block && Registry::instance()->get( $block['type'] ) ? $block : null;
	}

	/**
	 * Where a row or block is left out: on phones, on wide screens, or nowhere.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function hide( $value ) {
		return is_string( $value ) && in_array( $value, Schema::HIDE, true ) ? $value : '';
	}

	/**
	 * Keeps a valid id or makes a new one.
	 *
	 * @param mixed  $value  Raw id.
	 * @param string $prefix Prefix for a new id.
	 * @return string
	 */
	private static function id( $value, $prefix ) {
		$value = is_string( $value ) ? sanitize_key( $value ) : '';
		if ( '' !== $value && strlen( $value ) <= 24 ) {
			return $value;
		}
		return $prefix . substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 10 );
	}

	/**
	 * Hex color or empty string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function color( $value ) {
		$color = is_string( $value ) ? sanitize_hex_color( $value ) : '';
		return $color ? $color : '';
	}

	/**
	 * Integer inside a range.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $min   Lowest value.
	 * @param int   $max   Highest value.
	 * @return int
	 */
	public static function int( $value, $min, $max ) {
		return max( $min, min( $max, (int) $value ) );
	}
}
