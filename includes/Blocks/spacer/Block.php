<?php
/**
 * Spacer block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Spacer;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Empty vertical space.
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
		$height = (int) $attrs['height'];
		return '<tr><td height="' . $height . '" style="height:' . $height . 'px;font-size:0;line-height:0;">&nbsp;</td></tr>';
	}
}
