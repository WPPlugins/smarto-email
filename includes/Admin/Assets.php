<?php
/**
 * Loads the admin app.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Admin;

use WPSmarto\Email\Brand\Kit;
use WPSmarto\Email\Looks\Library as Looks;
use WPSmarto\Email\MergeTags\Registry as Merge_Tags;
use WPSmarto\Email\Renderer\Fonts;
use WPSmarto\Email\SiteEmails\Store as Site_Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues the built app, its styles, the bundled fonts and the data it starts with.
 */
class Assets {

	const HANDLE = 'smarto-email-app';

	/**
	 * Whether build/ is present.
	 *
	 * @return bool
	 */
	public static function is_built() {
		return is_readable( SMARTO_EMAIL_PATH . 'build/index.asset.php' );
	}

	/**
	 * Enqueues everything on our screens only.
	 */
	public static function enqueue() {
		$screen = Menu::current_screen();
		if ( '' === $screen || ! self::is_built() ) {
			return;
		}

		$asset = require SMARTO_EMAIL_PATH . 'build/index.asset.php';

		if ( 'builder' === $screen || 'brand' === $screen ) {
			wp_enqueue_media();
		}

		wp_enqueue_style( self::HANDLE, SMARTO_EMAIL_URL . 'build/index.css', array(), $asset['version'] );
		wp_add_inline_style( self::HANDLE, self::font_faces() );

		wp_enqueue_script( self::HANDLE, SMARTO_EMAIL_URL . 'build/index.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( self::HANDLE, 'smarto-email' );
		wp_add_inline_script( self::HANDLE, 'window.smartoEmail = ' . wp_json_encode( self::data( $screen ) ) . ';', 'before' );
	}

	/**
	 * Data the app needs before its first request.
	 *
	 * @param string $screen Screen key.
	 * @return array
	 */
	private static function data( $screen ) {
		$user  = wp_get_current_user();
		$key   = 'builder' === $screen ? Site_Emails::key_of_email( Menu::current_email_id() ) : '';
		$pages = admin_url( 'admin.php?page=' . Menu::SLUG );
		$data  = array(
			'screen'    => $screen,
			'emailId'   => Menu::current_email_id(),
			'siteEmail' => $key,
			'version'   => SMARTO_EMAIL_VERSION,
			'urls'      => array(
				'emails'      => $pages,
				'siteEmails'  => $pages . '-site-emails',
				'templates'   => $pages . '-templates',
				'campaigns'   => $pages . '-campaigns',
				'subscribers' => $pages . '-subscribers',
				'brand'       => $pages . '-brand',
				'log'         => $pages . '-log',
				'settings'    => $pages . '-settings',
				'builder'     => $pages . '&email=',
				'back'        => '' !== $key ? $pages . '-site-emails' : $pages,
			),
			'assetsUrl' => SMARTO_EMAIL_URL . 'assets/',
			'looks'     => Looks::all(),
			'brand'     => self::brand(),
			'fonts'     => Fonts::stacks(),
			'mergeTags' => Merge_Tags::instance()->for_editor( $key ),
			'userEmail' => $user->user_email,
			'site'      => array(
				'name'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'timezone' => wp_timezone_string(),
				'offset'   => wp_timezone()->getOffset( new \DateTimeImmutable( 'now' ) ),
			),
			'sizeLimit' => \WPSmarto\Email\Renderer\Size_Check::LIMIT,
			'pro'       => Pro_Preview::data(),
			'ai'        => array(
				'server'  => defined( 'SMART_MCP_VERSION' ),
				'connect' => admin_url( 'admin.php?page=smart-mcp-connect' ),
				'install' => current_user_can( 'install_plugins' ) ? admin_url( 'plugin-install.php?tab=plugin-information&plugin=smarto-smart-mcp' ) : '',
			),
		);
		foreach ( array_keys( Menu::extra_screens() ) as $extra ) {
			$data['urls'][ $extra ] = $pages . '-' . $extra;
		}

		/**
		 * Filters the data handed to the admin app.
		 *
		 * @param array  $data   App data.
		 * @param string $screen Screen key.
		 */
		return apply_filters( 'smarto_email_app_data', $data, $screen );
	}

	/**
	 * What the builder needs of the brand kit.
	 *
	 * @return array
	 */
	private static function brand() {
		$kit = Kit::all();
		return array(
			'logo_url' => $kit['logo_url'],
			'logo_alt' => $kit['logo_alt'],
			'social'   => $kit['social'],
		);
	}

	/**
	 * The @font-face rules for the bundled interface fonts. No request leaves the site.
	 *
	 * @return string
	 */
	private static function font_faces() {
		$base = SMARTO_EMAIL_URL . 'assets/fonts/';
		return '@font-face{font-family:"Hanken Grotesk";font-style:normal;font-weight:100 900;font-display:swap;src:url("' . esc_url( $base . 'hanken-grotesk-latin.woff2' ) . '") format("woff2");}'
			. '@font-face{font-family:"JetBrains Mono";font-style:normal;font-weight:100 800;font-display:swap;src:url("' . esc_url( $base . 'jetbrains-mono-latin.woff2' ) . '") format("woff2");}';
	}
}
