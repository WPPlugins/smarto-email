<?php
/**
 * Table block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Table;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A small table of plain text, for prices, plans or times. Cells may hold merge tags.
 */
class Block extends Base_Block {

	/**
	 * The cells of each line, cut to the number of columns. Lines with no text are left out.
	 *
	 * @param array $attrs Clean attributes.
	 * @return array
	 */
	private function lines( array $attrs ) {
		$columns = max( 2, min( 4, (int) $attrs['columns'] ) );
		$lines   = array();
		foreach ( $attrs['rows'] as $row ) {
			$cells = array();
			for ( $at = 1; $at <= $columns; $at++ ) {
				$cells[] = (string) $row[ 'c' . $at ];
			}
			if ( '' !== trim( implode( '', $cells ) ) ) {
				$lines[] = $cells;
			}
		}
		return $lines;
	}

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		$lines = $this->lines( $attrs );
		if ( ! $lines ) {
			return '';
		}
		$line   = $ctx->line_color();
		$stripe = $attrs['striped'] ? $ctx->stripe_color() : '';
		$last   = count( $lines ) - 1;
		$inner  = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:collapse;' . ( 'all' === $attrs['border'] ? 'border:1px solid ' . esc_attr( $line ) . ';' : '' ) . '">';

		foreach ( $lines as $at => $cells ) {
			$head   = $attrs['header'] && 0 === $at;
			$fill   = '' !== $stripe && ! $head && 1 === ( $at - ( $attrs['header'] ? 1 : 0 ) ) % 2 ? $stripe : '';
			$inner .= '<tr>';
			foreach ( $cells as $index => $cell ) {
				$right = $attrs['last_right'] && count( $cells ) - 1 === $index;
				$style = 'padding:9px 10px;text-align:' . ( $right ? 'right' : 'left' ) . ';';
				if ( 'all' === $attrs['border'] ) {
					$style .= 'border:1px solid ' . $line . ';';
				} elseif ( 'rows' === $attrs['border'] && $at < $last ) {
					$style .= 'border-bottom:' . ( $head ? 2 : 1 ) . 'px solid ' . $line . ';';
				}
				if ( '' !== $fill ) {
					$style .= 'background-color:' . $fill . ';';
				}
				$inner .= '<td valign="top"' . ( '' !== $fill ? ' bgcolor="' . esc_attr( $fill ) . '"' : '' ) . ' style="' . esc_attr( $style ) . '"><div style="' . $this->style( $ctx, $attrs['size'], '', $head ? 'font-weight:700;' : '' ) . '">' . ( '' === $cell ? '&nbsp;' : esc_html( $cell ) ) . '</div></td>';
			}
			$inner .= '</tr>';
		}
		return $this->wrap( $inner . '</table>', $attrs );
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
		$out = array();
		foreach ( $this->lines( $attrs ) as $cells ) {
			$out[] = implode( ' | ', $cells );
		}
		return implode( "\n", $out );
	}
}
