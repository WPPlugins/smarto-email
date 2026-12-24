<?php
/**
 * Swaps the emails WordPress sends for their designs.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\SiteEmails;

use WP_Comment;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks only the emails that are switched on. When a design cannot be built the original email goes out.
 */
class Takeover {

	/**
	 * Composed comment emails of this request, by type and comment id.
	 *
	 * @var array
	 */
	private static $comments = array();

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'smarto_email_register_merge_tags', array( Tags::class, 'register' ) );
		add_filter( 'smarto_email_preview_data', array( Tags::class, 'preview_data' ) );

		$enabled = Store::enabled_keys();
		if ( ! $enabled ) {
			return;
		}

		$hooks = Notices::hooks() + array(
			'new_user'               => array( array( 'wp_new_user_notification_email', 'new_user', 2 ) ),
			'new_user_admin'         => array( array( 'wp_new_user_notification_email_admin', 'new_user_admin', 2 ) ),
			'password_reset'         => array( array( 'retrieve_password_notification_email', 'password_reset', 4 ) ),
			'password_changed'       => array( array( 'password_change_email', 'password_changed', 2 ) ),
			'password_changed_admin' => array( array( 'wp_password_change_notification_email', 'password_changed_admin', 2 ) ),
			'email_changed'          => array( array( 'email_change_email', 'email_changed', 3 ) ),
			'admin_email_changed'    => array( array( 'site_admin_email_change_email', 'admin_email_changed', 3 ) ),
			'comment_notification'   => array(
				array( 'comment_notification_text', 'notification_text', 2 ),
				array( 'comment_notification_subject', 'notification_subject', 2 ),
			),
			'comment_moderation'     => array(
				array( 'comment_moderation_text', 'moderation_text', 2 ),
				array( 'comment_moderation_subject', 'moderation_subject', 2 ),
			),
		);

		foreach ( $enabled as $key ) {
			if ( Types::OTHER === $key ) {
				Wrapper::boot();
				continue;
			}
			foreach ( isset( $hooks[ $key ] ) ? $hooks[ $key ] : array() as $hook ) {
				add_filter( $hook[0], is_array( $hook[1] ) ? $hook[1] : array( __CLASS__, $hook[1] ), 20, $hook[2] );
			}
		}
	}

	/**
	 * New account, to the user.
	 *
	 * @param array   $email Email parts.
	 * @param WP_User $user  The new user.
	 * @return array
	 */
	public static function new_user( $email, $user ) {
		if ( ! $user instanceof WP_User ) {
			return $email;
		}
		$link = '';
		if ( is_array( $email ) && isset( $email['message'] ) && preg_match_all( '#https?://[^\s<>]+#', (string) $email['message'], $matches ) ) {
			foreach ( $matches[0] as $url ) {
				if ( false !== strpos( $url, 'key=' ) ) {
					$link = $url;
					break;
				}
			}
		}
		$vars = self::account( $user ) + array( 'set_password_url' => '' !== $link ? $link : wp_lostpassword_url() );
		return self::swap( 'new_user', $email, $vars, $user );
	}

	/**
	 * New account, to the admin.
	 *
	 * @param array   $email Email parts.
	 * @param WP_User $user  The new user.
	 * @return array
	 */
	public static function new_user_admin( $email, $user ) {
		return $user instanceof WP_User ? self::swap( 'new_user_admin', $email, self::account( $user ) ) : $email;
	}

	/**
	 * Password reset link.
	 *
	 * @param array   $email      Email parts.
	 * @param string  $key        Reset key.
	 * @param string  $user_login Username.
	 * @param WP_User $user       The user.
	 * @return array
	 */
	public static function password_reset( $email, $key, $user_login, $user ) {
		if ( ! $user instanceof WP_User ) {
			return $email;
		}
		$link = network_site_url( 'wp-login.php?login=' . rawurlencode( $user_login ) . '&key=' . rawurlencode( $key ) . '&action=rp', 'login' ) . '&wp_lang=' . rawurlencode( get_user_locale( $user ) );
		$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$vars = self::account( $user ) + array(
			'reset_url'  => $link,
			'request_ip' => rest_is_ip_address( $ip ) ? $ip : '',
		);
		return self::swap( 'password_reset', $email, $vars, $user, false );
	}

	/**
	 * Password changed, to the user.
	 *
	 * @param array $email Email parts.
	 * @param array $user  The user as an array.
	 * @return array
	 */
	public static function password_changed( $email, $user ) {
		$user = self::user_of( $user );
		return $user ? self::swap( 'password_changed', $email, self::account( $user ), $user ) : $email;
	}

	/**
	 * Password changed, to the admin.
	 *
	 * @param array   $email Email parts.
	 * @param WP_User $user  The user.
	 * @return array
	 */
	public static function password_changed_admin( $email, $user ) {
		return $user instanceof WP_User ? self::swap( 'password_changed_admin', $email, self::account( $user ) ) : $email;
	}

	/**
	 * Email address changed, to the old address.
	 *
	 * @param array $email    Email parts.
	 * @param array $user     The user before the change.
	 * @param array $userdata The user after the change.
	 * @return array
	 */
	public static function email_changed( $email, $user, $userdata ) {
		$account = self::user_of( $user );
		if ( ! $account ) {
			return $email;
		}
		$vars = array(
			'old_email' => is_array( $user ) && isset( $user['user_email'] ) ? (string) $user['user_email'] : '',
			'new_email' => is_array( $userdata ) && isset( $userdata['user_email'] ) ? (string) $userdata['user_email'] : '',
		) + self::account( $account );
		return self::swap( 'email_changed', $email, $vars, $account );
	}

	/**
	 * Admin email of the site changed, to the old address.
	 *
	 * @param array  $email     Email parts.
	 * @param string $old_email Old address.
	 * @param string $new_email New address.
	 * @return array
	 */
	public static function admin_email_changed( $email, $old_email, $new_email ) {
		return self::swap(
			'admin_email_changed',
			$email,
			array(
				'old_email' => (string) $old_email,
				'new_email' => (string) $new_email,
			)
		);
	}

	/**
	 * New comment, body.
	 *
	 * @param string $message    Original text.
	 * @param int    $comment_id Comment id.
	 * @return string
	 */
	public static function notification_text( $message, $comment_id ) {
		$composed = self::comment( 'comment_notification', $comment_id );
		return $composed ? Delivery::mark( $composed['html'], $composed['text'] ) : $message;
	}

	/**
	 * New comment, subject.
	 *
	 * @param string $subject    Original subject.
	 * @param int    $comment_id Comment id.
	 * @return string
	 */
	public static function notification_subject( $subject, $comment_id ) {
		$composed = self::comment( 'comment_notification', $comment_id );
		return $composed && '' !== trim( $composed['subject'] ) ? $composed['subject'] : $subject;
	}

	/**
	 * Comment held for moderation, body.
	 *
	 * @param string $message    Original text.
	 * @param int    $comment_id Comment id.
	 * @return string
	 */
	public static function moderation_text( $message, $comment_id ) {
		$composed = self::comment( 'comment_moderation', $comment_id );
		return $composed ? Delivery::mark( $composed['html'], $composed['text'] ) : $message;
	}

	/**
	 * Comment held for moderation, subject.
	 *
	 * @param string $subject    Original subject.
	 * @param int    $comment_id Comment id.
	 * @return string
	 */
	public static function moderation_subject( $subject, $comment_id ) {
		$composed = self::comment( 'comment_moderation', $comment_id );
		return $composed && '' !== trim( $composed['subject'] ) ? $composed['subject'] : $subject;
	}

	/**
	 * Puts the design into the parts of an email.
	 *
	 * @param string       $key     Type key.
	 * @param mixed        $email   Email parts: to, subject, message, headers.
	 * @param array        $vars    Values of the tags.
	 * @param WP_User|null $user    The recipient, when it is one known user.
	 * @param bool         $sprintf Whether WordPress runs the subject through sprintf() afterwards.
	 * @return mixed
	 */
	private static function swap( $key, $email, array $vars, $user = null, $sprintf = true ) {
		if ( ! is_array( $email ) ) {
			return $email;
		}
		$composed = Composer::compose( $key, $vars, $user );
		if ( ! $composed ) {
			return $email;
		}
		if ( '' !== trim( $composed['subject'] ) ) {
			$email['subject'] = $sprintf ? str_replace( '%', '%%', $composed['subject'] ) : $composed['subject'];
		}
		$email['message'] = Delivery::mark( $composed['html'], $composed['text'] );
		return $email;
	}

	/**
	 * Tag values about an account.
	 *
	 * @param WP_User $user The user.
	 * @return array
	 */
	private static function account( WP_User $user ) {
		return array(
			'username'      => $user->user_login,
			'account_name'  => $user->display_name,
			'account_email' => $user->user_email,
			'login_url'     => wp_login_url(),
		);
	}

	/**
	 * The user behind the array WordPress hands to some filters.
	 *
	 * @param mixed $user User as an array.
	 * @return WP_User|null
	 */
	private static function user_of( $user ) {
		$found = is_array( $user ) && ! empty( $user['ID'] ) ? get_userdata( (int) $user['ID'] ) : null;
		return $found instanceof WP_User ? $found : null;
	}

	/**
	 * Composes a comment email once per comment.
	 *
	 * @param string $key        Type key.
	 * @param int    $comment_id Comment id.
	 * @return array|null
	 */
	private static function comment( $key, $comment_id ) {
		$comment_id = (int) $comment_id;
		if ( isset( self::$comments[ $key ] ) && array_key_exists( $comment_id, self::$comments[ $key ] ) ) {
			return self::$comments[ $key ][ $comment_id ];
		}

		$comment  = get_comment( $comment_id );
		$composed = null;
		if ( $comment instanceof WP_Comment ) {
			$post     = get_post( (int) $comment->comment_post_ID );
			$delete   = EMPTY_TRASH_DAYS ? 'trash' : 'delete';
			$composed = Composer::compose(
				$key,
				array(
					'post_title'           => $post ? wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES ) : '',
					'post_url'             => $post ? (string) get_permalink( $post ) : '',
					'comment_author'       => $comment->comment_author,
					'comment_author_email' => $comment->comment_author_email,
					'comment_content'      => wp_specialchars_decode( wp_strip_all_tags( $comment->comment_content ), ENT_QUOTES ),
					'comment_url'          => (string) get_comment_link( $comment ),
					'approve_url'          => admin_url( 'comment.php?action=approve&c=' . $comment_id . '#wpbody-content' ),
					'trash_url'            => admin_url( 'comment.php?action=' . $delete . '&c=' . $comment_id . '#wpbody-content' ),
					'spam_url'             => admin_url( 'comment.php?action=spam&c=' . $comment_id . '#wpbody-content' ),
					'moderation_url'       => admin_url( 'edit-comments.php?comment_status=moderated#wpbody-content' ),
				)
			);
		}

		self::$comments[ $key ][ $comment_id ] = $composed;
		return $composed;
	}
}
