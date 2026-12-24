<?php
/**
 * Starting designs of the WooCommerce emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce;

use WPSmarto\Email\SiteEmails\Designs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What each WooCommerce email holds before anyone edits it. Emails we do not know,
 * such as those of extensions, start with the heading and the content WooCommerce made.
 */
class Starting_Designs {

	/**
	 * Starting subjects of the emails we know, by WooCommerce email id.
	 *
	 * @return array
	 */
	public static function subjects() {
		return array(
			'new_order'                         => __( 'New order #{{order_number}} on {{site_name}}', 'smarto-email' ),
			'cancelled_order'                   => __( 'Order #{{order_number}} was cancelled', 'smarto-email' ),
			'failed_order'                      => __( 'Order #{{order_number}} failed', 'smarto-email' ),
			'customer_on_hold_order'            => __( 'We have your {{site_name}} order #{{order_number}}', 'smarto-email' ),
			'customer_processing_order'         => __( 'Your {{site_name}} order #{{order_number}} is confirmed', 'smarto-email' ),
			'customer_completed_order'          => __( 'Your {{site_name}} order #{{order_number}} is complete', 'smarto-email' ),
			'customer_refunded_order'           => __( 'Your {{site_name}} order #{{order_number}} was refunded', 'smarto-email' ),
			'customer_partially_refunded_order' => __( 'A refund for your {{site_name}} order #{{order_number}}', 'smarto-email' ),
			'customer_invoice'                  => __( 'Details of your {{site_name}} order #{{order_number}}', 'smarto-email' ),
			'customer_note'                     => __( 'A note about your {{site_name}} order #{{order_number}}', 'smarto-email' ),
			'customer_failed_order'             => __( 'The payment for your {{site_name}} order #{{order_number}} did not go through', 'smarto-email' ),
			'customer_cancelled_order'          => __( 'Your {{site_name}} order #{{order_number}} was cancelled', 'smarto-email' ),
			'customer_reset_password'           => __( 'Reset your {{site_name}} password', 'smarto-email' ),
			'customer_new_account'              => __( 'Your {{site_name}} account is ready', 'smarto-email' ),
		);
	}

	/**
	 * The blocks that show an order.
	 *
	 * @param bool $addresses Whether the addresses are part of it.
	 * @return array
	 */
	private static function order( $addresses = true ) {
		$blocks = array(
			Designs::block( 'wc-order-extras', array( 'part' => 'before' ) ),
			Designs::block( 'wc-order-items' ),
			Designs::block( 'wc-order-totals' ),
			Designs::block( 'wc-order-extras', array( 'part' => 'after' ) ),
		);
		if ( $addresses ) {
			$blocks[] = Designs::block( 'wc-order-addresses' );
		}
		return $blocks;
	}

