<?php
/**
 * Shape and defaults of an email document.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An email is settings plus rows > columns > blocks. This class is the one place that knows the defaults.
 */
class Schema {

	const VERSION = 1;

	const FONTS = array( 'sans', 'serif', 'mono' );
	const TONES = array( 'surface', 'tint', 'accent', 'custom' );

	const MIN_WIDTH   = 480;
	const MAX_WIDTH   = 720;
	const MAX_COLUMNS = 4;

	const HIDE = array( '', 'mobile', 'desktop' );

	/**
	 * Default colors (the Pine look).
	 *
	 * @return array
	 */
	public static function colors() {
		return array(
			'page'      => '#f1efe8',
			'surface'   => '#ffffff',
			'tint'      => '#efe9dc',
			'text'      => '#1d3a2f',
			'accent'    => '#1d3a2f',
			'on_accent' => '#ffffff',
			'line'      => '#ddd6c6',
		);
	}

	/**
	 * Default colors where the mail app shows emails dark.
	 *
	 * @return array
	 */
	public static function dark_colors() {
		return array(
			'page'      => '#141716',
			'surface'   => '#1c201e',
			'tint'      => '#252a27',
			'text'      => '#e9ece9',
			'accent'    => '#8fcbb0',
			'on_accent' => '#10201a',
			'line'      => '#343b37',
		);
	}

	/**
	 * Default email settings.
	 *
	 * @return array
	 */
	public static function settings() {
		return array(
			'width'     => 600,
			'font'      => 'sans',
			'look'      => 'pine',
			'preheader' => '',
			'sender'    => array(
				'name'     => '',
				'email'    => '',
				'reply_to' => '',
			),
			'tracking'  => 'on',
			'colors'    => self::colors(),
			'dark'      => array(
				'on'     => false,
				'colors' => self::dark_colors(),
			),
		);
	}

	/**
	 * Default row.
	 *
	 * @return array
	 */
	public static function row() {
		return array(
			'id'        => '',
			'tone'      => 'surface',
			'bg'        => '',
			'color'     => '',
			'padding_y' => 32,
			'padding_x' => 32,
			'stack'          => true,
			'hide'           => '',
			'mobile_padding' => -1,
			'condition'      => Condition::none(),
			'columns'        => array(),
		);
	}

	/**
	 * A document with no rows.
	 *
	 * @return array
	 */
	public static function blank() {
		return array(
			'schema_version' => self::VERSION,
			'settings'       => self::settings(),
			'rows'           => array(),
		);
	}
}
