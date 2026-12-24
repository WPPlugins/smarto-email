<?php
/**
 * The public pages of the newsletter: confirm, unsubscribe and the answer to a form sent without scripts.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WPSmarto\Email\Brand\Kit;
use WPSmarto\Email\Core\Settings;
use WPSmarto\Email\Tracking\Optout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers the links in confirmation and campaign emails. They work also when the plugin sends nothing anymore.
 * A plain link never unsubscribes on its own, because mail apps open links to check them. The visitor presses a button,
 * or the mail app sends the one-click request.
 */
class Pages {

	const STYLE = 'smarto-email-public';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'handle' ) );
	}

	/**
	 * Handles a request that carries one of the newsletter arguments.
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification -- public links inside sent emails and a public sign-up form; there is no session to verify. The token in the link is the proof.
		if ( isset( $_GET[ Subscription::CONFIRM_ARG ] ) ) {
			self::confirm( sanitize_text_field( wp_unslash( $_GET[ Subscription::CONFIRM_ARG ] ) ) );
		}
		if ( isset( $_GET[ Subscription::UNSUBSCRIBE_ARG ] ) ) {
			self::unsubscribe(
				sanitize_text_field( wp_unslash( $_GET[ Subscription::UNSUBSCRIBE_ARG ] ) ),
				isset( $_GET['c'] ) ? absint( wp_unslash( $_GET['c'] ) ) : 0
			);
		}
		if ( self::is_post() && isset( $_POST['smarto_email_subscribe'] ) ) {
			$result = Form::submit( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each field is cleaned in Form::submit().
			self::render( $result['ok'] ? __( 'Thank you', 'smarto-email' ) : __( 'That did not work', 'smarto-email' ), $result['message'] );
		}
		// phpcs:enable
	}

	/**
	 * Confirms a subscription.
	 *
	 * @param string $token Token of the subscriber.
	 */
	private static function confirm( $token ) {
		$thanks = self::text( 'page_confirmed_text', __( 'Thank you for confirming. You are on the list now.', 'smarto-email' ) );
		if ( 'preview' === $token ) {
			self::render( __( 'You are subscribed', 'smarto-email' ), $thanks );
		}
		$person = Subscription::confirm( $token );
		if ( ! $person ) {
			self::invalid();
		}
		if ( 'subscribed' === $person['status'] ) {
			self::render( __( 'You are subscribed', 'smarto-email' ), $thanks );
		}
		self::render( __( 'You are unsubscribed', 'smarto-email' ), __( 'This address was unsubscribed, so the confirmation link is not in use anymore.', 'smarto-email' ) );
	}

	/**
	 * Shows the unsubscribe page, or unsubscribes when the button or the mail app asks for it.
	 *
	 * @param string $token       Token of the subscriber.
	 * @param int    $campaign_id The campaign the link was in, or 0.
	 */
	private static function unsubscribe( $token, $campaign_id ) {
		$again = array(
			'action' => 'resubscribe',
			'label'  => __( 'Subscribe again', 'smarto-email' ),
			'quiet'  => true,
		);

		/* translators: %s: site name. */
		$ask  = self::text( 'page_unsubscribe_text', sprintf( __( 'You will stop getting emails from %s.', 'smarto-email' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) );
		$left = self::text( 'page_unsubscribed_text', __( 'You will not get these emails anymore. Changed your mind?', 'smarto-email' ) );

		if ( 'preview' === $token ) {
			if ( self::is_post() ) {
				self::render( __( 'You are unsubscribed', 'smarto-email' ), $left, $again );
			}
			self::render(
				__( 'Unsubscribe?', 'smarto-email' ),
				$ask,
				array(
					'action' => 'unsubscribe',
					'label'  => __( 'Unsubscribe', 'smarto-email' ),
				),
				200,
				__( 'This link is from a preview or a test and belongs to nobody, so nothing changes here.', 'smarto-email' )
			);
		}

		if ( self::is_post() ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see handle().
			$action = isset( $_POST['smarto_email_action'] ) ? sanitize_key( wp_unslash( $_POST['smarto_email_action'] ) ) : 'unsubscribe';
			if ( 'notrack' === $action || 'track' === $action ) {
				self::tracking( $token, 'notrack' === $action );
			}
			if ( 'resubscribe' === $action ) {
				if ( ! Subscription::resubscribe( $token ) ) {
					self::invalid();
				}
				self::render( __( 'You are subscribed again', 'smarto-email' ), __( 'Good to have you back.', 'smarto-email' ) );
			}
			if ( ! Subscription::unsubscribe( $token, $campaign_id ) ) {
				self::invalid();
			}
			self::render( __( 'You are unsubscribed', 'smarto-email' ), $left, $again );
		}

		$person = Subscribers::find_by_token( $token );
		if ( ! $person ) {
			self::invalid();
		}
		if ( 'unsubscribed' === $person['status'] ) {
			self::render( __( 'You are unsubscribed', 'smarto-email' ), __( 'This address does not get these emails. Changed your mind?', 'smarto-email' ), $again );
		}
		self::render(
			__( 'Unsubscribe?', 'smarto-email' ),
			$ask,
			array(
				'action' => 'unsubscribe',
				'label'  => __( 'Unsubscribe', 'smarto-email' ),
				'more'   => self::tracking_choice( $person['email'] ),
			)
		);
	}

	/**
	 * Stops or starts counting the opens and clicks of one person, as they asked on the unsubscribe page.
	 *
	 * @param string $token Token of the subscriber.
	 * @param bool   $stop  Whether to stop counting.
	 */
	private static function tracking( $token, $stop ) {
		$person = Subscribers::find_by_token( $token );
		if ( ! $person ) {
			self::invalid();
		}
		if ( $stop ) {
			Optout::add( $person['email'], 'person' );
			self::render(
				__( 'Opens and clicks are not counted', 'smarto-email' ),
				__( 'From now on the emails you get from this site carry nothing that counts whether you open them or which links you use.', 'smarto-email' ),
				array(
					'action' => 'track',
					'label'  => __( 'Count them again', 'smarto-email' ),
					'quiet'  => true,
				)
			);
		}
		Optout::remove( $person['email'] );
		self::render( __( 'Opens and clicks are counted again', 'smarto-email' ), __( 'Your choice is saved. You can change it any time through the unsubscribe link of an email.', 'smarto-email' ) );
	}

	/**
	 * The second button of the unsubscribe page: stop counting, or count again for someone who stopped it.
	 *
	 * @param string $email Address of the subscriber.
	 * @return array action and label, or an empty array when this site counts nothing.
	 */
	private static function tracking_choice( $email ) {
		if ( Optout::has( $email ) ) {
			return array(
				'action' => 'track',
				'label'  => __( 'Count my opens and clicks again', 'smarto-email' ),
			);
		}
		if ( Settings::get( 'log_enabled' ) && ( Settings::get( 'track_opens' ) || Settings::get( 'track_clicks' ) ) ) {
			return array(
				'action' => 'notrack',
				'label'  => __( 'Keep the emails, but do not count my opens and clicks', 'smarto-email' ),
			);
		}
		return array();
	}

	/**
	 * The page for a link that is not known.
	 */
	private static function invalid() {
		self::render( __( 'This link does not work anymore', 'smarto-email' ), __( 'It may be old or incomplete. Open the link from the newest email you got.', 'smarto-email' ), array(), 404 );
	}

	/**
	 * A text of a page: what the site owner wrote in the settings, or the built-in one.
	 *
	 * @param string $key      Setting key.
	 * @param string $fallback Built-in text.
	 * @return string
	 */
	private static function text( $key, $fallback ) {
		$own = trim( (string) Settings::get( $key ) );
		return '' !== $own ? $own : $fallback;
	}

	/**
	 * The look of the brand kit for the pages, when the site owner asked for it.
	 *
	 * @return array style (CSS custom properties), logo, alt and name. Empty values when the pages keep their own look.
	 */
	private static function brand() {
		$look = array(
			'style' => '',
			'logo'  => '',
			'alt'   => '',
			'name'  => '',
		);
		if ( ! Settings::get( 'pages_brand' ) ) {
			return $look;
		}
		$kit = Kit::all();
		foreach ( array( 'page', 'surface', 'text', 'accent', 'on_accent', 'line' ) as $key ) {
			$color = isset( $kit['colors'][ $key ] ) ? sanitize_hex_color( (string) $kit['colors'][ $key ] ) : '';
			if ( $color ) {
				$look['style'] .= '--smarto-email-' . str_replace( '_', '-', $key ) . ':' . $color . ';';
			}
		}
		$look['logo'] = (string) $kit['logo_url'];
		$look['name'] = (string) $kit['company_name'];
		$look['alt']  = '' !== $kit['logo_alt'] ? (string) $kit['logo_alt'] : $look['name'];
		return $look;
	}

	/**
	 * Whether the request is a POST.
	 *
	 * @return bool
	 */
	private static function is_post() {
		return isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];
	}

	/**
	 * Prints a small page of its own and stops.
	 *
	 * @param string $title   Heading.
	 * @param string $message Text below it.
	 * @param array  $button  Optional. action, label and quiet for a button that posts back to this address, and "more" for a second, quiet one.
	 * @param int    $status  Optional. HTTP status.
	 * @param string $note    Optional. Fine print below the buttons.
	 */
	private static function render( $title, $message, array $button = array(), $status = 200, $note = '' ) {
		status_header( $status );
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: no-referrer' );

		wp_register_style( self::STYLE, SMARTO_EMAIL_URL . 'assets/css/public.css', array(), SMARTO_EMAIL_VERSION );
		$look = self::brand();
		$site = '' !== $look['name'] ? $look['name'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $title . ' - ' . $site ); ?></title>
		<?php wp_print_styles( array( self::STYLE ) ); ?>
</head>
<body class="smarto-email-page<?php echo '' !== $look['style'] ? ' is-brand' : ''; ?>"<?php echo '' !== $look['style'] ? ' style="' . esc_attr( $look['style'] ) . '"' : ''; ?>>
<main class="smarto-email-card">
		<?php if ( '' !== $look['logo'] ) : ?>
	<p class="smarto-email-site"><img class="smarto-email-logo" src="<?php echo esc_url( $look['logo'] ); ?>" alt="<?php echo esc_attr( '' !== $look['alt'] ? $look['alt'] : $site ); ?>"></p>
		<?php else : ?>
	<p class="smarto-email-site"><?php echo esc_html( $site ); ?></p>
		<?php endif; ?>
	<h1><?php echo esc_html( $title ); ?></h1>
	<p class="smarto-email-text"><?php echo esc_html( $message ); ?></p>
		<?php if ( ! empty( $button['action'] ) ) : ?>
	<form method="post">
		<input type="hidden" name="smarto_email_action" value="<?php echo esc_attr( $button['action'] ); ?>">
		<button type="submit" class="<?php echo empty( $button['quiet'] ) ? 'smarto-email-button' : 'smarto-email-button is-quiet'; ?>"><?php echo esc_html( $button['label'] ); ?></button>
	</form>
		<?php endif; ?>
		<?php if ( ! empty( $button['more']['action'] ) ) : ?>
	<form method="post">
		<input type="hidden" name="smarto_email_action" value="<?php echo esc_attr( $button['more']['action'] ); ?>">
		<button type="submit" class="smarto-email-button is-quiet"><?php echo esc_html( $button['more']['label'] ); ?></button>
	</form>
		<?php endif; ?>
		<?php if ( '' !== $note ) : ?>
	<p class="smarto-email-note"><?php echo esc_html( $note ); ?></p>
		<?php endif; ?>
	<p class="smarto-email-back"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the site', 'smarto-email' ); ?></a></p>
</main>
</body>
</html>
		<?php
		exit;
	}
}