	/**
	 * The blocks of one email.
	 *
	 * @param string $id WooCommerce email id.
	 * @return array top, quote and bottom, each a list of blocks.
	 */
	public static function content( $id ) {
		$hello  = __( 'Hi {{customer_first_name}},', 'smarto-email' );
		$thanks = Designs::note( __( 'Thanks for shopping with {{site_name}}.', 'smarto-email' ) );
		$view   = Designs::button( __( 'View your order', 'smarto-email' ), '{{order_url}}' );
		$open   = Designs::button( __( 'Open the order', 'smarto-email' ), '{{order_admin_url}}' );
		$placed = __( 'Order #{{order_number}}, placed on {{order_date}}', 'smarto-email' );
		$small  = array(
			'size'           => 13,
			'padding_bottom' => 20,
		);

		switch ( $id ) {
			case 'new_order':
				return array(
					'top'    => array(
						Designs::heading( __( 'New order #{{order_number}}', 'smarto-email' ) ),
						Designs::text( __( '{{customer_full_name}} placed an order on {{order_date}}. The total is <strong>{{order_total}}</strong>.', 'smarto-email' ) ),
						$open,
					),
					'bottom' => self::order(),
				);

			case 'cancelled_order':
				return array(
					'top'    => array(
						Designs::heading( __( 'Order #{{order_number}} was cancelled', 'smarto-email' ) ),
						Designs::text( __( 'The order of {{customer_full_name}} from {{order_date}} was cancelled.', 'smarto-email' ) ),
						$open,
					),
					'bottom' => self::order(),
				);

			case 'failed_order':
				return array(
					'top'    => array(
						Designs::heading( __( 'Order #{{order_number}} failed', 'smarto-email' ) ),
						Designs::text( __( 'The payment for the order of {{customer_full_name}} did not go through.', 'smarto-email' ) ),
						$open,
					),
					'bottom' => self::order(),
				);

			case 'customer_on_hold_order':
				return array(
					'top'    => array(
						Designs::heading( __( 'We have your order', 'smarto-email' ) ),
						Designs::text( $hello ),
						Designs::text( __( 'Thanks for your order. It is on hold until we confirm that the payment arrived.', 'smarto-email' ) ),
						Designs::text( $placed, $small ),
					),
					'bottom' => array_merge( self::order(), array( $thanks ) ),
				);

			case 'customer_processing_order':
				return array(
					'top'    => array(
						Designs::heading( __( 'Thanks for your order', 'smarto-email' ) ),
						Designs::text( $hello ),
						Designs::text( __( 'We have your order and are getting it ready. Here is what you bought.', 'smarto-email' ) ),
						Designs::text( $placed, $small ),
						$view,
					),
					'bottom' => array_merge( self::order(), array( $thanks ) ),
				);

			case 'customer_completed_order':
				return array(
					'top'    => array(
						Designs::heading( __( 'Your order is complete', 'smarto-email' ) ),
						Designs::text( $hello ),
						Designs::text( __( 'We have finished your order. We hope you enjoy it.', 'smarto-email' ) ),
						Designs::text( $placed, $small ),
						$view,
					),
					'bottom' => array_merge( self::order(), array( $thanks ) ),
				);

			case 'customer_refunded_order':
			case 'customer_partially_refunded_order':
				return array(
					'top'    => array(
						Designs::heading( __( 'Your refund is on its way', 'smarto-email' ) ),
						Designs::text( $hello ),
						Designs::text( __( 'We refunded <strong>{{refund_amount}}</strong> for your order #{{order_number}}. It can take a few days to show on your statement.', 'smarto-email' ) ),
					),
					'bottom' => self::order( false ),
				);

			case 'customer_invoice':
				return array(
					'top'    => array(
						Designs::heading( __( 'Your order details', 'smarto-email' ) ),
						Designs::text( $hello ),
						Designs::text( __( 'Here are the details of your order #{{order_number}} from {{order_date}}. If it still needs a payment, the button takes you to the payment page.', 'smarto-email' ) ),
						Designs::button( __( 'Open your order', 'smarto-email' ), '{{pay_url}}' ),
					),
					'bottom' => self::order(),
				);

			case 'customer_note':
				return array(
					'top'    => array(
						Designs::heading( __( 'A note about your order', 'smarto-email' ) ),
						Designs::text( $hello ),
						Designs::text( __( 'We added a note to your order #{{order_number}}:', 'smarto-email' ), array( 'padding_bottom' => 0 ) ),
					),
					'quote'  => array( Designs::text( '{{order_note}}', array( 'padding_bottom' => 0 ) ) ),
					'bottom' => self::order( false ),
				);

			case 'customer_failed_order':
				return array(
					'top'    => array(
						Designs::heading( __( 'Your payment did not go through', 'smarto-email' ) ),
						Designs::text( $hello ),
						Designs::text( __( 'We could not take the payment for your order #{{order_number}}. Your items are still saved, so you can try again.', 'smarto-email' ) ),
						Designs::button( __( 'Try the payment again', 'smarto-email' ), '{{pay_url}}' ),
					),
					'bottom' => self::order( false ),
				);

			case 'customer_cancelled_order':
				return array(
					'top'    => array(
						Designs::heading( __( 'Your order was cancelled', 'smarto-email' ) ),
						Designs::text( $hello ),
						Designs::text( __( 'Your order #{{order_number}} from {{order_date}} was cancelled. If you paid for it already and have a question, reply to this email.', 'smarto-email' ) ),
					),
					'bottom' => self::order( false ),
				);

			case 'customer_reset_password':
				return array(
					'top' => array(
						Designs::heading( __( 'Reset your password', 'smarto-email' ) ),
						Designs::text( __( 'Someone asked for a new password for the account <strong>{{username}}</strong> on {{site_name}}.', 'smarto-email' ) ),
						Designs::button( __( 'Choose a new password', 'smarto-email' ), '{{reset_url}}' ),
						Designs::note( __( 'If this was not you, ignore this email and nothing will change.', 'smarto-email' ) ),
					),
				);

			case 'customer_new_account':
				return array(
					'top' => array(
						Designs::heading( __( 'Welcome to {{site_name}}', 'smarto-email' ) ),
						Designs::text( $hello ),
						Designs::text( __( 'Your account is ready. Your username is <strong>{{username}}</strong>.', 'smarto-email' ) ),
						Designs::button( __( 'Open your account', 'smarto-email' ), '{{set_password_url}}' ),
						Designs::note( __( 'In your account you can see your orders, change your addresses and update your password.', 'smarto-email' ) ),
					),
				);
		}

		return array(
			'top' => array(
				Designs::heading( '{{email_heading}}' ),
				Designs::block( 'wc-email-content' ),
			),
		);
	}
}
