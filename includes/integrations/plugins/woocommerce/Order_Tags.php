<?php
/**
 * Merge tags of the WooCommerce emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Names, values and samples of the tags about an order, an account and the email itself.
 */
class Order_Tags {

	/**
	 * Tags about an order.
	 *
	 * @return array Tag => label.
	 */
	public static function order_labels() {
		return array(
			'order_number'        => __( 'Order number', 'smarto-email' ),
			'order_date'          => __( 'Order date', 'smarto-email' ),
			'order_total'         => __( 'Order total', 'smarto-email' ),
			'order_status'        => __( 'Order status', 'smarto-email' ),
			'payment_method'      => __( 'Payment method', 'smarto-email' ),
			'shipping_method'     => __( 'Shipping method', 'smarto-email' ),
			'customer_first_name' => __( 'Customer first name', 'smarto-email' ),
			'customer_last_name'  => __( 'Customer last name', 'smarto-email' ),
			'customer_full_name'  => __( 'Customer full name', 'smarto-email' ),
			'customer_email'      => __( 'Customer email', 'smarto-email' ),
			'billing_address'     => __( 'Billing address', 'smarto-email' ),
			'shipping_address'    => __( 'Shipping address', 'smarto-email' ),
			'customer_note'       => __( 'Note the customer left at checkout', 'smarto-email' ),
			'order_url'           => __( 'Order page link', 'smarto-email' ),
			'pay_url'             => __( 'Payment page link', 'smarto-email' ),
			'order_admin_url'     => __( 'Order link for the store team', 'smarto-email' ),
		);
	}

	/**
	 * Tags only some emails fill in.
	 *
	 * @return array Tag => label.
	 */
	public static function event_labels() {
		return array(
			'order_note'    => __( 'Note added to the order', 'smarto-email' ),
			'refund_amount' => __( 'Refunded amount', 'smarto-email' ),
		);
	}

	/**
	 * Tags about the email WooCommerce was going to send.
	 *
	 * @return array Tag => label.
	 */
	public static function email_labels() {
		return array(
			'email_heading'      => __( 'Heading set in WooCommerce', 'smarto-email' ),
			'email_subject'      => __( 'Subject set in WooCommerce', 'smarto-email' ),
			'additional_content' => __( 'Additional content set in WooCommerce', 'smarto-email' ),
		);
	}

	/**
	 * Tags about a customer account.
	 *
	 * @return array Tag => label.
	 */
	public static function account_labels() {
		return array(
			'username'            => __( 'Username', 'smarto-email' ),
			'customer_first_name' => __( 'Customer first name', 'smarto-email' ),
			'account_url'         => __( 'My account page link', 'smarto-email' ),
		);
	}

	/**
	 * Tags whose value can hold line breaks.
	 *
	 * @return array
	 */
	public static function multiline() {
		return array( 'billing_address', 'shipping_address', 'customer_note', 'order_note', 'additional_content' );
	}

	/**
	 * Values about an order.
	 *
	 * @param \WC_Order $order The order.
	 * @return array Tag => plain text.
	 */
	public static function order_values( \WC_Order $order ) {
		$view      = Order_View::build( $order );
		$created   = $order->get_date_created();
		$order_url = $order->get_user_id() ? $order->get_view_order_url() : $order->get_checkout_order_received_url();

		return array(
			'order_number'        => (string) $order->get_order_number(),
			'order_date'          => $created ? (string) wc_format_datetime( $created ) : '',
			'order_total'         => Order_View::plain( $order->get_formatted_order_total() ),
			'order_status'        => (string) wc_get_order_status_name( $order->get_status() ),
			'payment_method'      => (string) $order->get_payment_method_title(),
			'shipping_method'     => (string) $order->get_shipping_method(),
			'customer_first_name' => (string) $order->get_billing_first_name(),
			'customer_last_name'  => (string) $order->get_billing_last_name(),
			'customer_full_name'  => (string) $order->get_formatted_billing_full_name(),
			'customer_email'      => (string) $order->get_billing_email(),
			'billing_address'     => $view['billing'],
			'shipping_address'    => $view['shipping'],
			'customer_note'       => (string) $order->get_customer_note(),
			'order_url'           => (string) $order_url,
			'pay_url'             => (string) ( $order->needs_payment() ? $order->get_checkout_payment_url() : $order_url ),
			'order_admin_url'     => (string) $order->get_edit_order_url(),
		);
	}

