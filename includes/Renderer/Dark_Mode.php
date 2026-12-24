<?php
/**
 * Dark mode colors of an email.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives every part that uses a color of the email a class, and adds the rules that swap
 * those colors where the mail app shows emails dark. Colors chosen by hand stay as they are.
 */
class Dark_Mode {

	const FILLS = array( 'surface', 'tint', 'page', 'accent', 'on_accent' );
	const INKS  = array( 'text', 'accent', 'on_accent' );

	/**
	 * Whether the email has dark colors.
	 *
	 * @param array $settings Email settings.
	 * @return bool
	 */
	public static function on( array $settings ) {
		return ! empty( $settings['dark']['on'] );
	}

	/**
	 * Tags for the head.
	 *
	 * @return string
	 */
	public static function meta() {
		return '<meta name="color-scheme" content="light dark">' . "\n" . '<meta name="supported-color-schemes" content="light dark">' . "\n";
	}

	/**
	 * The rules that swap the colors.
	 *
	 * @param array $settings Email settings.
	 * @param bool  $force    Show the dark colors always, for the preview.
	 * @return string
	 */
	public static function css( array $settings, $force = false ) {
		$colors = $settings['dark']['colors'];
		$rules  = array();
		foreach ( self::FILLS as $role ) {
			$rules[ '.se-dk-bg-' . $role ] = 'background-color:' . $colors[ $role ] . '!important;';
		}
		foreach ( self::INKS as $role ) {
			$rules[ '.se-dk-c-' . $role ] = 'color:' . $colors[ $role ] . '!important;';
		}
		$rules['.se-dk-b-line'] = 'border-color:' . $colors['line'] . '!important;';

		$plain = '';
		$other = '';
		foreach ( $rules as $selector => $rule ) {
			$plain .= $selector . '{' . $rule . '}';
			$other .= '[data-ogsc] ' . $selector . ',[data-ogsb] ' . $selector . '{' . $rule . '}';
		}
		if ( $force ) {
			return $plain;
		}
		return ':root{color-scheme:light dark;supported-color-schemes:light dark;}@media (prefers-color-scheme:dark){' . $plain . '}' . $other;
	}

	/**
	 * A hex color in its long, lower case form.
	 *
	 * @param string $hex Hex color.
	 * @return string
	 */
	private static function hex( $hex ) {
		$hex = strtolower( ltrim( (string) $hex, '#' ) );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return '#' . $hex;
	}

	/**
	 * Adds the classes to the body of the email.
	 *
	 * @param string $html     Whole email.
	 * @param array  $settings Email settings.
	 * @return string
	 */
	public static function mark( $html, array $settings ) {
		$at = stripos( $html, '<body' );
		if ( false === $at ) {
			return $html;
		}
		$light = array();
		foreach ( $settings['colors'] as $role => $color ) {
			$light[ $role ] = self::hex( $color );
		}

		$body = preg_replace_callback(
			'/<(body|table|td|th|div|p|span|a|h[1-6])\b([^>]*?)\sstyle="([^"]*)"([^>]*)>/i',
			static function ( $match ) use ( $light ) {
				$classes = array();
				$link    = 'a' === strtolower( $match[1] );

				if ( preg_match( '/(?:^|;)\s*background(?:-color)?:\s*(#[0-9a-f]{3,6})\b/i', $match[3], $found ) ) {
					$hex = self::hex( $found[1] );
					foreach ( self::FILLS as $role ) {
						if ( $light[ $role ] === $hex ) {
							$classes[] = 'se-dk-bg-' . $role;
							break;
						}
					}
				}
				if ( preg_match( '/(?:^|;)\s*color:\s*(#[0-9a-f]{3,6})\b/i', $match[3], $found ) ) {
					$hex = self::hex( $found[1] );
					foreach ( $link ? array( 'accent', 'text', 'on_accent' ) : self::INKS as $role ) {
						if ( $light[ $role ] === $hex ) {
							$classes[] = 'se-dk-c-' . $role;
							break;
						}
					}
				}
				if ( preg_match( '/border(?:-[a-z]+)?:[^;]*?(#[0-9a-f]{3,6})\b/i', $match[3], $found ) && self::hex( $found[1] ) === $light['line'] ) {
					$classes[] = 'se-dk-b-line';
				}
				if ( ! $classes ) {
					return $match[0];
				}

				$add   = implode( ' ', $classes );
				$attrs = $match[2] . ' style="' . $match[3] . '"' . $match[4];
				if ( preg_match( '/\sclass="([^"]*)"/i', $attrs ) ) {
					$attrs = preg_replace( '/\sclass="([^"]*)"/i', ' class="$1 ' . $add . '"', $attrs, 1 );
				} else {
					$attrs = ' class="' . $add . '"' . $attrs;
				}
				return '<' . $match[1] . $attrs . '>';
			},
			substr( $html, $at )
		);

		return null === $body ? $html : substr( $html, 0, $at ) . $body;
	}
}
