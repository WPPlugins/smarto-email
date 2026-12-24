<?php
/**
 * Payment and extra details block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce\Blocks\Order_Extras;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Integrations\WooCommerce\Markup;
use WPSmarto\Email\Integrations\WooCommerce\Order_View;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What payment methods and extensions add to an order email: bank details and pay instructions
 * above the items, download links and extra order details below them.
 */
class Block extends Base_Block {

	/**
	 * What WooCommerce and its extensions print for this part of the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string Markup, not filtered yet.
	 */
	private function printed( array $attrs, Context $ctx ) {
		$order = $ctx->data( 'wc_order' );
		if ( ! $order instanceof \WC_Order ) {
			return '';
		}
		$email = $ctx->data( 'wc_email' );
		$email = $email instanceof \WC_Email ? $email : null;
		$admin = $email ? ! $email->is_customer_email() : false;

		if ( 'before' === $attrs['part'] ) {
			return Markup::capture(
				static function () use ( $order, $admin, $email ) {
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of WooCommerce, run so payment methods can add their instructions.
					do_action( 'woocommerce_email_before_order_table', $order, $admin, false, $email );
				}
			);
		}

		$html = '';
		$view = Order_View::build( $order );
		if ( $view['downloads'] && ! $admin ) {
			$html .= '<h3>' . esc_html__( 'Downloads', 'smarto-email' ) . '</h3><ul>';
			foreach ( $view['downloads'] as $download ) {
				$html .= '<li><a href="' . esc_url( $download['url'] ) . '">' . esc_html( $download['name'] ) . '</a></li>';
			}
			$html .= '</ul>';
		}

		return $html . Markup::capture(
			static function () use ( $order, $admin, $email ) {
				// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hooks of WooCommerce, run so extensions can add their details.
				do_action( 'woocommerce_email_after_order_table', $order, $admin, false, $email );
				do_action( 'woocommerce_email_order_meta', $order, $admin, false, $email );
				// phpcs:enable
			}
		);
	}

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		if ( ! $ctx->data( 'wc_order' ) instanceof \WC_Order ) {
			$view = Order_View::of( $ctx );
			if ( ! $view || 'before' !== $attrs['part'] ) {
				return '';
			}
			$sample = '<div style="' . Markup::style( $ctx, 15, '', 1.6 ) . '">' . esc_html__( 'Pay instructions of the payment method show here, such as bank details for a bank transfer.', 'smarto-email' ) . '</div>';
			return $this->wrap( $sample, $attrs );
		}

		$html = Markup::foreign( $this->printed( $attrs, $ctx ), $ctx );
		return '' === $html ? '' : $this->wrap( $html, $attrs );
	}

	/**
	 * Plain text.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return string
	 */
	public function render_text( array $attrs, $ctx = null ) {
		if ( ! $ctx || ! $ctx->data( 'wc_order' ) instanceof \WC_Order ) {
			return '';
		}
		$html = preg_replace( '#<(style|script)\b[^>]*>.*?</\1>#is', '', $this->printed( $attrs, $ctx ) );
		$html = preg_replace( '#</(p|div|h[1-6]|li|tr)>#i', "\n", (string) $html );
		return trim( preg_replace( "/\n\s*\n+/", "\n", Order_View::plain( $html ) ) );
	}
}
