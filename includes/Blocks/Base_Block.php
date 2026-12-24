<?php
/**
 * Parent of every block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks;

use WPSmarto\Email\Document\Sanitizer;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A block is a folder with email-block.json (what it stores) and Block.php (how it renders).
 * The attribute list in email-block.json drives both the sanitizer here and the editor.
 */
abstract class Base_Block {

	/**
	 * Contents of email-block.json.
	 *
	 * @var array
	 */
	protected $meta;

	/**
	 * Tags allowed in rich text attributes.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		return array(
			'a'      => array(
				'href'  => true,
				'title' => true,
			),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'u'      => array(),
			's'      => array(),
			'br'     => array(),
		);
	}

	/**
	 * Constructor.
	 *
	 * @param array $meta Contents of email-block.json.
	 */
	public function __construct( array $meta ) {
		$this->meta = $meta;
	}

	/**
	 * Block name, for example "heading".
	 *
	 * @return string
	 */
	public function name() {
		return (string) $this->meta['name'];
	}

	/**
	 * Name shown in the builder.
	 *
	 * @return string
	 */
	public function title() {
		return isset( $this->meta['title'] ) ? (string) $this->meta['title'] : $this->name();
	}

	/**
	 * Attribute definitions.
	 *
	 * @return array
	 */
	public function attributes() {
		return isset( $this->meta['attributes'] ) && is_array( $this->meta['attributes'] ) ? $this->meta['attributes'] : array();
	}

	/**
	 * Default attribute values.
	 *
	 * @return array
	 */
	public function defaults() {
		$defaults = array();
		foreach ( $this->attributes() as $key => $definition ) {
			$defaults[ $key ] = isset( $definition['default'] ) ? $definition['default'] : '';
		}
		return $defaults;
	}

	/**
	 * Keeps known attributes only, each cleaned by its type.
	 *
	 * @param array $attrs Raw attributes.
	 * @return array
	 */
	public function sanitize( array $attrs ) {
		return self::clean( $this->attributes(), $attrs );
	}

	/**
	 * Cleans values by a list of definitions.
	 *
	 * @param array $definitions Attribute definitions.
	 * @param array $values      Raw values.
	 * @return array
	 */
	private static function clean( array $definitions, array $values ) {
		$clean = array();
		foreach ( $definitions as $key => $definition ) {
			$default       = isset( $definition['default'] ) ? $definition['default'] : '';
			$clean[ $key ] = self::clean_value( $definition, array_key_exists( $key, $values ) ? $values[ $key ] : $default, $default );
		}
		return $clean;
	}

