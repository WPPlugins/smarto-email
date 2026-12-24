<?php
/**
 * Menu block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Menu;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A line of text links, for the top or the bottom of an email.
 */
class Block extends Base_Block {

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		$color = $attrs['color'] ? $attrs['color'] : $ctx->text_color();
		$gap   = (int) $attrs['gap'];
		$link  = 'color:' . $color . ';text-decoration:' . ( $attrs['underline'] ? 'underline' : 'none' ) . ';font-weight:' . ( $attrs['bold'] ? '600' : '400' ) . ';white-space:nowrap;';
		$mark  = 'dot' === $attrs['separator'] ? '&middot;' : ( 'bar' === $attrs['separator'] ? '|' : '' );
		$space = '<span style="display:inline-block;width:' . $gap . 'px;"></span>';
		$parts = array();

		foreach ( $attrs['items'] as $item ) {
			if ( '' === trim( $item['label'] ) ) {
				continue;
			}
			$url     = $ctx->url( $item['url'] );
			$label   = esc_html( $item['label'] );
			$parts[] = '' === $url ? '<span style="' . esc_attr( $link ) . '">' . $label . '</span>' : '<a href="' . $url . '" style="' . esc_attr( $link ) . '">' . $label . '</a>';
		}
		if ( ! $parts ) {
			return '';
		}

		$between = '' === $mark ? $space . ' ' : $space . '<span style="opacity:0.5;">' . $mark . '</span>' . $space . ' ';
		$inner   = '<div style="' . $this->style( $ctx, $attrs['size'], $color, '', 1.9 ) . '">' . implode( $between, $parts ) . '</div>';
		return $this->wrap( $inner, $attrs, $attrs['align'] );
	}

	/**
	 * Plain text.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return string
	 */
	public function render_text( array $attrs, $ctx = null ) {
		$lines = array();
		foreach ( $attrs['items'] as $item ) {
			if ( '' !== trim( $item['label'] ) ) {
				$lines[] = '' === $item['url'] ? $item['label'] : $item['label'] . ': ' . $item['url'];
			}
		}
		return implode( "\n", $lines );
	}
}
