<?php
/**
 * Divider block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Divider;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A horizontal line.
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
		$color = $attrs['color'] ? $attrs['color'] : $ctx->line_color();
		$inner = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"><tr><td style="border-top:' . (int) $attrs['thickness'] . 'px solid ' . esc_attr( $color ) . ';font-size:0;line-height:0;">&nbsp;</td></tr></table>';
		return $this->wrap( $inner, $attrs );
	}

	/**
	 * Plain text.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return string
	 */
	public function render_text( array $attrs, $ctx = null ) {
		return '----------------------------------------';
	}
}
