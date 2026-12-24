<?php
/**
 * Image and text block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Media;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A picture with a headline, a few lines and a button next to it.
 */
class Block extends Base_Block {

	const GAP = 20;

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		$src   = $ctx->url( $attrs['image'] );
		$url   = $ctx->url( $attrs['url'] );
		$width = (int) round( $ctx->content_width() * (int) $attrs['image_width'] / 100 );
		$class = $attrs['stack'] ? ' class="se-media"' : '';

		$text = '';
		if ( '' !== trim( $attrs['title'] ) ) {
			$text .= '<div style="' . $this->style( $ctx, $attrs['title_size'], '', 'font-weight:700;padding-bottom:6px;', 1.25 ) . '">' . esc_html( $attrs['title'] ) . '</div>';
		}
		if ( '' !== trim( wp_strip_all_tags( $attrs['html'] ) ) ) {
			$text .= '<div style="' . $this->style( $ctx, $attrs['size'], '', '', 1.6 ) . '">' . $this->links( $attrs['html'], $ctx, $ctx->link_color() ) . '</div>';
		}
		if ( '' !== trim( $attrs['label'] ) ) {
			$text .= '<div style="padding-top:14px;">' . $this->button( $attrs['label'], $url, $ctx ) . '</div>';
		}

		$image = '';
		if ( '' !== $src ) {
			$image = '<img src="' . $src . '" alt="' . esc_attr( $attrs['alt'] ) . '" width="' . $width . '" style="display:block;border:0;width:100%;max-width:' . $width . 'px;height:auto;border-radius:' . (int) $attrs['radius'] . 'px;">';
			if ( '' !== $url ) {
				$image = '<a href="' . $url . '" style="text-decoration:none;">' . $image . '</a>';
			}
		}
		if ( '' === $image && '' === $text ) {
			return '';
		}

		$valign = 'top' === $attrs['valign'] ? 'top' : 'middle';
		$right  = 'right' === $attrs['side'];
		$gap    = '' === $image || '' === $text ? 0 : self::GAP;
		$cells  = array();
		if ( '' !== $image ) {
			$cells[] = '<td' . ( $attrs['stack'] ? ' class="se-media ' . ( $right ? 'se-media-low' : 'se-media-img' ) . '"' : '' ) . ' width="' . $width . '" valign="' . $valign . '" style="width:' . $width . 'px;padding:0 ' . ( $right ? 0 : $gap ) . 'px 0 ' . ( $right ? $gap : 0 ) . 'px;">' . $image . '</td>';
		}
		if ( '' !== $text ) {
			$cells[] = '<td' . $class . ' valign="' . $valign . '" style="text-align:left;">' . $text . '</td>';
		}
		if ( $right ) {
			$cells = array_reverse( $cells );
		}

		$inner = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"><tr>' . implode( '', $cells ) . '</tr></table>';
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
		$lines = array_filter( array( trim( $attrs['title'] ), $this->plain( $attrs['html'] ) ) );
		if ( '' !== trim( $attrs['label'] ) ) {
			$lines[] = '' === $attrs['url'] ? $attrs['label'] : $attrs['label'] . ': ' . $attrs['url'];
		}
		return implode( "\n", $lines );
	}
}
