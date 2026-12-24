<?php
/**
 * Button block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Button;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A link drawn as a button. Built from a table cell so it keeps its shape in every mail app.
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
		if ( '' === trim( $attrs['label'] ) ) {
			return '';
		}
		$inner = $this->button(
			$attrs['label'],
			$ctx->url( $attrs['url'] ),
			$ctx,
			array(
				'bg'     => $attrs['bg'],
				'color'  => $attrs['color'],
				'radius' => $attrs['radius'],
				'full'   => $attrs['full_width'],
				'align'  => $attrs['align'],
			)
		);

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
		if ( '' === trim( $attrs['label'] ) ) {
			return '';
		}
		return '' === $attrs['url'] ? $attrs['label'] : $attrs['label'] . ': ' . $attrs['url'];
	}
}
