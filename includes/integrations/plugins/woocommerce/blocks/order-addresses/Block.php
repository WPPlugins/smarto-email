<?php
/**
 * Addresses block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce\Blocks\Order_Addresses;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Integrations\WooCommerce\Markup;
use WPSmarto\Email\Integrations\WooCommerce\Order_View;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Billing and shipping address side by side.
 */
class Block extends Base_Block {

	/**
	 * The addresses to show.
	 *
	 * @param array      $attrs Clean attributes.
	 * @param array|null $view  Order view.
	 * @return array Label => address.
	 */
	private function parts( array $attrs, $view ) {
		$parts = array();
		if ( ! $view ) {
			return $parts;
		}
		if ( $attrs['show_billing'] && '' !== $view['billing'] ) {
			$parts[ __( 'Billing address', 'smarto-email' ) ] = $view['billing'];
		}
		if ( $attrs['show_shipping'] && '' !== $view['shipping'] ) {
			$parts[ __( 'Shipping address', 'smarto-email' ) ] = $view['shipping'];
		}
		return $parts;
	}

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		$parts = $this->parts( $attrs, Order_View::of( $ctx ) );
		if ( ! $parts ) {
			return '';
		}

		$size  = (int) $attrs['size'];
		$width = 2 === count( $parts ) ? '50%' : '100%';
		$cells = '';
		foreach ( $parts as $label => $address ) {
			$cells .= '<td valign="top" width="' . esc_attr( $width ) . '" style="width:' . esc_attr( $width ) . ';padding:0 12px 0 0;">'
				. '<div style="' . Markup::style( $ctx, $size, 'font-weight:600;padding-bottom:6px;' ) . '">' . esc_html( $label ) . '</div>'
				. '<div style="' . Markup::style( $ctx, $size, '', 1.6 ) . '">' . Markup::lines( $address ) . '</div>'
				. '</td>';
		}

		$inner = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"><tr>' . $cells . '</tr></table>';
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
		$blocks = array();
		foreach ( $this->parts( $attrs, Order_View::of( $ctx ) ) as $label => $address ) {
			$blocks[] = $label . ":\n" . $address;
		}
		return implode( "\n\n", $blocks );
	}
}