	/**
	 * Values for one WooCommerce email that is about to go out.
	 *
	 * @param \WC_Email $email   The email.
	 * @param string    $subject Subject WooCommerce made.
	 * @return array Tag => plain text.
	 */
	public static function email_values( \WC_Email $email, $subject ) {
		$vars = array(
			'email_heading'      => Order_View::plain( $email->get_heading() ),
			'email_subject'      => (string) $subject,
			'additional_content' => Order_View::plain( $email->get_additional_content() ),
		);

		$object = isset( $email->object ) ? $email->object : null;
		if ( $object instanceof \WC_Order ) {
			$vars += self::order_values( $object );

			$refund = isset( $email->refund ) ? $email->refund : null;
			$amount = $refund instanceof \WC_Order_Refund ? $refund->get_amount() : $object->get_total_refunded();
			$vars  += array(
				'order_note'    => isset( $email->customer_note ) ? Order_View::plain( wpautop( (string) $email->customer_note ) ) : '',
				'refund_amount' => Order_View::plain( wc_price( $amount, array( 'currency' => $object->get_currency() ) ) ),
			);
		}

		if ( $object instanceof \WP_User ) {
			$account = (string) wc_get_page_permalink( 'myaccount' );
			$login   = isset( $email->user_login ) ? (string) $email->user_login : $object->user_login;
			$vars   += array(
				'username'            => $login,
				'customer_first_name' => '' !== (string) $object->first_name ? (string) $object->first_name : (string) $object->display_name,
				'account_url'         => $account,
				'set_password_url'    => ! empty( $email->set_password_url ) ? (string) $email->set_password_url : $account,
			);
			if ( ! empty( $email->reset_key ) ) {
				$vars['reset_url'] = add_query_arg(
					array(
						'key'   => $email->reset_key,
						'id'    => $object->ID,
						'login' => rawurlencode( $login ),
					),
					wc_get_endpoint_url( 'lost-password', '', $account )
				);
			}
		}

		return $vars;
	}

	/**
	 * Sample values of every tag.
	 *
	 * @return array
	 */
	public static function sample() {
		$view    = Order_View::sample();
		$total   = end( $view['totals'] );
		$account = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : home_url( '/' );

		return array(
			'order_number'        => '1042',
			'order_date'          => date_i18n( get_option( 'date_format' ) ),
			'order_total'         => $total['value'],
			'order_status'        => __( 'Processing', 'smarto-email' ),
			'payment_method'      => __( 'Card', 'smarto-email' ),
			'shipping_method'     => __( 'Standard delivery', 'smarto-email' ),
			'customer_first_name' => 'Alex',
			'customer_last_name'  => 'Morgan',
			'customer_full_name'  => 'Alex Morgan',
			'customer_email'      => 'alex@example.com',
			'billing_address'     => $view['billing'],
			'shipping_address'    => $view['shipping'],
			'customer_note'       => __( 'Please leave the parcel with the neighbor if I am out.', 'smarto-email' ),
			'order_url'           => $account,
			'pay_url'             => $account,
			'order_admin_url'     => admin_url(),
			'order_note'          => __( 'Your parcel left our warehouse today and should arrive within three days.', 'smarto-email' ),
			'refund_amount'       => $view['items'][1]['total'],
			'email_heading'       => __( 'Thanks for your order', 'smarto-email' ),
			'email_subject'       => __( 'Your order', 'smarto-email' ),
			'additional_content'  => __( 'Thanks for shopping with us.', 'smarto-email' ),
			'account_url'         => $account,
		);
	}
}
