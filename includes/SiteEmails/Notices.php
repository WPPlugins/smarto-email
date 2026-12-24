<?php
/**
 * Swaps the privacy, confirmation, update, recovery and network emails for their designs.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\SiteEmails;

use Throwable;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress filters only the text of most of these emails, so the subject travels with the design and is set when the email is sent.
 * When a design cannot be built the original email goes out.
 */
class Notices {

	/**
	 * The filters of each type: filter, callback and number of arguments.
	 *
	 * @return array
	 */
	public static function hooks() {
		$hooks = array(
			'privacy_confirm'         => array( 'user_request_action_email_content', 'privacy_confirm', 2 ),
			'privacy_confirmed_admin' => array( 'user_request_confirmed_email_content', 'privacy_confirmed_admin', 2 ),
			'privacy_export_ready'    => array( 'wp_privacy_personal_data_email_content', 'privacy_export_ready', 3 ),
			'privacy_erased'          => array( 'user_erasure_fulfillment_email_content', 'privacy_erased', 2 ),
			'user_email_confirm'      => array( 'new_user_email_content', 'user_email_confirm', 2 ),
			'admin_email_confirm'     => array( 'new_admin_email_content', 'admin_email_confirm', 2 ),
			'core_update'             => array( 'auto_core_update_email', 'core_update', 1 ),
			'plugin_theme_update'     => array( 'auto_plugin_theme_update_email', 'plugin_theme_update', 1 ),
			'recovery_mode'           => array( 'recovery_mode_email', 'recovery_mode', 2 ),
			'ms_signup_user'          => array( 'wpmu_signup_user_notification_email', 'ms_signup_user', 4 ),
			'ms_signup_site'          => array( 'wpmu_signup_blog_notification_email', 'ms_signup_site', 7 ),
			'ms_welcome_user'         => array( 'update_welcome_user_email', 'ms_welcome_user', 3 ),
			'ms_welcome_site'         => array( 'update_welcome_email', 'ms_welcome_site', 5 ),
			'ms_invite_user'          => array( 'invited_user_email', 'ms_invite_user', 4 ),
			'ms_admin_new_site'       => array( 'newblog_notify_siteadmin', 'ms_admin_new_site', 2 ),
			'ms_admin_new_user'       => array( 'newuser_notify_siteadmin', 'ms_admin_new_user', 2 ),
			'ms_admin_site_created'   => array( 'new_site_email', 'ms_admin_site_created', 3 ),
		);

		$list = array();
		foreach ( $hooks as $key => $hook ) {
			$list[ $key ] = array( array( $hook[0], array( __CLASS__, $hook[1] ), $hook[2] ) );
		}
		return $list;
	}

	/**
	 * Privacy request, the link to confirm it.
	 *
	 * @param string $content    Original text.
	 * @param array  $email_data Data of the request.
	 * @return string
	 */
	public static function privacy_confirm( $content, $email_data ) {
		$vars = array(
			'request_description' => self::value( $email_data, 'description' ),
			'confirm_url'         => self::value( $email_data, 'confirm_url' ),
		);
		return self::message( 'privacy_confirm', $vars, $content, self::requester( $email_data ) );
	}

	/**
	 * Privacy request confirmed, to the admin.
	 *
	 * @param string $content    Original text.
	 * @param array  $email_data Data of the request.
	 * @return string
	 */
	public static function privacy_confirmed_admin( $content, $email_data ) {
		$vars = array(
			'request_email'       => self::value( $email_data, 'user_email' ),
			'request_description' => self::value( $email_data, 'description' ),
			'manage_url'          => self::value( $email_data, 'manage_url' ),
		);
		return self::message( 'privacy_confirmed_admin', $vars, $content );
	}

	/**
	 * Personal data export, the download link.
	 *
	 * @param string $content    Original text.
	 * @param int    $request_id Request id.
	 * @param array  $email_data Data of the request.
	 * @return string
	 */
	public static function privacy_export_ready( $content, $request_id, $email_data = array() ) {
		$vars = array(
			'export_url'      => self::value( $email_data, 'export_file_url' ),
			'expiration_date' => self::value( $email_data, 'expiration_date' ),
		);
		return self::message( 'privacy_export_ready', $vars, $content, self::requester( $email_data ) );
	}

