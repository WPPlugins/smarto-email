<?php
/**
 * Coupon block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce\Blocks\Coupon;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Integrations\WooCommerce\Markup;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A coupon code in a frame, with a line above it, a line below it and a button.
 * Every text may hold merge tags, so the code can also be one that is made for each person.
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
		if ( '' === trim( $attrs['code'] ) ) {
			return '';
		}

		$align  = $attrs['align'];
		$radius = (int) $attrs['radius'];
		$size   = (int) $attrs['code_size'];
		$bg     = $attrs['bg'];
		$border = 'border:1px solid ' . $ctx->line_color() . ';';
		if ( 'dashed' === $attrs['frame'] ) {
			$border = 'border:2px dashed ' . $ctx->link_color() . ';';
		} elseif ( 'filled' === $attrs['frame'] ) {
			$border = '';
			$bg     = $bg ? $bg : $ctx->color( 'tint' );
		}
		$text  = $bg ? $ctx->color( 'text' ) : $ctx->text_color();
		$color = $attrs['color'] ? $attrs['color'] : $text;

		$cell = 'padding:24px 24px;border-radius:' . $radius . 'px;text-align:' . $align . ';' . $border . ( $bg ? 'background-color:' . $bg . ';' : '' );
		$code = 'margin:0;font-family:Consolas,Menlo,Monaco,monospace;font-size:' . $size . 'px;line-height:' . (int) round( $size * 1.3 ) . 'px;font-weight:700;letter-spacing:0.06em;color:' . $color . ';';

		$inner = '';
		if ( '' !== trim( $attrs['label'] ) ) {
			$inner .= '<div style="' . Markup::style( $ctx, 14, 'padding-bottom:6px;color:' . $text . ';' ) . '">' . esc_html( $attrs['label'] ) . '</div>';
		}
		$inner .= '<div style="' . esc_attr( $code ) . '">' . esc_html( $attrs['code'] ) . '</div>';
		if ( '' !== trim( $attrs['note'] ) ) {
			$inner .= '<div style="' . Markup::style( $ctx, 14, 'padding-top:8px;color:' . $text . ';' ) . '">' . esc_html( $attrs['note'] ) . '</div>';
		}
		if ( '' !== trim( $attrs['button_label'] ) ) {
			$fill   = $bg ? $ctx->color( 'accent' ) : $ctx->button_bg();
			$on     = $bg ? $ctx->color( 'on_accent' ) : $ctx->button_color();
			$link   = 'display:inline-block;padding:11px 22px;font-family:' . $ctx->font() . ';font-size:15px;line-height:20px;font-weight:600;color:' . $on . ';text-decoration:none;border-radius:6px;mso-padding-alt:0;';
			$inner .= '<div style="font-size:0;line-height:0;height:16px;">&nbsp;</div>';
			$inner .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="' . esc_attr( $align ) . '" style="border-collapse:separate;' . ( 'center' === $align ? 'margin:0 auto;' : '' ) . '">';
			$inner .= '<tr><td bgcolor="' . esc_attr( $fill ) . '" style="' . esc_attr( 'border-radius:6px;background-color:' . $fill . ';text-align:center;mso-padding-alt:11px 22px;' ) . '">';
			$inner .= '<a href="' . $ctx->url( $attrs['url'] ) . '" style="' . esc_attr( $link ) . '">' . esc_html( $attrs['button_label'] ) . '</a>';
			$inner .= '</td></tr></table>';
		}

		$table  = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:separate;">';
		$table .= '<tr><td align="' . esc_attr( $align ) . '"' . ( $bg ? ' bgcolor="' . esc_attr( $bg ) . '"' : '' ) . ' style="' . esc_attr( $cell ) . '">' . $inner . '</td></tr></table>';

		return $this->wrap( $table, $attrs, $align );
	}

	/**
	 * Plain text.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return string
	 */
	public function render_text( array $attrs, $ctx = null ) {
		unset( $ctx );
		if ( '' === trim( $attrs['code'] ) ) {
			return '';
		}
		$lines   = array();
		$lines[] = '' !== trim( $attrs['label'] ) ? $attrs['label'] . ': ' . $attrs['code'] : $attrs['code'];
		if ( '' !== trim( $attrs['note'] ) ) {
			$lines[] = $attrs['note'];
		}
		if ( '' !== trim( $attrs['button_label'] ) && '' !== $attrs['url'] ) {
			$lines[] = $attrs['button_label'] . ': ' . $attrs['url'];
		}
		return implode( "\n", $lines );
	}
}
