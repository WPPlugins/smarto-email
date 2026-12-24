<?php
/**
 * Turns a document into the HTML of an email.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Renderer;

use WPSmarto\Email\Blocks\Registry as Blocks;
use WPSmarto\Email\Document\Condition;
use WPSmarto\Email\Document\Sanitizer;
use WPSmarto\Email\MergeTags\Resolver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only place that writes email HTML. Preview, test sends and real sends all come through here,
 * so what is designed is what arrives. Layout is tables with inline styles, which every mail app reads.
 */
class Html_Renderer {

	const GAP = 16;

	const HIDDEN = 'display:none;mso-hide:all;max-height:0;overflow:hidden;';

	/**
	 * Renders a document.
	 *
	 * @param array $document Email document.
	 * @param array $args     subject (string), data (array for merge tags), preview (bool), keep_tags (bool, merge tags stay as written),
	 *                        force_dark (bool, the dark colors always show, for the preview).
	 * @return string
	 */
	public static function render( $document, array $args = array() ) {
		$document = Sanitizer::sanitize( $document );
		$settings = $document['settings'];
		$preview  = ! empty( $args['preview'] );
		$data     = isset( $args['data'] ) && is_array( $args['data'] ) ? $args['data'] : array();
		$resolver = new Resolver( $data, $preview, ! empty( $args['keep_tags'] ) );
		$ctx      = new Context( $settings, $resolver, $data, $preview );
		$resolver->set_link_color( $ctx->color( 'accent' ) );
		$width    = (int) $settings['width'];
		$page     = $ctx->color( 'page' );
		$subject  = isset( $args['subject'] ) ? (string) $args['subject'] : '';

		$dark     = Dark_Mode::on( $settings );
		$check    = ! $preview && empty( $args['keep_tags'] );

		$rows = '';
		foreach ( $document['rows'] as $row ) {
			if ( ! $check ) {
				$rows .= self::row( $row, $ctx, $width );
			} elseif ( Condition::passes( $row['condition'], $data ) ) {
				$rows .= self::row( self::passing( $row, $data ), $ctx, $width );
			}
		}

		$html  = '<!DOCTYPE html>' . "\n";
		$html .= '<html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">' . "\n";
		$html .= '<head>' . "\n";
		$html .= '<meta charset="utf-8">' . "\n";
		$html .= '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n";
		$html .= '<meta name="x-apple-disable-message-reformatting">' . "\n";
		$html .= '<meta name="format-detection" content="telephone=no, date=no, address=no, email=no">' . "\n";
		$html .= $dark ? Dark_Mode::meta() : '';
		$html .= '<title>' . esc_html( $subject ) . '</title>' . "\n";
		$html .= '<!--[if mso]><noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript><![endif]-->' . "\n";
		$html .= '<style>' . self::css( $width, $ctx->mobile_css() ) . ( $dark ? Dark_Mode::css( $settings, ! empty( $args['force_dark'] ) ) : '' ) . '</style>' . "\n";
		$html .= '</head>' . "\n";
		$html .= '<body style="margin:0;padding:0;width:100%;background-color:' . esc_attr( $page ) . ';-webkit-text-size-adjust:100%;">' . "\n";

		if ( '' !== $settings['preheader'] ) {
			$html .= '<div style="display:none;max-height:0;max-width:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;color:' . esc_attr( $page ) . ';">' . esc_html( $settings['preheader'] ) . str_repeat( '&#847;&zwnj;&nbsp;', 60 ) . '</div>' . "\n";
		}

		$html .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" bgcolor="' . esc_attr( $page ) . '" style="background-color:' . esc_attr( $page ) . ';">';
		$html .= '<tr><td align="center" class="se-outer" style="padding:32px 12px;">' . "\n";
		$html .= '<!--[if mso]><table role="presentation" cellpadding="0" cellspacing="0" border="0" width="' . $width . '" align="center"><tr><td><![endif]-->' . "\n";
		$html .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" class="se-wrap" style="width:100%;max-width:' . $width . 'px;margin:0 auto;">' . "\n";
		$html .= $rows;
		$html .= '</table>' . "\n";
		$html .= '<!--[if mso]></td></tr></table><![endif]-->' . "\n";
		$html .= '</td></tr></table>' . "\n";
		$html .= '</body>' . "\n" . '</html>';

		$html = $resolver->resolve( $html );
		if ( $dark ) {
			$html = Dark_Mode::mark( $html, $settings );
		}

		/**
		 * Filters the finished HTML of an email.
		 *
		 * @param string $html     Email HTML.
		 * @param array  $document Clean document.
		 * @param array  $args     Render arguments.
		 */
		return (string) apply_filters( 'smarto_email_rendered_html', $html, $document, $args );
	}

