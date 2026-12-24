<?php
/**
 * What the order blocks show.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns an order into plain values: items, totals and addresses. The blocks draw these,
 * so the markup is always ours. Previews, test sends and the builder get a sample order.
 */
class Order_View {

	/**
	 * Views built in this request, by order id.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * The order a block has to show.
	 *
	 * @param \WPSmarto\Email\Renderer\Context|null $ctx Render context.
	 * @return array|null View, or null when the email is not about an order.
	 */
	public static function of( $ctx ) {
		if ( ! $ctx ) {
			return null;
		}
		$order = $ctx->data( 'wc_order' );
		if ( $order instanceof \WC_Order ) {
			return self::build( $order );
		}
		$view = $ctx->data( 'wc_view' );
		if ( is_array( $view ) ) {
			return self::complete( $view );
		}
		return $ctx->data( 'wc_sample' ) || $ctx->is_preview() ? self::sample() : null;
	}

	/**
	 * Fills the gaps of a view an add-on made itself, such as a cart that is not an order yet.
	 *
	 * @param array $view Items, and when known totals and addresses.
	 * @return array
	 */
	public static function complete( array $view ) {
		$items = array();
		foreach ( isset( $view['items'] ) && is_array( $view['items'] ) ? $view['items'] : array() as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$item = array_intersect_key( $item, array_flip( array( 'name', 'quantity', 'total', 'image', 'sku', 'note' ) ) );
			$item = array_map( 'strval', array_filter( $item, 'is_scalar' ) ) + array(
				'name'     => '',
				'quantity' => '1',
				'total'    => '',
				'image'    => '',
				'sku'      => '',
				'note'     => '',
			);
			$items[] = $item + array( 'meta' => array() );
		}

		$totals = array();
		foreach ( isset( $view['totals'] ) && is_array( $view['totals'] ) ? $view['totals'] : array() as $total ) {
			if ( is_array( $total ) && isset( $total['label'], $total['value'] ) ) {
				$totals[] = array(
					'label' => (string) $total['label'],
					'value' => (string) $total['value'],
					'main'  => ! empty( $total['main'] ),
				);
			}
		}

		return array(
			'sample'    => false,
			'items'     => $items,
			'totals'    => $totals,
			'billing'   => isset( $view['billing'] ) ? (string) $view['billing'] : '',
			'shipping'  => isset( $view['shipping'] ) ? (string) $view['shipping'] : '',
			'downloads' => array(),
		);
	}

	/**
	 * A price as plain text.
	 *
	 * @param string $html Price markup of WooCommerce.
	 * @return string
	 */
	public static function plain( $html ) {
		$text = preg_replace( '/<br\s*\/?>/i', "\n", (string) $html );
		$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/[ \t\x{00A0}]+/u', ' ', $text ) );
	}

	/**
	 * The view of an order.
	 *
	 * @param \WC_Order $order The order.
	 * @return array
	 */
	public static function build( \WC_Order $order ) {
		$id = $order->get_id();
		if ( isset( self::$cache[ $id ] ) ) {
			return self::$cache[ $id ];
		}

		$show_notes = $order->has_status( array( 'completed', 'processing' ) );
		$items      = array();
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}
			$product = $item->get_product();
			$image   = '';
			$note    = '';
			$sku     = '';
			if ( $product instanceof \WC_Product ) {
				$image_id = $product->get_image_id();
				$image    = $image_id ? (string) wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
				$sku      = (string) $product->get_sku();
				$note     = $show_notes ? self::plain( $product->get_purchase_note() ) : '';
			}

			$meta = array();
			foreach ( $item->get_formatted_meta_data() as $entry ) {
				$meta[] = array(
					'label' => self::plain( $entry->display_key ),
					'value' => self::plain( $entry->display_value ),
				);
			}

			$items[] = array(
				'name'     => self::plain( $item->get_name() ),
				'quantity' => (string) $item->get_quantity(),
				'total'    => self::plain( $order->get_formatted_line_subtotal( $item ) ),
				'image'    => $image,
				'sku'      => $sku,
				'meta'     => $meta,
				'note'     => $note,
			);
		}

		$totals = array();
		foreach ( (array) $order->get_order_item_totals() as $key => $total ) {
			$totals[] = array(
				'label' => rtrim( self::plain( $total['label'] ), ':' ),
				'value' => self::plain( $total['value'] ),
				'main'  => 'order_total' === $key,
			);
		}

		$billing = self::plain( $order->get_formatted_billing_address() );
		foreach ( array( $order->get_billing_phone(), $order->get_billing_email() ) as $line ) {
			if ( '' !== (string) $line ) {
				$billing .= "\n" . $line;
			}
		}
		$shipping = $order->needs_shipping_address() ? self::plain( $order->get_formatted_shipping_address() ) : '';

		$downloads = array();
		if ( $order->is_download_permitted() ) {
			foreach ( $order->get_downloadable_items() as $download ) {
				$downloads[] = array(
					'name' => self::plain( $download['product_name'] . ( '' !== (string) $download['download_name'] ? ': ' . $download['download_name'] : '' ) ),
					'url'  => (string) $download['download_url'],
				);
			}
		}

		self::$cache[ $id ] = array(
			'sample'    => false,
			'items'     => $items,
			'totals'    => $totals,
			'billing'   => trim( $billing ),
			'shipping'  => $shipping,
			'downloads' => $downloads,
		);
		return self::$cache[ $id ];
	}

	/**
	 * A made up order for previews, test sends and the builder.
	 *
	 * @return array
	 */
	public static function sample() {
		$image = function_exists( 'wc_placeholder_img_src' ) ? (string) wc_placeholder_img_src( 'thumbnail' ) : '';
		$price = static function ( $amount ) {
			return function_exists( 'wc_price' ) ? self::plain( wc_price( $amount ) ) : number_format_i18n( $amount, 2 );
		};

		return array(
			'sample'    => true,
			'items'     => array(
				array(
					'name'     => __( 'Canvas weekend bag', 'smarto-email' ),
					'quantity' => '1',
					'total'    => $price( 89 ),
					'image'    => $image,
					'sku'      => 'BAG-014',
					'meta'     => array(
						array(
							'label' => __( 'Color', 'smarto-email' ),
							'value' => __( 'Olive', 'smarto-email' ),
						),
					),
					'note'     => '',
				),
				array(
					'name'     => __( 'Leather key ring', 'smarto-email' ),
					'quantity' => '2',
					'total'    => $price( 24 ),
					'image'    => $image,
					'sku'      => 'KEY-002',
					'meta'     => array(),
					'note'     => '',
				),
			),
			'totals'    => array(
				array(
					'label' => __( 'Subtotal', 'smarto-email' ),
					'value' => $price( 113 ),
					'main'  => false,
				),
				array(
					'label' => __( 'Shipping', 'smarto-email' ),
					'value' => $price( 6 ),
					'main'  => false,
				),
				array(
					'label' => __( 'Payment method', 'smarto-email' ),
					'value' => __( 'Card', 'smarto-email' ),
					'main'  => false,
				),
				array(
					'label' => __( 'Total', 'smarto-email' ),
					'value' => $price( 119 ),
					'main'  => true,
				),
			),
			'billing'   => "Alex Morgan\n12 Harbor Street\nPortland, OR 97201\n555 0142\nalex@example.com",
			'shipping'  => "Alex Morgan\n12 Harbor Street\nPortland, OR 97201",
			'downloads' => array(),
		);
	}
}
