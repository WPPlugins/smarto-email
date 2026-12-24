<?php
/**
 * Footer block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Footer;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Who sent the email and how to stop getting it. The unsubscribe link shows only in emails that have one.
 */
class Block extends Base_Block {

	/**
	 * The unsubscribe address of this send.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return string
	 */
	private function leave( array $attrs, $ctx ) {
		if ( ! $ctx || ! $attrs['unsubscribe'] || '' === trim( $attrs['unsubscribe_label'] ) ) {
			return '';
		}
		$url = $ctx->data( 'unsubscribe_url' );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		$color = $attrs['color'] ? $attrs['color'] : $ctx->text_color();
		$inner = '';

		if ( '' !== trim( wp_strip_all_tags( $attrs['html'] ) ) ) {
			$inner .= '<div style="' . $this->style( $ctx, $attrs['size'], $color, '', 1.6 ) . '">' . $this->links( $attrs['html'], $ctx, $color ) . '</div>';
		}
		$leave = $this->leave( $attrs, $ctx );
		if ( '' !== $leave ) {
			$inner .= '<div style="' . $this->style( $ctx, $attrs['size'], $color, 'padding-top:6px;', 1.6 ) . '"><a href="' . esc_url( $leave ) . '" style="color:' . esc_attr( $color ) . ';text-decoration:underline;">' . esc_html( $attrs['unsubscribe_label'] ) . '</a></div>';
		}
		return '' === $inner ? '' : $this->wrap( $inner, $attrs, $attrs['align'] );
	}

	/**
	 * Plain text.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return string
	 */
	public function render_text( array $attrs, $ctx = null ) {
		$text  = $this->plain( $attrs['html'] );
		$leave = $this->leave( $attrs, $ctx );
		if ( '' !== $leave ) {
			$text .= "\n" . $attrs['unsubscribe_label'] . ': ' . $leave;
		}
		return trim( $text );
	}
}
