<?php
/**
 * Admin menu and the page that holds the app.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Admin;

use WPSmarto\Email\Core\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the menu. Every screen renders the same root element; the app picks the screen.
 */
class Menu {

	const SLUG = 'smarto-email';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( Assets::class, 'enqueue' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'in_admin_header', array( __CLASS__, 'hide_notices' ), 1000 );
	}

	/**
	 * Page slug => screen key.
	 *
	 * @return array
	 */
	public static function pages() {
		$pages = array(
			self::SLUG                  => 'emails',
			self::SLUG . '-site-emails' => 'site-emails',
			self::SLUG . '-templates'   => 'templates',
			self::SLUG . '-campaigns'   => 'campaigns',
			self::SLUG . '-subscribers' => 'subscribers',
		);
		foreach ( array_keys( self::extra_screens() ) as $screen ) {
			$pages[ self::SLUG . '-' . $screen ] = $screen;
		}
		$pages[ self::SLUG . '-brand' ]    = 'brand';
		$pages[ self::SLUG . '-log' ]      = 'log';
		$pages[ self::SLUG . '-settings' ] = 'settings';
		return $pages;
	}

	/**
	 * Screens added by add-ons, shown after Subscribers.
	 *
	 * @return array Screen key => menu label.
	 */
	public static function extra_screens() {
		/**
		 * Filters the screens add-ons bring. The add-on registers the screen in the app with the "smartoEmail.screens" script filter.
		 *
		 * @param array $screens Screen key => menu label.
		 */
		$screens = apply_filters( 'smarto_email_screens', array() );
		$extra   = array();
		$taken   = array( 'emails', 'builder', 'site-emails', 'templates', 'campaigns', 'subscribers', 'brand', 'log', 'settings' );
		foreach ( is_array( $screens ) ? $screens : array() as $screen => $label ) {
			$screen = sanitize_key( $screen );
			if ( '' !== $screen && ! in_array( $screen, $taken, true ) ) {
				$extra[ $screen ] = (string) $label;
			}
		}
		return $extra;
	}

	/**
	 * The screen of the current request: emails, builder, site-emails, templates, campaigns, subscribers, brand, log, settings, or '' when not ours.
	 *
	 * @return string
	 */
	public static function current_screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reading which screen to show, nothing is changed.
		$page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$pages = self::pages();
		if ( ! isset( $pages[ $page ] ) ) {
			return '';
		}
		if ( self::SLUG === $page && ! empty( $_GET['email'] ) ) {
			return 'builder';
		}
		// phpcs:enable
		return $pages[ $page ];
	}

	/**
	 * The email being edited, or 0.
	 *
	 * @return int
	 */
	public static function current_email_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which email to open, nothing is changed.
		return isset( $_GET['email'] ) ? absint( wp_unslash( $_GET['email'] ) ) : 0;
	}

	/**
	 * Adds the menu pages.
	 */
	public static function register() {
		add_menu_page(
			__( 'Smarto Email', 'smarto-email' ),
			__( 'Smarto Email', 'smarto-email' ),
			Capabilities::MANAGE,
			self::SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-email-alt',
			58
		);

		$labels = array(
			'emails'      => __( 'Emails', 'smarto-email' ),
			'site-emails' => __( 'Site emails', 'smarto-email' ),
			'templates'   => __( 'Templates', 'smarto-email' ),
			'campaigns'   => __( 'Campaigns', 'smarto-email' ),
			'subscribers' => __( 'Subscribers', 'smarto-email' ),
			'brand'       => __( 'Brand', 'smarto-email' ),
			'log'         => __( 'Email log', 'smarto-email' ),
			'settings'    => __( 'Settings', 'smarto-email' ),
		) + self::extra_screens();
		foreach ( self::pages() as $slug => $screen ) {
			add_submenu_page( self::SLUG, $labels[ $screen ], $labels[ $screen ], Capabilities::MANAGE, $slug, array( __CLASS__, 'render' ) );
		}
	}

	/**
	 * Prints the app root.
	 */
	public static function render() {
		if ( ! Capabilities::can() ) {
			return;
		}
		echo '<div id="smarto-email-root" class="se-app">';
		if ( ! Assets::is_built() ) {
			echo '<p style="padding:24px">' . esc_html__( 'The Smarto Email admin app is missing its build folder. Reinstall the plugin.', 'smarto-email' ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Marks our screens so the styles can take over the page.
	 *
	 * @param string $classes Body classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		$screen = self::current_screen();
		if ( '' === $screen ) {
			return $classes;
		}
		$classes .= ' smarto-email-screen';
		if ( 'builder' === $screen ) {
			$classes .= ' smarto-email-builder';
		}
		return $classes;
	}

	/**
	 * Keeps other notices off our screens.
	 */
	public static function hide_notices() {
		if ( '' === self::current_screen() ) {
			return;
		}
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
		remove_all_actions( 'network_admin_notices' );
		remove_all_actions( 'user_admin_notices' );
	}
}
