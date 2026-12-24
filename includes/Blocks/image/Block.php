<?php
/**
 * Image block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Image;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A picture, with an optional link.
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
		$src = $ctx->url( $attrs['url'] );
		if ( '' === $src ) {
			return '';
		}
		$width = max( 1, (int) round( $ctx->content_width() * (int) $attrs['width'] / 100 ) );
		$style = 'display:block;border:0;outline:none;width:100%;max-width:' . $width . 'px;height:auto;border-radius:' . (int) $attrs['radius'] . 'px;';
		if ( 'center' === $attrs['align'] ) {
			$style .= 'margin:0 auto;';
		} elseif ( 'right' === $attrs['align'] ) {
			$style .= 'margin:0 0 0 auto;';
		}

		$inner = '<img src="' . $src . '" alt="' . esc_attr( $attrs['alt'] ) . '" width="' . $width . '" style="' . esc_attr( $style ) . '">';
		$link  = $ctx->url( $attrs['link'] );
		if ( '' !== $link ) {
			$inner = '<a href="' . $link . '" style="text-decoration:none;">' . $inner . '</a>';
		}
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
		if ( '' === $attrs['url'] || '' === $attrs['alt'] ) {
			return '';
		}
		return '[' . $attrs['alt'] . ']' . ( '' !== $attrs['link'] ? ' ' . $attrs['link'] : '' );
	}
}