	/**
	 * Personal data erased.
	 *
	 * @param string $content    Original text.
	 * @param array  $email_data Data of the request.
	 * @return string
	 */
	public static function privacy_erased( $content, $email_data ) {
		$vars = array( 'privacy_policy_url' => self::value( $email_data, 'privacy_policy_url' ) );
		return self::message( 'privacy_erased', $vars, $content, self::requester( $email_data ) );
	}

	/**
	 * A user asked for a new email address, sent to the new address.
	 *
	 * @param string $content Original text.
	 * @param array  $change  Hash and new address.
	 * @return string
	 */
	public static function user_email_confirm( $content, $change ) {
		$hash = self::value( $change, 'hash' );
		$user = wp_get_current_user();
		if ( '' === $hash || ! $user->exists() ) {
			return $content;
		}
		$vars = array(
			'username'    => $user->user_login,
			'new_email'   => self::value( $change, 'newemail' ),
			'confirm_url' => self_admin_url( 'profile.php?newuseremail=' . rawurlencode( $hash ) ),
		);
		return self::message( 'user_email_confirm', $vars, $content, $user );
	}

	/**
	 * New admin email of the site, sent to the new address.
	 *
	 * @param string $content Original text.
	 * @param array  $change  Hash and new address.
	 * @return string
	 */
	public static function admin_email_confirm( $content, $change ) {
		$hash = self::value( $change, 'hash' );
		if ( '' === $hash ) {
			return $content;
		}
		$vars = array(
			'username'    => wp_get_current_user()->user_login,
			'new_email'   => self::value( $change, 'newemail' ),
			'confirm_url' => self_admin_url( 'options.php?adminhash=' . rawurlencode( $hash ) ),
		);
		return self::message( 'admin_email_confirm', $vars, $content );
	}

	/**
	 * Report of an automatic WordPress update.
	 *
	 * @param array $email Email parts: to, subject, body, headers.
	 * @return array
	 */
	public static function core_update( $email ) {
		return self::update( 'core_update', $email );
	}

	/**
	 * Report of automatic plugin and theme updates.
	 *
	 * @param array $email Email parts: to, subject, body, headers.
	 * @return array
	 */
	public static function plugin_theme_update( $email ) {
		return self::update( 'plugin_theme_update', $email );
	}

	/**
	 * The site hit a fatal error, with the recovery mode link.
	 *
	 * @param array  $email Email parts: to, subject, message, headers, attachments.
	 * @param string $url   Recovery mode link.
	 * @return array
	 */
	public static function recovery_mode( $email, $url = '' ) {
		if ( ! is_array( $email ) || empty( $email['message'] ) || ! is_string( $email['message'] ) ) {
			return $email;
		}
		try {
			$composed = Composer::compose(
				'recovery_mode',
				array(
					'recovery_url'     => (string) $url,
					'recovery_details' => trim( $email['message'] ),
				)
			);
			if ( ! $composed ) {
				return $email;
			}
			$designed = $email;
			if ( '' !== trim( $composed['subject'] ) ) {
				$designed['subject'] = str_replace( '%', '%%', $composed['subject'] );
			}
			$designed['message'] = Delivery::mark( $composed['html'], $composed['text'] );
			return $designed;
		} catch ( Throwable $error ) {
			return $email;
		}
	}

	/**
	 * Network: activate a new account.
	 *
	 * @param string $content    Original text, a format with the link as its value.
	 * @param string $user_login Username.
	 * @param string $user_email Email address.
	 * @param string $key        Activation key.
	 * @return string
	 */
	public static function ms_signup_user( $content, $user_login, $user_email, $key ) {
		$vars = array(
			'username'      => (string) $user_login,
			'account_email' => (string) $user_email,
			'activate_url'  => network_site_url( 'wp-activate.php?key=' . rawurlencode( (string) $key ) ),
		);
		return self::message( 'ms_signup_user', $vars, $content, null, true );
	}

	/**
	 * Network: activate a new site.
	 *
	 * @param string $content    Original text, a format with the links as its values.
	 * @param string $domain     Domain of the site.
	 * @param string $path       Path of the site.
	 * @param string $title      Title of the site.
	 * @param string $user_login Username.
	 * @param string $user_email Email address.
	 * @param string $key        Activation key.
	 * @return string
	 */
	public static function ms_signup_site( $content, $domain, $path, $title, $user_login, $user_email, $key ) {
		$query = 'wp-activate.php?key=' . rawurlencode( (string) $key );
		$own   = is_subdomain_install() && 1 === get_current_network_id();
		$vars  = array(
			'username'       => (string) $user_login,
			'account_email'  => (string) $user_email,
			'new_site_title' => wp_specialchars_decode( wp_unslash( (string) $title ), ENT_QUOTES ),
			'new_site_url'   => esc_url_raw( 'http://' . $domain . $path ),
			'activate_url'   => $own ? esc_url_raw( 'http://' . $domain . $path . $query ) : network_site_url( $query ),
		);
		return self::message( 'ms_signup_site', $vars, $content, null, true );
	}

