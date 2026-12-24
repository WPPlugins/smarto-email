<?php
/**
 * Products block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce\Blocks\Products;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Integrations\WooCommerce\Markup;
use WPSmarto\Email\Integrations\WooCommerce\Product_View;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Products of the store: chosen ones, or a list the store fills when the email is sent
 * (newest, on sale, featured, best selling). One column is a list, two or three are a grid.
 */
class Block extends Base_Block {

	const GAP = 16;

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		$cards = Product_View::cards( $attrs );
		if ( ! $cards ) {
			return '';
		}

		$columns = max( 1, min( 3, (int) $attrs['columns'] ) );
		$open    = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">';
		if ( 1 === $columns ) {
			return $this->wrap( $open . $this->listed( $cards, $attrs, $ctx ) . '</table>', $attrs );
		}

		$cell = (int) floor( ( $ctx->content_width() - self::GAP * ( $columns - 1 ) ) / $columns );
		$rows = array_chunk( $cards, $columns );
		$out  = '';
		foreach ( $rows as $at => $row ) {
			$bottom = $at < count( $rows ) - 1 ? 24 : 0;
			$out   .= '<tr>';
			for ( $index = 0; $index < $columns; $index++ ) {
				$left  = (int) round( self::GAP * $index / $columns );
				$right = (int) round( self::GAP * ( $columns - 1 - $index ) / $columns );
				$out  .= '<td valign="top" align="' . esc_attr( $attrs['align'] ) . '" width="' . (int) round( 100 / $columns ) . '%" style="padding:0 ' . $right . 'px ' . $bottom . 'px ' . $left . 'px;text-align:' . esc_attr( $attrs['align'] ) . ';">';
				$out  .= isset( $row[ $index ] ) ? $this->card( $row[ $index ], $attrs, $ctx, $cell ) : '&nbsp;';
				$out  .= '</td>';
			}
			$out .= '</tr>';
		}
		return $this->wrap( $open . $out . '</table>', $attrs, $attrs['align'] );
	}

	/**
	 * One product of the grid: image on top, then name, price and button.
	 *
	 * @param array   $card  Product card.
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @param int     $width Pixels the card has.
	 * @return string
	 */
	private function card( array $card, array $attrs, Context $ctx, $width ) {
		$out = '';
		if ( $attrs['show_image'] && '' !== $card['image'] ) {
			$out .= '<a href="' . esc_url( $card['url'] ) . '" style="display:block;text-decoration:none;"><img src="' . esc_url( $card['image'] ) . '" width="' . (int) $width . '" alt="' . esc_attr( $card['name'] ) . '" style="display:block;width:100%;max-width:' . (int) $width . 'px;height:auto;border:0;border-radius:6px;" /></a>';
			$out .= '<div style="font-size:0;line-height:0;height:12px;">&nbsp;</div>';
		}
		return $out . $this->details( $card, $attrs, $ctx );
	}

	/**
	 * Products one below the other, image on the left.
	 *
	 * @param array   $cards Product cards.
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	private function listed( array $cards, array $attrs, Context $ctx ) {
		$out  = '';
		$last = count( $cards ) - 1;
		foreach ( $cards as $at => $card ) {
			$line = $at < $last ? 'border-bottom:1px solid ' . $ctx->line_color() . ';' : '';
			$pad  = ( $at > 0 ? 16 : 0 ) . 'px 0 ' . ( $at < $last ? 16 : 0 ) . 'px 0';
			$out .= '<tr>';
			if ( $attrs['show_image'] && '' !== $card['image'] ) {
				$out .= '<td width="112" valign="top" style="width:96px;padding:' . $pad . ';' . esc_attr( $line ) . '"><a href="' . esc_url( $card['url'] ) . '" style="display:block;text-decoration:none;"><img src="' . esc_url( $card['image'] ) . '" width="96" alt="' . esc_attr( $card['name'] ) . '" style="display:block;width:96px;height:auto;border:0;border-radius:6px;" /></a></td>';
			}
			$out .= '<td valign="top" style="padding:' . $pad . ';' . esc_attr( $line ) . 'text-align:left;">' . $this->details( $card, $attrs, $ctx, 'left' ) . '</td>';
			$out .= '</tr>';
		}
		return $out;
	}

	/**
	 * Name, price and button of a product.
	 *
	 * @param array   $card  Product card.
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @param string  $align Optional. Overrides the alignment of the block.
	 * @return string
	 */
	private function details( array $card, array $attrs, Context $ctx, $align = '' ) {
		$size  = (int) $attrs['size'];
		$align = $align ? $align : $attrs['align'];
		$text  = $ctx->text_color();

		$out = '<div style="' . Markup::style( $ctx, $size, 'font-weight:600;', 1.4 ) . '"><a href="' . esc_url( $card['url'] ) . '" style="color:' . esc_attr( $text ) . ';text-decoration:none;">' . esc_html( $card['name'] ) . '</a></div>';

		if ( $attrs['show_price'] && '' !== $card['price'] ) {
			$was  = '' !== $card['was'] ? '<span style="text-decoration:line-through;font-weight:400;">' . esc_html( $card['was'] ) . '</span>&nbsp; ' : '';
			$out .= '<div style="' . Markup::style( $ctx, $size, 'padding-top:2px;' . ( '' !== $card['was'] ? 'font-weight:600;' : '' ) ) . '">' . $was . esc_html( $card['price'] ) . '</div>';
		}

		if ( $attrs['show_button'] && '' !== trim( $attrs['button_label'] ) ) {
			$bg    = $ctx->button_bg();
			$link  = 'display:inline-block;padding:9px 16px;font-family:' . $ctx->font() . ';font-size:14px;line-height:18px;font-weight:600;color:' . $ctx->button_color() . ';text-decoration:none;border-radius:6px;mso-padding-alt:0;';
			$out  .= '<div style="font-size:0;line-height:0;height:12px;">&nbsp;</div>';
			$out  .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="' . esc_attr( $align ) . '" style="border-collapse:separate;' . ( 'center' === $align ? 'margin:0 auto;' : '' ) . '">';
			$out  .= '<tr><td bgcolor="' . esc_attr( $bg ) . '" style="' . esc_attr( 'border-radius:6px;background-color:' . $bg . ';text-align:center;mso-padding-alt:9px 16px;' ) . '">';
			$out  .= '<a href="' . esc_url( $card['url'] ) . '" style="' . esc_attr( $link ) . '">' . esc_html( $attrs['button_label'] ) . '</a>';
			$out  .= '</td></tr></table>';
		}
		return $out;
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
		$lines = array();
		foreach ( Product_View::cards( $attrs ) as $card ) {
			$lines[] = $card['name'] . ( $attrs['show_price'] && '' !== $card['price'] ? ': ' . $card['price'] : '' );
			$lines[] = $card['url'];
		}
		return implode( "\n", $lines );
	}
}
