<?php
/**
 * Replaces merge tags with their values.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\MergeTags;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles {{tag}} and {{tag|fallback}}. The fallback is used when the tag has no value.
 */
class Resolver {

	const HTML = 'html';
	const RAW  = 'raw';

	const PATTERN = '/\{\{\s*([a-z0-9_]+)\s*(?:\|([^{}]*))?\}\}/';

	/**
	 * Send data handed to the tag callbacks.
	 *
	 * @var array
	 */
	private $data;

	/**
	 * Whether tags nobody registered stay visible (true while previewing, so typos are easy to spot).
	 *
	 * @var bool
	 */
	private $keep_unknown;

	/**
	 * Whether every tag stays as written, for a design that another tool will fill in.
	 *
	 * @var bool
	 */
	private $keep_all;

	/**
	 * Color for web addresses that become links inside a value.
	 *
	 * @var string
	 */
	private $link_color = '';

	/**
	 * Sets the color for links made from web addresses inside a value.
	 *
	 * @param string $color Hex color.
	 */
	public function set_link_color( $color ) {
		$this->link_color = (string) $color;
	}

	/**
	 * A value with line breaks as HTML: escaped, addresses turned into links, breaks kept.
	 *
	 * @param string $value Plain text.
	 * @return string
	 */
	private function rich( $value ) {
		$html = make_clickable( esc_html( $value ) );
		if ( '' !== $this->link_color ) {
			$html = str_replace( '<a href=', '<a style="color:' . esc_attr( $this->link_color ) . ';text-decoration:underline;" href=', $html );
		}
		return nl2br( $html );
	}

	/**
	 * Constructor.
	 *
	 * @param array $data         Send data, for example array( 'user' => WP_User ).
	 * @param bool  $keep_unknown Leave unknown tags in the text.
	 * @param bool  $keep_all     Leave every tag in the text.
	 */
	public function __construct( array $data = array(), $keep_unknown = false, $keep_all = false ) {
		$this->data         = $data;
		$this->keep_unknown = (bool) $keep_unknown;
		$this->keep_all     = (bool) $keep_all;
	}

	/**
	 * Replaces the tags in a text.
	 *
	 * @param string    $text         Text with tags.
	 * @param string    $mode         HTML escapes the values, RAW leaves them as plain text.
	 * @param bool|null $keep_unknown Overrides the setting from the constructor.
	 * @return string
	 */
	public function resolve( $text, $mode = self::HTML, $keep_unknown = null ) {
		$text = (string) $text;
		if ( $this->keep_all || false === strpos( $text, '{{' ) ) {
			return $text;
		}
		$registry = Registry::instance();
		$keep     = null === $keep_unknown ? $this->keep_unknown : (bool) $keep_unknown;
		$data     = $this->data;

		return preg_replace_callback(
			self::PATTERN,
			function ( $match ) use ( $registry, $keep, $data, $mode ) {
				$fallback = isset( $match[2] ) ? trim( html_entity_decode( $match[2], ENT_QUOTES, 'UTF-8' ) ) : '';

				if ( ! $registry->has( $match[1] ) ) {
					if ( $keep ) {
						return $match[0];
					}
					$value = $fallback;
				} else {
					$value = $registry->value( $match[1], $data );
					if ( '' === $value ) {
						$value = $fallback;
					} elseif ( self::HTML === $mode && $registry->is_multiline( $match[1] ) ) {
						return $this->rich( $value );
					}
				}
				return self::HTML === $mode ? esc_html( $value ) : $value;
			},
			$text
		);
	}
}
