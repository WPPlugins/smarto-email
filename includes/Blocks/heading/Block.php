<?php
/**
 * Heading block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Heading;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A title line.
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
		$size  = (int) $attrs['size'];
		$tag   = in_array( $attrs['level'], array( 'h1', 'h2', 'h3' ), true ) ? $attrs['level'] : 'h1';
		$style = 'margin:0;font-family:' . $ctx->font() . ';font-size:' . $size . 'px;line-height:' . (int) round( $size * 1.22 ) . 'px;font-weight:700;letter-spacing:-0.01em;color:' . $color . ';';

		$inner = '<' . $tag . ' style="' . esc_attr( $style ) . '">' . $this->links( $attrs['text'], $ctx, $color ) . '</' . $tag . '>';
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
		return $this->plain( $attrs['text'] );
	}
}
