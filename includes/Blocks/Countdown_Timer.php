<?php
/**
 * The live picture of the countdown block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers a moving picture that counts down from the moment the email is opened: days, hours, minutes and
 * seconds, one frame a second for a minute. The numbers are drawn here, so no font file is needed.
 */
class Countdown_Timer {

	const ARG     = 'smarto_email_timer';
	const SCALE   = 2;
	const GAP     = 10;
	const FRAMES  = 60;
	const SHADES  = 31;
	const DIGITS  = array( 'abcdef', 'bc', 'abged', 'abgcd', 'fgbc', 'afgcd', 'afgedc', 'abc', 'abcdefg', 'abcdfg' );
	const NOTHING = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'handle' ), 0 );
	}

	/**
	 * Whether this server can draw the picture.
	 *
	 * @return bool
	 */
	public static function can() {
		return function_exists( 'imagecreate' ) && function_exists( 'imagegif' ) && function_exists( 'imagecopyresampled' );
	}

	/**
	 * Width of one box in the email, in pixels.
	 *
	 * @param int $size Size of the numbers.
	 * @return int
	 */
	public static function box( $size ) {
		return (int) round( $size * 2.3 );
	}

	/**
	 * Width and height of the picture in the email, in pixels.
	 *
	 * @param int $size Size of the numbers.
	 * @return int[]
	 */
	public static function fit( $size ) {
		return array( 4 * ( self::box( $size ) + self::GAP ), (int) round( $size * 1.8 ) );
	}

	/**
	 * A color as six hex digits.
	 *
	 * @param string $color    Color.
	 * @param string $fallback Used when the color is no hex color.
	 * @return string
	 */
	private static function hex( $color, $fallback ) {
		$hex = strtolower( ltrim( (string) $color, '#' ) );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return 6 === strlen( $hex ) && ctype_xdigit( $hex ) ? $hex : $fallback;
	}

	/**
	 * Signs the parts of an address, so nobody can ask this site for pictures it never sent.
	 *
	 * @param string $parts Parts of the address.
	 * @return string
	 */
	private static function sign( $parts ) {
		return substr( wp_hash( 'timer|' . $parts, 'nonce' ), 0, 16 );
	}

	/**
	 * Address of the picture for one block.
	 *
	 * @param int    $end    Moment the countdown ends.
	 * @param int    $size   Size of the numbers.
	 * @param int    $radius Corner radius of the boxes.
	 * @param string $bg     Fill of the boxes.
	 * @param string $color  Color of the numbers.
	 * @return string
	 */
	public static function url( $end, $size, $radius, $bg, $color ) {
		$parts = implode( '-', array( absint( $end ), absint( $size ), absint( $radius ), self::hex( $bg, '111111' ), self::hex( $color, 'ffffff' ) ) );
		return add_query_arg( self::ARG, $parts . '-' . self::sign( $parts ), home_url( '/' ) );
	}

	/**
	 * Answers a request for the picture.
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a public picture inside sent emails, there is no session to verify.
		if ( ! isset( $_GET[ self::ARG ] ) ) {
			return;
		}
		$value = sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) );
		// phpcs:enable
		$image = '';
		if ( self::can() && preg_match( '/^((\d{1,11})-(\d{1,2})-(\d{1,2})-([a-f0-9]{6})-([a-f0-9]{6}))-([a-f0-9]{16})$/', $value, $match ) && hash_equals( self::sign( $match[1] ), $match[7] ) ) {
			$image = self::draw( (int) $match[2] - time(), min( 48, max( 18, (int) $match[3] ) ), min( 24, (int) $match[4] ), $match[5], $match[6] );
		}
		if ( '' === $image ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- a fixed one pixel image.
			$image = base64_decode( self::NOTHING );
		}

		nocache_headers();
		header( 'Content-Type: image/gif' );
		header( 'Content-Length: ' . strlen( $image ) );
		header( 'X-Robots-Tag: noindex' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image data.
		echo $image;
		exit;
	}

	/**
	 * The four numbers of a moment: days, hours, minutes, seconds.
	 *
	 * @param int $left Seconds left.
	 * @return int[]
	 */
	private static function units( $left ) {
		$left = max( 0, (int) $left );
		return array(
			min( 999, (int) floor( $left / DAY_IN_SECONDS ) ),
			(int) floor( ( $left % DAY_IN_SECONDS ) / HOUR_IN_SECONDS ),
			(int) floor( ( $left % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS ),
			$left % MINUTE_IN_SECONDS,
		);
	}

	/**
	 * A new picture with the colors every frame shares: the see-through color first, then the steps from the
	 * fill to the number color.
	 *
	 * @param int   $width  Width.
	 * @param int   $height Height.
	 * @param array $colors Red, green and blue of each color.
	 * @return \GdImage
	 */
	private static function canvas( $width, $height, array $colors ) {
		$image = imagecreate( $width, $height );
		foreach ( $colors as $color ) {
			imagecolorallocate( $image, $color[0], $color[1], $color[2] );
		}
		return $image;
	}

	/**
	 * The colors of the picture.
	 *
	 * @param string $bg    Fill, six hex digits.
	 * @param string $color Number color, six hex digits.
	 * @return array
	 */
	private static function colors( $bg, $color ) {
		$from   = array_map( 'hexdec', str_split( $bg, 2 ) );
		$to     = array_map( 'hexdec', str_split( $color, 2 ) );
		$colors = array();
		for ( $step = 0; $step < self::SHADES; $step++ ) {
			$colors[] = array(
				(int) round( $from[0] + ( $to[0] - $from[0] ) * $step / ( self::SHADES - 1 ) ),
				(int) round( $from[1] + ( $to[1] - $from[1] ) * $step / ( self::SHADES - 1 ) ),
				(int) round( $from[2] + ( $to[2] - $from[2] ) * $step / ( self::SHADES - 1 ) ),
			);
		}
		foreach ( array( array( 0, 255, 0 ), array( 255, 0, 255 ), array( 0, 0, 255 ) ) as $key ) {
			if ( ! in_array( $key, $colors, true ) ) {
				break;
			}
		}
		array_unshift( $colors, $key );
		return $colors;
	}

	/**
	 * Draws the ten digits, each made of up to seven bars.
	 *
	 * @param int   $width  Width of a digit.
	 * @param int   $height Height of a digit.
	 * @param array $colors Colors of the picture.
	 * @return \GdImage[]
	 */
	private static function digits( $width, $height, array $colors ) {
		$zoom  = 4;
		$w     = $width * $zoom;
		$h     = $height * $zoom;
		$t     = max( 3, (int) round( $height * 0.16 ) ) * $zoom;
		$half  = $t / 2;
		$space = max( 1, (int) round( $t * 0.1 ) );
		$flat  = static function ( $y ) use ( $w, $half, $space ) {
			$x1 = $half + $space;
			$x2 = $w - $half - $space;
			return array( $x1, $y, $x1 + $half, $y - $half, $x2 - $half, $y - $half, $x2, $y, $x2 - $half, $y + $half, $x1 + $half, $y + $half );
		};
		$tall  = static function ( $x, $y1, $y2 ) use ( $half ) {
			return array( $x, $y1, $x + $half, $y1 + $half, $x + $half, $y2 - $half, $x, $y2, $x - $half, $y2 - $half, $x - $half, $y1 + $half );
		};
		$top   = $half + $space;
		$mid   = $h / 2;
		$end   = $h - $half - $space;
		$bars  = array(
			'a' => $flat( $half ),
			'g' => $flat( $mid ),
			'd' => $flat( $h - $half ),
			'f' => $tall( $half, $top, $mid - $space ),
			'b' => $tall( $w - $half, $top, $mid - $space ),
			'e' => $tall( $half, $mid + $space, $end ),
			'c' => $tall( $w - $half, $mid + $space, $end ),
		);

		$digits = array();
		foreach ( self::DIGITS as $digit => $letters ) {
			$big   = imagecreatetruecolor( $w, $h );
			$white = imagecolorallocate( $big, 255, 255, 255 );
			foreach ( str_split( $letters ) as $letter ) {
				imagefilledpolygon( $big, array_map( 'intval', array_map( 'round', $bars[ $letter ] ) ), $white );
			}
			$small = imagecreatetruecolor( $width, $height );
			imagecopyresampled( $small, $big, 0, 0, 0, 0, $width, $height, $w, $h );

			$sprite = self::canvas( $width, $height, $colors );
			for ( $y = 0; $y < $height; $y++ ) {
				for ( $x = 0; $x < $width; $x++ ) {
					$light = ( imagecolorat( $small, $x, $y ) >> 16 ) & 0xFF;
					imagesetpixel( $sprite, $x, $y, 1 + (int) round( $light * ( self::SHADES - 1 ) / 255 ) );
				}
			}
			$digits[ $digit ] = $sprite;
		}
		return $digits;
	}

	/**
	 * Draws the boxes from one column to the last, with their numbers.
	 *
	 * @param int[] $units  Days, hours, minutes, seconds.
	 * @param int   $first  First column to draw, 0 to 3.
	 * @param array $shape  Sizes in picture pixels: col, box, height, radius, digit_w, digit_h, space.
	 * @param array $colors Colors of the picture.
	 * @param array $digits The ten digits.
	 * @return \GdImage
	 */
	private static function boxes( array $units, $first, array $shape, array $colors, array $digits ) {
		$image = self::canvas( ( 4 - $first ) * $shape['col'], $shape['height'], $colors );
		$r     = min( $shape['radius'], (int) floor( $shape['height'] / 2 ), (int) floor( $shape['box'] / 2 ) );
		for ( $col = $first; $col < 4; $col++ ) {
			$x1 = ( $col - $first ) * $shape['col'] + (int) floor( ( $shape['col'] - $shape['box'] ) / 2 );
			$x2 = $x1 + $shape['box'] - 1;
			$y2 = $shape['height'] - 1;
			imagefilledrectangle( $image, $x1 + $r, 0, $x2 - $r, $y2, 1 );
			imagefilledrectangle( $image, $x1, $r, $x2, $y2 - $r, 1 );
			if ( $r ) {
				foreach ( array( array( $x1 + $r, $r ), array( $x2 - $r, $r ), array( $x1 + $r, $y2 - $r ), array( $x2 - $r, $y2 - $r ) ) as $corner ) {
					imagefilledellipse( $image, $corner[0], $corner[1], 2 * $r, 2 * $r, 1 );
				}
			}

			$text  = sprintf( '%02d', $units[ $col ] );
			$count = strlen( $text );
			$x     = $x1 + (int) floor( ( $shape['box'] - $count * $shape['digit_w'] - ( $count - 1 ) * $shape['space'] ) / 2 );
			$y     = (int) floor( ( $shape['height'] - $shape['digit_h'] ) / 2 );
			foreach ( str_split( $text ) as $digit ) {
				imagecopy( $image, $digits[ (int) $digit ], $x, $y, 0, 0, $shape['digit_w'], $shape['digit_h'] );
				$x += $shape['digit_w'] + $shape['space'];
			}
		}
		return $image;
	}

	/**
	 * The parts of a one frame image that go into the moving picture.
	 *
	 * @param \GdImage $image Image.
	 * @return array { head, data } or empty.
	 */
	private static function frame( $image ) {
		ob_start();
		imagegif( $image );
		$gif = (string) ob_get_clean();
		if ( strlen( $gif ) < 24 ) {
			return array();
		}
		$flags = ord( $gif[10] );
		$pos   = 13 + ( ( $flags & 0x80 ) ? 3 * ( 2 << ( $flags & 7 ) ) : 0 );
		$head  = substr( $gif, 0, $pos );
		while ( isset( $gif[ $pos ] ) && "\x21" === $gif[ $pos ] ) {
			$pos += 2;
			while ( isset( $gif[ $pos ] ) && ord( $gif[ $pos ] ) > 0 ) {
				$pos += ord( $gif[ $pos ] ) + 1;
			}
			++$pos;
		}
		if ( ! isset( $gif[ $pos + 10 ] ) || "\x2C" !== $gif[ $pos ] || ( ord( $gif[ $pos + 9 ] ) & 0x80 ) ) {
			return array();
		}
		return array(
			'head' => 'GIF89a' . substr( $head, 6 ),
			'data' => substr( $gif, $pos + 10, -1 ),
		);
	}

	/**
	 * The moving picture.
	 *
	 * @param int    $left   Seconds left right now.
	 * @param int    $size   Size of the numbers in the email.
	 * @param int    $radius Corner radius in the email.
	 * @param string $bg     Fill, six hex digits.
	 * @param string $color  Number color, six hex digits.
	 * @return string Image data, or empty when it could not be drawn.
	 */
	public static function draw( $left, $size, $radius, $bg, $color ) {
		$left           = max( 0, (int) $left );
		list( , $high ) = self::fit( $size );
		$digit_h        = $size * self::SCALE;
		$shape          = array(
			'col'     => ( self::box( $size ) + self::GAP ) * self::SCALE,
			'box'     => self::box( $size ) * self::SCALE,
			'height'  => $high * self::SCALE,
			'radius'  => $radius * self::SCALE,
			'digit_w' => (int) round( $digit_h * 0.52 ),
			'digit_h' => $digit_h,
			'space'   => (int) round( $digit_h * 0.2 ),
		);
		$colors         = self::colors( $bg, $color );
		$digits         = self::digits( $shape['digit_w'], $shape['digit_h'], $colors );

		$out    = '';
		$before = null;
		for ( $second = 0; $second < self::FRAMES && $left - $second >= 0; $second++ ) {
			$units = self::units( $left - $second );
			$first = 0;
			while ( null !== $before && $first < 3 && $units[ $first ] === $before[ $first ] ) {
				++$first;
			}
			$parts = self::frame( self::boxes( $units, $first, $shape, $colors, $digits ) );
			if ( ! $parts ) {
				return '';
			}
			if ( null === $before ) {
				$out = $parts['head'];
			}
			$out   .= "\x21\xF9\x04\x05" . pack( 'v', 100 ) . "\x00\x00";
			$out   .= "\x2C" . pack( 'v4', $first * $shape['col'], 0, ( 4 - $first ) * $shape['col'], $shape['height'] ) . "\x00" . $parts['data'];
			$before = $units;
		}
		return '' === $out ? '' : $out . "\x3B";
	}
}
