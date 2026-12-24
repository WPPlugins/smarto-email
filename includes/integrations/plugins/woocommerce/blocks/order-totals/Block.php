<?php
/**
 * Order totals block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce\Blocks\Order_Totals;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Integrations\WooCommerce\Markup;
use WPSmarto\Email\Integrations\WooCommerce\Order_View;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subtotal, shipping, payment method and total, the same lines WooCommerce lists.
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
		$view = Order_View::of( $ctx );
		if ( ! $view || ! $view['totals'] ) {
			return '';
		}

		$size = (int) $attrs['size'];
		$rows = '';
		foreach ( $view['totals'] as $total ) {
			$main  = ! empty( $total['main'] );
			$cell  = $main ? 'padding:12px 0 0 0;border-top:1px solid ' . $ctx->line_color() . ';' : 'padding:0 0 8px 0;';
			$style = Markup::style( $ctx, $main ? $size + 2 : $size, $main ? 'font-weight:700;' : '' );
			$rows .= '<tr>'
				. '<td valign="top" style="' . esc_attr( $cell ) . '"><div style="' . $style . '">' . esc_html( $total['label'] ) . '</div></td>'
				. '<td valign="top" align="right" style="' . esc_attr( $cell ) . 'text-align:right;"><div style="' . $style . '">' . Markup::lines( $total['value'] ) . '</div></td>'
				. '</tr>';
		}

		$inner = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">' . $rows . '</table>';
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
		$view = Order_View::of( $ctx );
		if ( ! $view ) {
			return '';
		}
		$lines = array();
		foreach ( $view['totals'] as $total ) {
			$lines[] = $total['label'] . ': ' . str_replace( "\n", ' ', $total['value'] );
		}
		return implode( "\n", $lines );
	}
}