	/**
	 * Network: a new account is ready.
	 *
	 * @param string $content  Original text.
	 * @param int    $user_id  User id.
	 * @param string $password Password.
	 * @return string
	 */
	public static function ms_welcome_user( $content, $user_id, $password ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user instanceof WP_User ) {
			return $content;
		}
		$vars = array(
			'username'  => $user->user_login,
			'password'  => (string) $password,
			'login_url' => wp_login_url(),
		);
		return self::message( 'ms_welcome_user', $vars, $content, $user );
	}

	/**
	 * Network: a new site is ready.
	 *
	 * @param string $content  Original text.
	 * @param int    $blog_id  Site id.
	 * @param int    $user_id  User id.
	 * @param string $password Password.
	 * @param string $title    Title of the site.
	 * @return string
	 */
	public static function ms_welcome_site( $content, $blog_id, $user_id, $password, $title ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user instanceof WP_User ) {
			return $content;
		}
		$url  = (string) get_blogaddress_by_id( (int) $blog_id );
		$vars = array(
			'username'       => $user->user_login,
			'password'       => (string) $password,
			'new_site_title' => wp_specialchars_decode( wp_unslash( (string) $title ), ENT_QUOTES ),
			'new_site_url'   => $url,
			'login_url'      => $url . 'wp-login.php',
		);
		return self::message( 'ms_welcome_site', $vars, $content, $user );
	}

	/**
	 * Network: an existing user is invited to a site.
	 *
	 * @param array  $email   Email parts: to, subject, message, headers.
	 * @param int    $user_id The invited user.
	 * @param array  $role    Role the user gets.
	 * @param string $key     Key of the invitation.
	 * @return array
	 */
	public static function ms_invite_user( $email, $user_id = 0, $role = array(), $key = '' ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user instanceof WP_User || '' === (string) $key ) {
			return $email;
		}
		$vars = array(
			'username'   => $user->user_login,
			'role_name'  => wp_specialchars_decode( translate_user_role( self::value( $role, 'name' ) ), ENT_QUOTES ),
			'accept_url' => home_url( '/newbloguser/' . rawurlencode( (string) $key ) . '/' ),
		);
		return self::parts( 'ms_invite_user', $vars, $email, $user );
	}

	/**
	 * Network: a person signed up for a site, to the network admin.
	 *
	 * @param string $content Original text.
	 * @param int    $blog_id Site id.
	 * @return string
	 */
	public static function ms_admin_new_site( $content, $blog_id = 0 ) {
		$blog_id = (int) $blog_id;
		if ( ! $blog_id ) {
			return $content;
		}
		$vars = array(
			'new_site_title' => wp_specialchars_decode( (string) get_blog_option( $blog_id, 'blogname' ), ENT_QUOTES ),
			'new_site_url'   => (string) get_site_url( $blog_id ),
			'remote_ip'      => self::remote_ip(),
			'manage_url'     => network_admin_url( 'site-info.php?id=' . $blog_id ),
			'settings_url'   => network_admin_url( 'settings.php' ),
		);
		return self::message( 'ms_admin_new_site', $vars, $content );
	}

	/**
	 * Network: a person signed up for an account, to the network admin.
	 *
	 * @param string  $content Original text.
	 * @param WP_User $user    The new user.
	 * @return string
	 */
	public static function ms_admin_new_user( $content, $user = null ) {
		if ( ! $user instanceof WP_User ) {
			return $content;
		}
		$vars = array(
			'username'      => $user->user_login,
			'account_email' => $user->user_email,
			'remote_ip'     => self::remote_ip(),
			'manage_url'    => network_admin_url( 'user-edit.php?user_id=' . $user->ID ),
			'settings_url'  => network_admin_url( 'settings.php' ),
		);
		return self::message( 'ms_admin_new_user', $vars, $content );
	}

	/**
	 * Network: a site was added in the network admin, to the network admin.
	 *
	 * @param array    $email Email parts: to, subject, message, headers.
	 * @param \WP_Site $site  The new site.
	 * @param WP_User  $user  The admin of the new site.
	 * @return array
	 */
	public static function ms_admin_site_created( $email, $site = null, $user = null ) {
		if ( ! $site instanceof \WP_Site ) {
			return $email;
		}
		$vars = array(
			'username'       => $user instanceof WP_User ? $user->user_login : '',
			'new_site_title' => wp_specialchars_decode( (string) $site->blogname, ENT_QUOTES ),
			'new_site_url'   => (string) get_site_url( (int) $site->id ),
			'manage_url'     => network_admin_url( 'site-info.php?id=' . (int) $site->id ),
		);
		return self::parts( 'ms_admin_site_created', $vars, $email );
	}

	/**
	 * Puts the design into an email WordPress hands over as parts, with the text named "message".
	 *
	 * @param string       $key   Type key.
	 * @param array        $vars  Values of the tags.
	 * @param mixed        $email Email parts.
	 * @param WP_User|null $user  The recipient, when it is one known user.
	 * @return mixed
	 */
	private static function parts( $key, array $vars, $email, $user = null ) {
		if ( ! is_array( $email ) || empty( $email['message'] ) || ! is_string( $email['message'] ) ) {
			return $email;
		}
		try {
			$composed = Composer::compose( $key, $vars, $user );
		} catch ( Throwable $error ) {
			return $email;
		}
		if ( ! $composed ) {
			return $email;
		}
		if ( '' !== trim( $composed['subject'] ) ) {
			$email['subject'] = $composed['subject'];
		}
		$email['message'] = Delivery::mark( $composed['html'], $composed['text'] );
		return $email;
	}

	/**
	 * The address the request came from, as WordPress puts it into its own notices.
	 *
	 * @return string
	 */
	private static function remote_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return false !== filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	/**
	 * The designed message with its subject, or the original text.
	 *
	 * @param string       $key      Type key.
	 * @param array        $vars     Values of the tags.
	 * @param mixed        $original Original text.
	 * @param WP_User|null $user     The recipient, when it is one known user.
	 * @param bool         $format   Whether WordPress runs the text through sprintf() afterwards.
	 * @return mixed
	 */
	private static function message( $key, array $vars, $original, $user = null, $format = false ) {
		$composed = Composer::compose( $key, $vars, $user );
		if ( ! $composed ) {
			return $original;
		}
		$message = Delivery::mark( $composed['html'], $composed['text'], 'site_email', $composed['subject'] );
		return $format ? str_replace( '%', '%%', $message ) : $message;
	}

	/**
	 * Puts the design into an update report. WordPress names the text of these emails "body".
	 *
	 * @param string $key   Type key.
	 * @param mixed  $email Email parts.
	 * @return mixed
	 */
	private static function update( $key, $email ) {
		if ( ! is_array( $email ) || empty( $email['body'] ) || ! is_string( $email['body'] ) ) {
			return $email;
		}
		$composed = Composer::compose(
			$key,
			array(
				'update_subject' => wp_specialchars_decode( isset( $email['subject'] ) ? (string) $email['subject'] : '', ENT_QUOTES ),
				'update_details' => trim( $email['body'] ),
			)
		);
		if ( ! $composed ) {
			return $email;
		}
		if ( '' !== trim( $composed['subject'] ) ) {
			$email['subject'] = $composed['subject'];
		}
		$email['body'] = Delivery::mark( $composed['html'], $composed['text'] );
		return $email;
	}

	/**
	 * One text value of the data WordPress hands to a filter.
	 *
	 * @param mixed  $data Data.
	 * @param string $name Key.
	 * @return string
	 */
	private static function value( $data, $name ) {
		return is_array( $data ) && isset( $data[ $name ] ) && is_scalar( $data[ $name ] ) ? (string) $data[ $name ] : '';
	}

	/**
	 * The user who made a privacy request, when they have an account.
	 *
	 * @param mixed $email_data Data of the request.
	 * @return WP_User|null
	 */
	private static function requester( $email_data ) {
		$request = is_array( $email_data ) && isset( $email_data['request'] ) ? $email_data['request'] : null;
		$user    = is_object( $request ) && ! empty( $request->user_id ) ? get_userdata( (int) $request->user_id ) : null;
		return $user instanceof WP_User ? $user : null;
	}
}
