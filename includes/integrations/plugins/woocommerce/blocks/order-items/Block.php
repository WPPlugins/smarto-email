<?php
/**
 * Order items block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce\Blocks\Order_Items;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Integrations\WooCommerce\Markup;
use WPSmarto\Email\Integrations\WooCommerce\Order_View;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The products of the order, one line each.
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
		if ( ! $view || ! $view['items'] ) {
			return '';
		}

		$size  = (int) $attrs['size'];
		$small = max( 12, $size - 2 );
		$line  = 'border-bottom:1px solid ' . $ctx->line_color() . ';';
		$rows  = '';

		foreach ( $view['items'] as $item ) {
			$details = '<div style="' . Markup::style( $ctx, $size, 'font-weight:600;' ) . '">' . esc_html( $item['name'] )
				. ' <span style="font-weight:400;white-space:nowrap;">&times; ' . esc_html( $item['quantity'] ) . '</span></div>';

			$lines = array();
			if ( $attrs['show_sku'] && '' !== $item['sku'] ) {
				/* translators: %s: product SKU */
				$lines[] = sprintf( __( 'SKU: %s', 'smarto-email' ), $item['sku'] );
			}
			foreach ( $item['meta'] as $meta ) {
				$lines[] = $meta['label'] . ': ' . $meta['value'];
			}
			if ( '' !== $item['note'] ) {
				$lines[] = $item['note'];
			}
			foreach ( $lines as $text ) {
				$details .= '<div style="' . Markup::style( $ctx, $small, 'padding-top:2px;' ) . '">' . Markup::lines( $text ) . '</div>';
			}

			$rows .= '<tr>';
			if ( $attrs['show_images'] ) {
				$image = '' !== $item['image']
					? '<img src="' . esc_url( $item['image'] ) . '" width="48" height="48" alt="" style="display:block;width:48px;height:48px;border:0;border-radius:6px;object-fit:cover;" />'
					: '&nbsp;';
				$rows .= '<td width="60" valign="top" style="padding:12px 12px 12px 0;width:48px;' . esc_attr( $line ) . '">' . $image . '</td>';
			}
			$rows .= '<td valign="top" style="padding:12px 12px 12px 0;' . esc_attr( $line ) . '">' . $details . '</td>';
			$rows .= '<td valign="top" align="right" style="padding:12px 0;white-space:nowrap;text-align:right;' . esc_attr( $line ) . '"><div style="' . Markup::style( $ctx, $size ) . '">' . esc_html( $item['total'] ) . '</div></td>';
			$rows .= '</tr>';
		}

		$inner = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-top:1px solid ' . esc_attr( $ctx->line_color() ) . ';">' . $rows . '</table>';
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
		foreach ( $view['items'] as $item ) {
			$lines[] = $item['name'] . ' x ' . $item['quantity'] . ': ' . $item['total'];
			if ( $attrs['show_sku'] && '' !== $item['sku'] ) {
				/* translators: %s: product SKU */
				$lines[] = '  ' . sprintf( __( 'SKU: %s', 'smarto-email' ), $item['sku'] );
			}
			foreach ( $item['meta'] as $meta ) {
				$lines[] = '  ' . $meta['label'] . ': ' . $meta['value'];
			}
			if ( '' !== $item['note'] ) {
				$lines[] = '  ' . $item['note'];
			}
		}
		return implode( "\n", $lines );
	}
}