	/**
	 * Cleans one value by its definition.
	 *
	 * @param array $definition Attribute definition.
	 * @param mixed $value      Raw value.
	 * @param mixed $fallback   Default value.
	 * @return mixed
	 */
	private static function clean_value( array $definition, $value, $fallback ) {
		$type = isset( $definition['type'] ) ? $definition['type'] : 'string';

		switch ( $type ) {
			case 'html':
				return is_string( $value ) ? wp_kses( $value, self::allowed_html() ) : '';
			case 'url':
				return self::sanitize_url( $value );
			case 'int':
				return Sanitizer::int(
					$value,
					isset( $definition['min'] ) ? (int) $definition['min'] : 0,
					isset( $definition['max'] ) ? (int) $definition['max'] : 1000
				);
			case 'color':
				return Sanitizer::color( $value );
			case 'enum':
				$options = isset( $definition['options'] ) && is_array( $definition['options'] ) ? $definition['options'] : array();
				return in_array( $value, $options, true ) ? $value : $fallback;
			case 'ids':
				$ids = array_values( array_unique( array_filter( array_map( 'absint', is_array( $value ) ? $value : array() ) ) ) );
				return array_slice( $ids, 0, isset( $definition['max'] ) ? (int) $definition['max'] : 20 );
			case 'bool':
				return (bool) $value;
			case 'text':
				return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
			case 'date':
				return is_string( $value ) && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) ? $value : '';
			case 'items':
				$fields = isset( $definition['fields'] ) && is_array( $definition['fields'] ) ? $definition['fields'] : array();
				$max    = isset( $definition['max'] ) ? (int) $definition['max'] : 20;
				$items  = array();
				foreach ( array_slice( is_array( $value ) ? array_values( $value ) : array(), 0, $max ) as $item ) {
					if ( is_array( $item ) ) {
						$items[] = self::clean( $fields, $item );
					}
				}
				return $items;
		}
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}

	/**
	 * A link may be a real URL or a merge tag such as {{site_url}}, which is resolved and escaped when the email is rendered.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_url( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = trim( $value );
		if ( false !== strpos( $value, '{{' ) ) {
			return sanitize_text_field( $value );
		}
		return esc_url_raw( $value );
	}

	/**
	 * Wraps block markup in its table row with the block spacing.
	 *
	 * @param string $inner Block markup, already escaped.
	 * @param array  $attrs Block attributes.
	 * @param string $align left, center or right.
	 * @return string
	 */
	protected function wrap( $inner, array $attrs, $align = 'left' ) {
		$top    = isset( $attrs['padding_top'] ) ? (int) $attrs['padding_top'] : 0;
		$bottom = isset( $attrs['padding_bottom'] ) ? (int) $attrs['padding_bottom'] : 0;
		$align  = in_array( $align, array( 'left', 'center', 'right' ), true ) ? $align : 'left';

		return '<tr><td align="' . esc_attr( $align ) . '" style="padding:' . $top . 'px 0 ' . $bottom . 'px 0;text-align:' . esc_attr( $align ) . ';">' . $inner . '</td></tr>';
	}

	/**
	 * Gives links inside rich text an inline color and resolves merge tags used as addresses.
	 *
	 * @param string  $html  Rich text, already filtered.
	 * @param Context $ctx   Render context.
	 * @param string  $color Link color.
	 * @return string
	 */
	protected function links( $html, Context $ctx, $color ) {
		$html = wp_kses( $html, self::allowed_html() );
		return preg_replace_callback(
			'/<a\s[^>]*?href=("|\')(.*?)\1[^>]*>/i',
			static function ( $match ) use ( $ctx, $color ) {
				$url = $ctx->url( html_entity_decode( $match[2], ENT_QUOTES, 'UTF-8' ) );
				return '<a href="' . $url . '" style="color:' . esc_attr( $color ) . ';text-decoration:underline;">';
			},
			$html
		);
	}

	/**
	 * Rich text as plain text, links kept as "label (address)".
	 *
	 * @param string $html Rich text.
	 * @return string
	 */
	protected function plain( $html ) {
		$html = preg_replace( '/<br\s*\/?>/i', "\n", (string) $html );
		$html = preg_replace_callback(
			'/<a\s[^>]*?href=("|\')(.*?)\1[^>]*>(.*?)<\/a>/is',
			static function ( $match ) {
				$label = trim( wp_strip_all_tags( $match[3] ) );
				$url   = html_entity_decode( $match[2], ENT_QUOTES, 'UTF-8' );
				return '' === $label || $label === $url ? $url : $label . ' (' . $url . ')';
			},
			$html
		);
		return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * A button built from a table cell, so it keeps its shape in every mail app.
	 *
	 * @param string  $label Button text.
	 * @param string  $url   Address, already escaped.
	 * @param Context $ctx   Render context.
	 * @param array   $args  Optional. bg, color, radius, full (bool), align.
	 * @return string
	 */
	protected function button( $label, $url, Context $ctx, array $args = array() ) {
		$bg     = ! empty( $args['bg'] ) ? $args['bg'] : $ctx->button_bg();
		$color  = ! empty( $args['color'] ) ? $args['color'] : $ctx->button_color();
		$radius = isset( $args['radius'] ) ? (int) $args['radius'] : 6;
		$full   = ! empty( $args['full'] );
		$align  = isset( $args['align'] ) ? $args['align'] : 'left';

		$cell = 'border-radius:' . $radius . 'px;background-color:' . $bg . ';text-align:center;mso-padding-alt:13px 26px;';
		$link = 'display:' . ( $full ? 'block' : 'inline-block' ) . ';padding:13px 26px;font-family:' . $ctx->font() . ';font-size:15px;line-height:20px;font-weight:600;color:' . $color . ';text-decoration:none;border-radius:' . $radius . 'px;mso-padding-alt:0;';

		$out  = '<table role="presentation" cellpadding="0" cellspacing="0" border="0"' . ( $full ? ' width="100%"' : '' ) . ' align="' . esc_attr( $align ) . '" style="border-collapse:separate;' . ( 'center' === $align ? 'margin:0 auto;' : '' ) . '">';
		$out .= '<tr><td bgcolor="' . esc_attr( $bg ) . '" style="' . esc_attr( $cell ) . '">';
		$out .= '<a href="' . $url . '" style="' . esc_attr( $link ) . '">' . esc_html( $label ) . '</a>';
		return $out . '</td></tr></table>';
	}

	/**
	 * Inline style of a line of text.
	 *
	 * @param Context $ctx    Render context.
	 * @param int     $size   Font size.
	 * @param string  $color  Optional. Text color, the color of the row when empty.
	 * @param string  $extra  Optional. More declarations.
	 * @param float   $height Optional. Line height factor.
	 * @return string Escaped for an attribute.
	 */
	protected function style( Context $ctx, $size, $color = '', $extra = '', $height = 1.5 ) {
		return esc_attr( 'margin:0;font-family:' . $ctx->font() . ';font-size:' . (int) $size . 'px;line-height:' . (int) round( $size * $height ) . 'px;color:' . ( $color ? $color : $ctx->text_color() ) . ';' . $extra );
	}

	/**
	 * Whether a color is light, to pick what shows well on top of it.
	 *
	 * @param string $hex Hex color.
	 * @return bool
	 */
	public static function is_light( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return true;
		}
		return ( 299 * hexdec( substr( $hex, 0, 2 ) ) + 587 * hexdec( substr( $hex, 2, 2 ) ) + 114 * hexdec( substr( $hex, 4, 2 ) ) ) / 1000 > 150;
	}

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	abstract public function render( array $attrs, Context $ctx );

	/**
	 * Plain text for the text part of the email.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return string
	 */
	public function render_text( array $attrs, $ctx = null ) {
		unset( $attrs, $ctx );
		return '';
	}
}
