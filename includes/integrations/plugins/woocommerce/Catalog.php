<?php
/**
 * The emails WooCommerce sends.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a short list of the WooCommerce emails in an option, so the list is known
 * without loading the WooCommerce mailer on every request. Emails that extensions add are listed too.
 */
class Catalog {

	const OPTION = 'smarto_email_wc_emails';

	/**
	 * Site email key of a WooCommerce email.
	 *
	 * @param string $id WooCommerce email id.
	 * @return string
	 */
	public static function key( $id ) {
		return 'wc_' . str_replace( '-', '_', sanitize_key( $id ) );
	}

	/**
	 * The saved list.
	 *
	 * @return array Entries by site email key: id, title, description, customer, manual, enabled.
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Reads the emails from WooCommerce and saves the list when it changed.
	 *
	 * @return array
	 */
	public static function refresh() {
		if ( ! function_exists( 'WC' ) || ! WC() || ! is_callable( array( WC(), 'mailer' ) ) ) {
			return self::all();
		}

		$list = array();
		foreach ( (array) WC()->mailer()->get_emails() as $email ) {
			if ( ! $email instanceof \WC_Email || empty( $email->id ) ) {
				continue;
			}
			$list[ self::key( $email->id ) ] = array(
				'id'          => (string) $email->id,
				'title'       => wp_strip_all_tags( (string) $email->get_title() ),
				'description' => wp_strip_all_tags( (string) $email->get_description() ),
				'customer'    => (bool) $email->is_customer_email(),
				'manual'      => (bool) $email->is_manual(),
				'enabled'     => (bool) $email->is_enabled(),
			);
		}

		if ( $list && $list !== self::all() ) {
			update_option( self::OPTION, $list );
		}
		return $list ? $list : self::all();
	}
}
