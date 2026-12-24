<?php
/**
 * Font choices for emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Emails use fonts every device already has, so nothing is downloaded when a message is opened.
 */
class Fonts {

	/**
	 * Font key => label and CSS stack.
	 *
	 * @return array
	 */
	public static function stacks() {
		return array(
			'sans'  => array(
				'label' => __( 'Sans serif', 'smarto-email' ),
				'stack' => "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif",
			),
			'serif' => array(
				'label' => __( 'Serif', 'smarto-email' ),
				'stack' => "Georgia, 'Times New Roman', Times, serif",
			),
			'mono'  => array(
				'label' => __( 'Monospace', 'smarto-email' ),
				'stack' => "'SFMono-Regular', Menlo, Consolas, 'Liberation Mono', 'Courier New', monospace",
			),
		);
	}

	/**
	 * CSS stack for a font key.
	 *
	 * @param string $key Font key.
	 * @return string
	 */
	public static function stack( $key ) {
		$stacks = self::stacks();
		return isset( $stacks[ $key ] ) ? $stacks[ $key ]['stack'] : $stacks['sans']['stack'];
	}
}
