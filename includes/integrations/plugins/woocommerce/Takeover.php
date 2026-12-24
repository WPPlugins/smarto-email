<?php
/**
 * Sends our design in place of a WooCommerce email.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce;

use WPSmarto\Email\SiteEmails\Composer;
use WPSmarto\Email\SiteEmails\Delivery;
use WPSmarto\Email\SiteEmails\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce still decides when an email goes out, to whom and with which attachments.
 * Only the subject and the body are swapped, and only for emails that are switched on.
 */
class Takeover {

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_filter( 'woocommerce_mail_callback_params', array( __CLASS__, 'swap' ), 20, 2 );
	}

	/**
	 * Swaps the subject and the body.
	 *
	 * @param mixed $params To, subject, message, headers and attachments.
	 * @param mixed $email  The WooCommerce email being sent.
	 * @return mixed
	 */
	public static function swap( $params, $email = null ) {
		if ( ! is_array( $params ) || ! isset( $params[0], $params[1], $params[2] ) || ! $email instanceof \WC_Email || empty( $email->id ) ) {
			return $params;
		}
		$key = Catalog::key( $email->id );
		if ( ! Store::is_enabled( $key ) ) {
			return $params;
		}

		try {
			$vars   = Order_Tags::email_values( $email, (string) $params[1] );
			$object = isset( $email->object ) ? $email->object : null;
			$extra  = array( 'wc_email' => $email );
			$user   = null;

			if ( $object instanceof \WC_Order ) {
				$extra['wc_order'] = $object;
				if ( $email->is_customer_email() && $object->get_user_id() ) {
					$found = get_userdata( $object->get_user_id() );
					$user  = $found ? $found : null;
				}
			} elseif ( $object instanceof \WP_User ) {
				$user = $object;
			}

			$composed = Composer::compose( $key, $vars, $user, false, $extra );
		} catch ( \Throwable $error ) {
			return $params;
		}

		if ( ! $composed ) {
			return $params;
		}
		if ( '' !== trim( $composed['subject'] ) ) {
			$params[1] = $composed['subject'];
		}
		$params[2] = Delivery::mark( $composed['html'], $composed['text'], 'woocommerce' );
		return $params;
	}
}
