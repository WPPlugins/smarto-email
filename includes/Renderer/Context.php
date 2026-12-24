<?php
/**
 * What a block needs to know while it renders.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Renderer;

use WPSmarto\Email\MergeTags\Resolver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Colors for the row the block sits in, the font, the room it has, and link handling.
 */
class Context {

	/**
	 * Email settings.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Merge tag resolver.
	 *
	 * @var Resolver
	 */
	private $resolver;

	/**
	 * Current row.
	 *
	 * @var array
	 */
	private $row = array();

	/**
	 * Width in pixels the current column gives its blocks.
	 *
	 * @var int
	 */
	private $content_width = 600;

	/**
	 * Send data, the same the merge tags get.
	 *
	 * @var array
	 */
	private $data;

	/**
	 * Whether this is a preview.
	 *
	 * @var bool
	 */
	private $preview;

	/**
	 * Rules for small screens that rows and blocks ask for, by selector.
	 *
	 * @var array
	 */
	private $mobile = array();

	/**
	 * Constructor.
	 *
	 * @param array    $settings Email settings.
	 * @param Resolver $resolver Merge tag resolver.
	 * @param array    $data     Optional. Send data.
	 * @param bool     $preview  Optional. Whether this is a preview.
	 */
	public function __construct( array $settings, Resolver $resolver, array $data = array(), $preview = false ) {
		$this->settings = $settings;
		$this->resolver = $resolver;
		$this->data     = $data;
		$this->preview  = (bool) $preview;
	}

	/**
	 * One entry of the send data, for blocks that show what the email is about, such as an order.
	 *
	 * @param string $key Entry name.
	 * @return mixed|null
	 */
	public function data( $key ) {
		return isset( $this->data[ $key ] ) ? $this->data[ $key ] : null;
	}

	/**
	 * Whether this is a preview and not a real send.
	 *
	 * @return bool
	 */
	public function is_preview() {
		return $this->preview;
	}

	/**
	 * Moves the context to a row and column.
	 *
	 * @param array $row           Row.
	 * @param int   $content_width Pixels available to blocks.
	 */
	public function enter( array $row, $content_width ) {
		$this->row           = $row;
		$this->content_width = max( 1, (int) $content_width );
	}

	/**
	 * One of the email colors.
	 *
	 * @param string $key Color key.
	 * @return string
	 */
	public function color( $key ) {
		return isset( $this->settings['colors'][ $key ] ) ? $this->settings['colors'][ $key ] : '#000000';
	}

	/**
	 * Tone of the current row.
	 *
	 * @return string
	 */
	private function tone() {
		return isset( $this->row['tone'] ) ? $this->row['tone'] : 'surface';
	}

	/**
	 * Background of a row.
	 *
	 * @param array $row Row.
	 * @return string
	 */
	public function row_background( array $row ) {
		$tone = isset( $row['tone'] ) ? $row['tone'] : 'surface';
		if ( 'custom' === $tone ) {
			return ! empty( $row['bg'] ) ? $row['bg'] : $this->color( 'surface' );
		}
		return $this->color( in_array( $tone, array( 'tint', 'accent' ), true ) ? $tone : 'surface' );
	}

	/**
	 * Text color in the current row.
	 *
	 * @return string
	 */
	public function text_color() {
		if ( 'accent' === $this->tone() ) {
			return $this->color( 'on_accent' );
		}
		if ( 'custom' === $this->tone() && ! empty( $this->row['color'] ) ) {
			return $this->row['color'];
		}
		return $this->color( 'text' );
	}

	/**
	 * Link color in the current row.
	 *
	 * @return string
	 */
	public function link_color() {
		if ( 'accent' === $this->tone() ) {
			return $this->color( 'on_accent' );
		}
		if ( 'custom' === $this->tone() && ! empty( $this->row['color'] ) ) {
			return $this->row['color'];
		}
		return $this->color( 'accent' );
	}

	/**
	 * Button fill in the current row. On an accent row the button flips so it stays visible.
	 *
	 * @return string
	 */
	public function button_bg() {
		return 'accent' === $this->tone() ? $this->color( 'on_accent' ) : $this->color( 'accent' );
	}

	/**
	 * Button text color in the current row.
	 *
	 * @return string
	 */
	public function button_color() {
		return 'accent' === $this->tone() ? $this->color( 'accent' ) : $this->color( 'on_accent' );
	}

	/**
	 * Divider color in the current row.
	 *
	 * @return string
	 */
	public function line_color() {
		return 'surface' === $this->tone() || 'tint' === $this->tone() ? $this->color( 'line' ) : $this->text_color();
	}

	/**
	 * Fill of every second line of a table in the current row. Empty where the row has a color of its own.
	 *
	 * @return string
	 */
	public function stripe_color() {
		if ( 'surface' === $this->tone() ) {
			return $this->color( 'tint' );
		}
		return 'tint' === $this->tone() ? $this->color( 'surface' ) : '';
	}

	/**
	 * Adds a rule that applies on small screens only.
	 *
	 * @param string $selector CSS selector.
	 * @param string $rule     Declarations.
	 */
	public function mobile_rule( $selector, $rule ) {
		$this->mobile[ $selector ] = $rule;
	}

	/**
	 * The rules for small screens that were added while rendering.
	 *
	 * @return string
	 */
	public function mobile_css() {
		$css = '';
		foreach ( $this->mobile as $selector => $rule ) {
			$css .= $selector . '{' . $rule . '}';
		}
		return $css;
	}

	/**
	 * CSS font stack of the email.
	 *
	 * @return string
	 */
	public function font() {
		return Fonts::stack( isset( $this->settings['font'] ) ? $this->settings['font'] : 'sans' );
	}

	/**
	 * Pixels available to the current block.
	 *
	 * @return int
	 */
	public function content_width() {
		return $this->content_width;
	}

	/**
	 * A link ready for an attribute: merge tags resolved, then escaped.
	 *
	 * @param string $value Stored link.
	 * @return string
	 */
	public function url( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		$value = $this->resolver->resolve( $value, Resolver::RAW, false );
		return false !== strpos( $value, '{{' ) ? esc_attr( $value ) : esc_url( $value );
	}
}