	/**
	 * A row without the blocks whose condition this recipient does not meet.
	 *
	 * @param array $row  Row.
	 * @param array $data Send data.
	 * @return array
	 */
	public static function passing( array $row, array $data ) {
		foreach ( $row['columns'] as $index => $column ) {
			$row['columns'][ $index ]['blocks'] = array_values(
				array_filter(
					$column['blocks'],
					static function ( $block ) use ( $data ) {
						return Condition::passes( $block['condition'], $data );
					}
				)
			);
		}
		return $row;
	}

	/**
	 * The few rules that cannot be inline: resets and the small-screen layout.
	 *
	 * @param int    $width  Email width.
	 * @param string $mobile Rules for small screens that rows and blocks asked for.
	 * @return string
	 */
	public static function css( $width, $mobile = '' ) {
		return 'body{margin:0;padding:0;}'
			. 'table{border-collapse:collapse;mso-table-lspace:0pt;mso-table-rspace:0pt;}'
			. 'img{border:0;line-height:100%;outline:none;text-decoration:none;-ms-interpolation-mode:bicubic;}'
			. 'a{text-decoration:underline;}'
			. '@media only screen and (max-width:' . ( (int) $width + 24 ) . 'px){'
			. '.se-outer{padding:0!important;}'
			. '.se-row{padding-left:20px!important;padding-right:20px!important;}'
			. '.se-col{display:block!important;width:100%!important;max-width:100%!important;}'
			. '.se-col-pad{padding-left:0!important;padding-right:0!important;}'
			. '.se-media{display:block!important;width:100%!important;padding-left:0!important;padding-right:0!important;}'
			. '.se-media-img{padding-bottom:16px!important;}'
			. '.se-media-low{padding-top:16px!important;}'
			. '.se-media-img img,.se-media-low img{max-width:100%!important;}'
			. '.se-video{height:50vw!important;line-height:50vw!important;}'
			. '.se-hm{display:none!important;max-height:0!important;overflow:hidden!important;mso-hide:all;}'
			. '.se-hd{display:table-row!important;max-height:none!important;overflow:visible!important;}'
			. $mobile
			. '}';
	}

