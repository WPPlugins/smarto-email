<?php
/**
 * Markup helpers of the WooCommerce blocks.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce;

use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small pieces the blocks share: text styles, and a way to show markup that WooCommerce
 * or one of its extensions printed in the look of the email.
 */
class Markup {

	/**
	 * Inline style of a line of text.
	 *
	 * @param Context $ctx    Render context.
	 * @param int     $size   Font size.
	 * @param string  $extra  Optional. More declarations.
	 * @param float   $height Optional. Line height factor.
	 * @return string Escaped for an attribute.
	 */
	public static function style( Context $ctx, $size, $extra = '', $height = 1.5 ) {
		return esc_attr( 'margin:0;font-family:' . $ctx->font() . ';font-size:' . (int) $size . 'px;line-height:' . (int) round( $size * $height ) . 'px;color:' . $ctx->text_color() . ';' . $extra );
	}

	/**
	 * Lines of plain text as markup.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	public static function lines( $text ) {
		return nl2br( esc_html( (string) $text ), false );
	}

	/**
	 * Runs something that prints and returns what it printed.
	 *
	 * @param callable $callback What to run.
	 * @return string
	 */
	public static function capture( callable $callback ) {
		$level = ob_get_level();
		ob_start();
		$html = '';
		try {
			$callback();
		} catch ( \Throwable $error ) {
			$html = null;
		} finally {
			// Close buffers the callback left open, then ours.
			while ( ob_get_level() > $level + 1 ) {
				ob_end_clean();
			}
			$printed = ob_get_level() > $level ? (string) ob_get_clean() : '';
		}
		return null === $html ? '' : $printed;
	}

	/**
	 * Markup printed by WooCommerce or an extension, filtered and given the look of the email.
	 *
	 * @param string  $html Markup.
	 * @param Context $ctx  Render context.
	 * @return string Empty when there is nothing to show.
	 */
	public static function foreign( $html, Context $ctx ) {
		$html = preg_replace( '#<(style|script)\b[^>]*>.*?</\1>#is', '', (string) $html );
		$html = trim( wp_kses_post( $html ) );
		if ( '' === trim( wp_strip_all_tags( $html ) ) && false === stripos( $html, '<img' ) ) {
			return '';
		}

		$font = $ctx->font();
		$text = $ctx->text_color();
		$line = $ctx->line_color();
		$css  = 'p{margin:0 0 12px 0;}'
			. 'h1,h2,h3,h4{margin:0 0 10px 0;font-family:' . $font . ';font-size:17px;line-height:24px;font-weight:600;color:' . $text . ';}'
			. 'ul,ol{margin:0 0 12px 0;padding:0 0 0 20px;}'
			. 'table{width:100%;border-collapse:collapse;margin:0 0 12px 0;}'
			. 'th,td{padding:8px 8px 8px 0;text-align:left;vertical-align:top;font-family:' . $font . ';font-size:14px;line-height:21px;color:' . $text . ';border:0;border-bottom:1px solid ' . $line . ';}'
			. 'a{color:' . $ctx->link_color() . ';text-decoration:underline;}'
			. 'img{max-width:100%;height:auto;border:0;}'
			. 'address{font-style:normal;}';

		$inliner = 'Automattic\\WooCommerce\\Vendor\\Pelago\\Emogrifier\\CssInliner';
		if ( class_exists( $inliner ) ) {
			try {
				$html = $inliner::fromHtml( '<div>' . $html . '</div>' )->inlineCss( $css )->renderBodyContent();
			} catch ( \Throwable $error ) {
				unset( $error );
			}
		}

		return '<div style="' . self::style( $ctx, 15, '', 1.6 ) . '">' . $html . '</div>';
	}
}
