<?php
/**
 * Boots the plugin.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Core;

use WPSmarto\Email\Abilities\Abilities;
use WPSmarto\Email\Admin\Menu;
use WPSmarto\Email\Admin\Pro_Preview;
use WPSmarto\Email\Blocks\Countdown_Timer;
use WPSmarto\Email\Brand\Kit;
use WPSmarto\Email\Brand\Rest_Routes as Brand_Routes;
use WPSmarto\Email\Content\Rest_Routes as Content_Routes;
use WPSmarto\Email\Emails\Post_Type;
use WPSmarto\Email\Emails\Rest_Routes as Emails_Routes;
use WPSmarto\Email\Log\Alerts;
use WPSmarto\Email\Log\Logger;
use WPSmarto\Email\Log\Rest_Routes as Log_Routes;
use WPSmarto\Email\Log\Retention;
use WPSmarto\Email\MergeTags\Registry as Merge_Tags;
use WPSmarto\Email\Newsletter\Campaigns_Routes;
use WPSmarto\Email\Newsletter\Dispatcher;
use WPSmarto\Email\Newsletter\Form;
use WPSmarto\Email\Newsletter\Form_Block;
use WPSmarto\Email\Newsletter\Lists_Routes;
use WPSmarto\Email\Newsletter\Pages;
use WPSmarto\Email\Newsletter\Privacy;
use WPSmarto\Email\Newsletter\Segments_Routes;
use WPSmarto\Email\Newsletter\Subscribers_Routes;
use WPSmarto\Email\Newsletter\Tags as Newsletter_Tags;
use WPSmarto\Email\Newsletter\User_Sync;
use WPSmarto\Email\Saved\Rest_Routes as Saved_Routes;
use WPSmarto\Email\Sending\Identity;
use WPSmarto\Email\Tracking\Endpoint;
use WPSmarto\Email\Tracking\Rest_Routes as Tracking_Routes;
use WPSmarto\Email\Tracking\Tracker;
use WPSmarto\Email\SiteEmails\Rest_Routes as Site_Emails_Routes;
use WPSmarto\Email\SiteEmails\Takeover;
use WPSmarto\Email\Templates\Rest_Routes as Templates_Routes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires every feature to WordPress. Features register themselves here and nowhere else.
 */
class Plugin {

	/**
	 * Runs on plugins_loaded.
	 */
	public static function boot() {
		Installer::maybe_upgrade();

		add_action( 'init', array( Post_Type::class, 'register' ) );
		add_action( 'init', array( Merge_Tags::class, 'boot' ), 5 );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );

		Kit::boot();
		Abilities::boot();
		Integrations::boot();
		Takeover::boot();
		Identity::boot();
		Alerts::boot();
		Retention::boot();
		Endpoint::boot();
		Countdown_Timer::boot();
		Dispatcher::boot();
		Pages::boot();
		Form::boot();
		Form_Block::boot();
		Newsletter_Tags::boot();
		Privacy::boot();
		User_Sync::boot();
		if ( Settings::get( 'log_enabled' ) ) {
			Logger::boot();
			Tracker::boot();
		}

		if ( is_admin() ) {
			Menu::boot();
			Pro_Preview::boot();
		}

		/**
		 * Fires when Smarto Email has loaded. Add-ons hook in here.
		 */
		do_action( 'smarto_email_loaded' );
	}

	/**
	 * Registers the REST routes of every feature.
	 */
	public static function register_routes() {
		( new Emails_Routes() )->register();
		( new Templates_Routes() )->register();
		( new Site_Emails_Routes() )->register();
		( new Brand_Routes() )->register();
		( new Log_Routes() )->register();
		( new Tracking_Routes() )->register();
		( new Subscribers_Routes() )->register();
		( new Lists_Routes() )->register();
		( new Segments_Routes() )->register();
		( new Campaigns_Routes() )->register();
		( new Settings_Routes() )->register();
		( new Content_Routes() )->register();
		( new Saved_Routes() )->register();
	}
}
