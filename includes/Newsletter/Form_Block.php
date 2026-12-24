<?php
/**
 * The sign-up form as a block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WPSmarto\Email\Core\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block smarto-email/form. It prints the same form as the shortcode, set up in the sidebar of the editor.
 */
class Form_Block {

	const FOLDER = 'build/editor-blocks/form';
	const SCRIPT = 'smarto-email-form-editor-script';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
	}

	/**
	 * Registers the block.
	 */
	public static function register() {
		if ( ! is_readable( SMARTO_EMAIL_PATH . self::FOLDER . '/block.json' ) ) {
			return;
		}
		register_block_type(
			SMARTO_EMAIL_PATH . self::FOLDER,
			array( 'render_callback' => array( __CLASS__, 'render' ) )
		);
	}

	/**
	 * Prints the block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$names      = array(
			'emailLabel' => 'email_label',
			'firstLabel' => 'first_label',
			'lastLabel'  => 'last_label',
			'textColor'  => 'text_color',
		);
		$atts       = array();
		foreach ( $attributes as $key => $value ) {
			$key = isset( $names[ $key ] ) ? $names[ $key ] : $key;
			if ( 'lists' === $key ) {
				$value = implode( ',', Lists::ids( is_array( $value ) ? $value : array() ) );
			} elseif ( 'fields' === $key ) {
				$value = implode( ',', Fields::keys( is_array( $value ) ? $value : array() ) );
			} elseif ( is_bool( $value ) ) {
				$value = $value ? 'yes' : 'no';
			}
			if ( is_scalar( $value ) ) {
				$atts[ $key ] = (string) $value;
			}
		}
		$form = Form::render( $atts );
		return '<div ' . get_block_wrapper_attributes() . '>' . $form . '</div>';
	}

	/**
	 * Hands the lists to the block in the editor, for people who may manage the emails.
	 */
	public static function editor_data() {
		if ( ! wp_script_is( self::SCRIPT, 'registered' ) ) {
			return;
		}
		$lists = array();
		if ( Capabilities::can() ) {
			foreach ( Lists::all() as $list ) {
				$lists[] = array(
					'id'   => (int) $list['id'],
					'name' => (string) $list['name'],
				);
			}
		}
		wp_add_inline_script(
			self::SCRIPT,
			'window.smartoEmailForm = ' . wp_json_encode(
				array(
					'lists'  => $lists,
					'fields' => Capabilities::can() ? Fields::all() : array(),
					'manage' => Capabilities::can(),
				)
			) . ';',
			'before'
		);
	}
}
