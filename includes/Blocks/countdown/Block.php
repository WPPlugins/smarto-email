<?php
/**
 * Countdown block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Countdown;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Blocks\Countdown_Timer;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Days, hours and minutes left until a date. The numbers are worked out when the email is sent, or, with the
 * live picture, at the moment the email is opened.
 */
class Block extends Base_Block {

	/**
	 * Seconds left until the date, in the time zone of the site.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return int|null Null when no date is set.
	 */
	private function left( array $attrs, $ctx ) {
		if ( '' === $attrs['date'] ) {
			return $ctx && $ctx->is_preview() ? 3 * DAY_IN_SECONDS + 4 * HOUR_IN_SECONDS + 20 * MINUTE_IN_SECONDS : null;
		}
		$end = date_create_immutable( $attrs['date'], wp_timezone() );
		return $end ? $end->getTimestamp() - time() : null;
	}

	/**
	 * The three numbers with their words.
	 *
	 * @param int $left Seconds left.
	 * @return array Each: number, word.
	 */
	private function parts( $left ) {
		$days    = (int) floor( $left / DAY_IN_SECONDS );
		$hours   = (int) floor( ( $left % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
		$minutes = (int) floor( ( $left % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
		return array(
			array( $days, _n( 'day', 'days', $days, 'smarto-email' ) ),
			array( $hours, _n( 'hour', 'hours', $hours, 'smarto-email' ) ),
			array( $minutes, _n( 'minute', 'minutes', $minutes, 'smarto-email' ) ),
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
		$left = $this->left( $attrs, $ctx );
		if ( null === $left ) {
			return '';
		}
		if ( $left <= 0 ) {
			if ( 'text' !== $attrs['expired'] || '' === trim( $attrs['expired_text'] ) ) {
				return '';
			}
			return $this->wrap( '<div style="' . $this->style( $ctx, 15, '', 'font-weight:600;' ) . '">' . esc_html( $attrs['expired_text'] ) . '</div>', $attrs, $attrs['align'] );
		}

		$size  = (int) $attrs['size'];
		$bg    = $attrs['bg'] ? $attrs['bg'] : $ctx->button_bg();
		$color = $attrs['color'] ? $attrs['color'] : $ctx->button_color();
		if ( $attrs['live'] && '' !== $attrs['date'] && Countdown_Timer::can() ) {
			return $this->wrap( $this->live( $attrs, $ctx, time() + $left, $bg, $color ), $attrs, $attrs['align'] );
		}
		$box   = (int) round( $size * 2.3 );
		$inner = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="' . esc_attr( $attrs['align'] ) . '" style="border-collapse:separate;' . ( 'center' === $attrs['align'] ? 'margin:0 auto;' : '' ) . '"><tr>';

		foreach ( $this->parts( $left ) as $index => $part ) {
			if ( $index ) {
				$inner .= '<td width="10" style="width:10px;font-size:0;line-height:0;">&nbsp;</td>';
			}
			$inner .= '<td width="' . $box . '" align="center" valign="middle" bgcolor="' . esc_attr( $bg ) . '" style="width:' . $box . 'px;padding:' . (int) round( $size * 0.35 ) . 'px 4px;background-color:' . esc_attr( $bg ) . ';border-radius:' . (int) $attrs['radius'] . 'px;text-align:center;">';
			$inner .= '<div style="' . $this->style( $ctx, $size, $color, 'font-weight:700;', 1.1 ) . '">' . esc_html( sprintf( '%02d', $part[0] ) ) . '</div>';
			$inner .= '<div style="' . $this->style( $ctx, max( 10, (int) round( $size * 0.4 ) ), $color, 'text-transform:uppercase;letter-spacing:0.06em;', 1.4 ) . '">' . esc_html( $part[1] ) . '</div>';
			$inner .= '</td>';
		}
		$inner .= '</tr></table>';

		return $this->wrap( $inner, $attrs, $attrs['align'] );
	}

	/**
	 * The picture that counts from the moment of opening, with the words below it.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @param int     $end   Moment the countdown ends.
	 * @param string  $bg    Fill of the boxes.
	 * @param string  $color Color of the numbers.
	 * @return string
	 */
	private function live( array $attrs, Context $ctx, $end, $bg, $color ) {
		$size                   = (int) $attrs['size'];
		list( $width, $height ) = Countdown_Timer::fit( $size );
		$words                  = array( __( 'days', 'smarto-email' ), __( 'hours', 'smarto-email' ), __( 'minutes', 'smarto-email' ), __( 'seconds', 'smarto-email' ) );
		$small                  = max( 10, (int) round( $size * 0.4 ) );
		$inner                  = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="' . $width . '" align="' . esc_attr( $attrs['align'] ) . '" style="width:100%;max-width:' . $width . 'px;border-collapse:collapse;' . ( 'center' === $attrs['align'] ? 'margin:0 auto;' : '' ) . '">';
		$inner                 .= '<tr><td colspan="4" style="padding:0;font-size:0;line-height:0;"><img src="' . esc_url( Countdown_Timer::url( $end, $size, (int) $attrs['radius'], $bg, $color ) ) . '" width="' . $width . '" height="' . $height . '" alt="' . esc_attr( $this->render_text( $attrs, $ctx ) ) . '" style="display:block;width:100%;max-width:' . $width . 'px;height:auto;border:0;outline:none;" /></td></tr><tr>';
		foreach ( $words as $word ) {
			$inner .= '<td width="25%" align="center" style="width:25%;padding:6px 0 0 0;text-align:center;"><div style="' . $this->style( $ctx, $small, '', 'text-transform:uppercase;letter-spacing:0.06em;', 1.4 ) . '">' . esc_html( $word ) . '</div></td>';
		}
		return $inner . '</tr></table>';
	}

	/**
	 * Plain text.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return string
	 */
	public function render_text( array $attrs, $ctx = null ) {
		$left = $this->left( $attrs, $ctx );
		if ( null === $left ) {
			return '';
		}
		if ( $left <= 0 ) {
			return 'text' === $attrs['expired'] ? trim( $attrs['expired_text'] ) : '';
		}
		$words = array();
		foreach ( $this->parts( $left ) as $part ) {
			$words[] = $part[0] . ' ' . $part[1];
		}
		return implode( ', ', $words );
	}
}