	/**
	 * One row with its columns.
	 *
	 * @param array   $row   Row.
	 * @param Context $ctx   Render context.
	 * @param int     $width Email width.
	 * @return string
	 */
	private static function row( array $row, Context $ctx, $width ) {
		$bg      = $ctx->row_background( $row );
		$pad_y   = (int) $row['padding_y'];
		$pad_x   = (int) $row['padding_x'];
		$inner   = max( 1, $width - 2 * $pad_x );
		$columns = $row['columns'];
		$count   = count( $columns );

		$classes = $pad_x > 20 ? array( 'se-row' ) : array();
		$mobile  = (int) $row['mobile_padding'];
		if ( $mobile >= 0 && $mobile !== $pad_y ) {
			$classes[] = 'se-mp-' . $mobile;
			$ctx->mobile_rule( '.se-mp-' . $mobile, 'padding-top:' . $mobile . 'px!important;padding-bottom:' . $mobile . 'px!important;' );
		}

		$out  = '<tr' . self::hide( $row['hide'] ) . '><td' . ( $classes ? ' class="' . implode( ' ', $classes ) . '"' : '' ) . ' bgcolor="' . esc_attr( $bg ) . '" style="padding:' . $pad_y . 'px ' . $pad_x . 'px;background-color:' . esc_attr( $bg ) . ';text-align:left;font-size:0;">' . "\n";
		$open = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">';

		if ( 1 === $count ) {
			$ctx->enter( $row, $inner );
			$out .= $open . self::blocks( $columns[0], $ctx ) . '</table>' . "\n";
			return $out . '</td></tr>' . "\n";
		}

		$out .= '<!--[if mso]><table role="presentation" cellpadding="0" cellspacing="0" border="0" width="' . $inner . '"><tr><![endif]-->' . "\n";
		foreach ( $columns as $index => $column ) {
			$col_width = (int) floor( $inner * (int) $column['width'] / 100 );
			$left      = (int) round( self::GAP * $index / $count );
			$right     = (int) round( self::GAP * ( $count - 1 - $index ) / $count );
			$ctx->enter( $row, $col_width - $left - $right );

			$style = $row['stack']
				? 'display:inline-block;width:100%;max-width:' . $col_width . 'px;vertical-align:top;'
				: 'display:inline-block;width:' . (int) $column['width'] . '%;vertical-align:top;';

			$out .= '<!--[if mso]><td width="' . $col_width . '" valign="top"><![endif]-->' . "\n";
			$out .= '<div' . ( $row['stack'] ? ' class="se-col"' : '' ) . ' style="' . $style . '">';
			$out .= $open . '<tr><td' . ( $row['stack'] ? ' class="se-col-pad"' : '' ) . ' style="padding:0 ' . $right . 'px 0 ' . $left . 'px;">';
			$out .= $open . self::blocks( $column, $ctx ) . '</table>';
			$out .= '</td></tr></table></div>' . "\n";
			$out .= '<!--[if mso]></td><![endif]-->' . "\n";
		}
		$out .= '<!--[if mso]></tr></table><![endif]-->' . "\n";

		return $out . '</td></tr>' . "\n";
	}

	/**
	 * The blocks of one column, as table rows.
	 *
	 * @param array   $column Column.
	 * @param Context $ctx    Render context.
	 * @return string
	 */
	private static function blocks( array $column, Context $ctx ) {
		$registry = Blocks::instance();
		$out      = '';
		foreach ( $column['blocks'] as $block ) {
			$type = $registry->get( $block['type'] );
			if ( ! $type ) {
				continue;
			}
			$html = (string) $type->render( $block['attrs'], $ctx );
			$size = (int) $block['mobile_size'];
			if ( '' === $html || ( '' === $block['hide'] && ! $size ) || 0 !== strpos( $html, '<tr>' ) ) {
				$out .= $html;
				continue;
			}
			if ( $size ) {
				$ctx->mobile_rule( '.se-ms-' . $size . ' *', 'font-size:' . $size . 'px!important;line-height:1.4!important;' );
			}
			$out .= '<tr' . self::hide( $block['hide'], $size ? 'se-ms-' . $size : '' ) . '>' . substr( $html, 4 );
		}
		return '' === $out ? '<tr><td style="font-size:0;line-height:0;">&nbsp;</td></tr>' : $out;
	}

	/**
	 * Attributes for the table row of a row or block that is left out on phones or on wide screens.
	 *
	 * @param string $hide  mobile, desktop or empty.
	 * @param string $extra Optional. Another class the row gets.
	 * @return string
	 */
	private static function hide( $hide, $extra = '' ) {
		$classes = '' !== $extra ? array( $extra ) : array();
		if ( 'mobile' === $hide ) {
			$classes[] = 'se-hm';
		} elseif ( 'desktop' === $hide ) {
			$classes[] = 'se-hd';
		}
		if ( ! $classes ) {
			return '';
		}
		return ' class="' . implode( ' ', $classes ) . '"' . ( 'desktop' === $hide ? ' style="' . self::HIDDEN . '"' : '' );
	}
}
