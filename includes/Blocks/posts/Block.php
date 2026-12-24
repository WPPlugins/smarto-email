<?php
/**
 * Posts block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Posts;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Content\Posts;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posts of the site: the newest ones, the newest of a category, or chosen ones.
 * The list is filled when the email is sent. No columns is a list with the picture on the left.
 */
class Block extends Base_Block {

	const GAP   = 16;
	const THUMB = 120;

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		$cards = Posts::cards( $attrs );
		if ( ! $cards ) {
			return '';
		}

		$columns = max( 0, min( 3, (int) $attrs['columns'] ) );
		$open    = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">';
		$last    = count( $cards ) - 1;
		$out     = '';

		if ( 0 === $columns ) {
			foreach ( $cards as $at => $card ) {
				$line = $at < $last ? 'border-bottom:1px solid ' . $ctx->line_color() . ';' : '';
				$pad  = ( $at > 0 ? 16 : 0 ) . 'px 0 ' . ( $at < $last ? 16 : 0 ) . 'px 0';
				$out .= '<tr>';
				if ( $attrs['show_image'] && '' !== $card['image'] ) {
					$out .= '<td width="' . ( self::THUMB + self::GAP ) . '" valign="top" style="width:' . self::THUMB . 'px;padding:' . $pad . ';' . esc_attr( $line ) . '">' . $this->image( $card, self::THUMB ) . '</td>';
				}
				$out .= '<td valign="top" style="padding:' . $pad . ';' . esc_attr( $line ) . 'text-align:left;">' . $this->details( $card, $attrs, $ctx ) . '</td></tr>';
			}
			return $this->wrap( $open . $out . '</table>', $attrs );
		}

		$cell = (int) floor( ( $ctx->content_width() - self::GAP * ( $columns - 1 ) ) / $columns );
		$rows = array_chunk( $cards, $columns );
		foreach ( $rows as $at => $row ) {
			$bottom = $at < count( $rows ) - 1 ? 28 : 0;
			$out   .= '<tr>';
			for ( $index = 0; $index < $columns; $index++ ) {
				$left  = (int) round( self::GAP * $index / $columns );
				$right = (int) round( self::GAP * ( $columns - 1 - $index ) / $columns );
				$out  .= '<td valign="top" width="' . (int) round( 100 / $columns ) . '%" style="padding:0 ' . $right . 'px ' . $bottom . 'px ' . $left . 'px;text-align:left;">';
				if ( isset( $row[ $index ] ) ) {
					if ( $attrs['show_image'] && '' !== $row[ $index ]['image'] ) {
						$out .= $this->image( $row[ $index ], $cell ) . '<div style="font-size:0;line-height:0;height:12px;">&nbsp;</div>';
					}
					$out .= $this->details( $row[ $index ], $attrs, $ctx );
				} else {
					$out .= '&nbsp;';
				}
				$out .= '</td>';
			}
			$out .= '</tr>';
		}
		return $this->wrap( $open . $out . '</table>', $attrs );
	}

	/**
	 * The picture of a post, linked to the post.
	 *
	 * @param array $card  Post card.
	 * @param int   $width Pixels the picture has.
	 * @return string
	 */
	private function image( array $card, $width ) {
		return '<a href="' . esc_url( $card['url'] ) . '" style="display:block;text-decoration:none;"><img src="' . esc_url( $card['image'] ) . '" width="' . (int) $width . '" alt="' . esc_attr( $card['name'] ) . '" style="display:block;width:100%;max-width:' . (int) $width . 'px;height:auto;border:0;border-radius:6px;"></a>';
	}

	/**
	 * Title, date, first words and link of a post.
	 *
	 * @param array   $card  Post card.
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	private function details( array $card, array $attrs, Context $ctx ) {
		$size = (int) $attrs['size'];
		$out  = '';
		if ( $attrs['show_date'] && '' !== $card['date'] ) {
			$out .= '<div style="' . $this->style( $ctx, max( 11, $size - 2 ), '', 'padding-bottom:4px;' ) . '">' . esc_html( $card['date'] ) . '</div>';
		}
		$out .= '<div style="' . $this->style( $ctx, $attrs['title_size'], '', 'font-weight:700;', 1.3 ) . '"><a href="' . esc_url( $card['url'] ) . '" style="color:' . esc_attr( $ctx->text_color() ) . ';text-decoration:none;">' . esc_html( $card['name'] ) . '</a></div>';
		if ( $attrs['show_excerpt'] && '' !== $card['excerpt'] ) {
			$out .= '<div style="' . $this->style( $ctx, $size, '', 'padding-top:6px;', 1.6 ) . '">' . esc_html( wp_trim_words( $card['excerpt'], (int) $attrs['excerpt_words'], '…' ) ) . '</div>';
		}
		if ( '' !== trim( $attrs['link_label'] ) ) {
			$out .= '<div style="' . $this->style( $ctx, $size, '', 'padding-top:8px;font-weight:600;' ) . '"><a href="' . esc_url( $card['url'] ) . '" style="color:' . esc_attr( $ctx->link_color() ) . ';text-decoration:underline;">' . esc_html( $attrs['link_label'] ) . '</a></div>';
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
		foreach ( Posts::cards( $attrs ) as $card ) {
			$lines[] = $card['name'];
			if ( $attrs['show_excerpt'] && '' !== $card['excerpt'] ) {
				$lines[] = wp_trim_words( $card['excerpt'], (int) $attrs['excerpt_words'], '…' );
			}
			$lines[] = $card['url'];
			$lines[] = '';
		}
		return trim( implode( "\n", $lines ) );
	}
}
