<?php
/**
 * Products of the store, ready to show in an email.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds the products a products block asks for and turns each into a card: name, link, image and price as text.
 * Only published products are shown, and the lists the store fills by itself leave out what is out of stock.
 */
class Product_View {

	const SOURCES = array( 'picked', 'newest', 'sale', 'featured', 'best' );
	const MOST    = 12;

	/**
	 * Cards by request, so an email sent to many people asks the store once.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * The cards a block shows.
	 *
	 * @param array $want source, ids, category, count.
	 * @return array
	 */
	public static function cards( array $want ) {
		$source = isset( $want['source'] ) && in_array( $want['source'], self::SOURCES, true ) ? $want['source'] : 'picked';
		$ids    = isset( $want['ids'] ) ? array_slice( array_filter( wp_parse_id_list( $want['ids'] ) ), 0, self::MOST ) : array();
		$count  = isset( $want['count'] ) ? min( self::MOST, max( 1, (int) $want['count'] ) ) : 3;
		$term   = isset( $want['category'] ) ? absint( $want['category'] ) : 0;

		$key = 'picked' === $source ? 'picked:' . implode( ',', $ids ) : $source . ':' . $term . ':' . $count;
		if ( ! isset( self::$cache[ $key ] ) ) {
			$cards = array();
			foreach ( 'picked' === $source ? $ids : self::find( $source, $term, $count ) as $id ) {
				$product = wc_get_product( $id );
				if ( $product instanceof \WC_Product && 'publish' === $product->get_status() ) {
					$cards[] = self::card( $product );
				}
			}
			self::$cache[ $key ] = $cards;
		}
		return self::$cache[ $key ];
	}

	/**
	 * Forgets the cards, for code that changes products and renders again in one request.
	 */
	public static function reset() {
		self::$cache = array();
	}

	/**
	 * Products the store lists by itself.
	 *
	 * @param string $source newest, sale, featured or best.
	 * @param int    $term   Product category, or 0 for all.
	 * @param int    $count  How many.
	 * @return int[]
	 */
	private static function find( $source, $term, $count ) {
		$args = array(
			'status'       => 'publish',
			'visibility'   => 'catalog',
			'stock_status' => 'instock',
			'orderby'      => 'date',
			'order'        => 'DESC',
			'limit'        => $count,
			'return'       => 'ids',
		);

		if ( $term ) {
			$category = get_term( $term, 'product_cat' );
			if ( ! $category instanceof \WP_Term ) {
				return array();
			}
			$args['category'] = array( $category->slug );
		}

		if ( 'sale' === $source ) {
			$on_sale = array_filter( array_map( 'absint', (array) wc_get_product_ids_on_sale() ) );
			if ( ! $on_sale ) {
				return array();
			}
			$args['include'] = $on_sale;
		} elseif ( 'featured' === $source ) {
			$args['featured'] = true;
		} elseif ( 'best' === $source ) {
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Best sellers are ordered by the sales count WooCommerce keeps.
		}

		$found = wc_get_products( $args );
		return is_array( $found ) ? array_map( 'absint', $found ) : array();
	}

	/**
	 * Published products by name or SKU, for the picker of the builder.
	 *
	 * @param string $search What somebody typed.
	 * @param int    $limit  How many.
	 * @return array
	 */
	public static function search( $search, $limit = 20 ) {
		$ids   = array_filter( array_map( 'absint', (array) \WC_Data_Store::load( 'product' )->search_products( $search, '', false, false, $limit ) ) );
		$cards = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product instanceof \WC_Product && 'publish' === $product->get_status() ) {
				$cards[] = self::card( $product );
			}
		}
		return $cards;
	}

	/**
	 * One product as a card.
	 *
	 * @param \WC_Product $product Product.
	 * @return array id, name, url, image, price, was, note.
	 */
	public static function card( \WC_Product $product ) {
		$image = $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ) : '';
		$price = self::price( $product );

		return array(
			'id'    => (int) $product->get_id(),
			'name'  => wp_strip_all_tags( $product->get_name() ),
			'url'   => (string) $product->get_permalink(),
			'image' => $image ? (string) $image : (string) wc_placeholder_img_src( 'woocommerce_thumbnail' ),
			'price' => $price['price'],
			'was'   => $price['was'],
			'note'  => (string) $product->get_sku(),
		);
	}

	/**
	 * The price as text, with the price before a sale when there is one.
	 *
	 * @param \WC_Product $product Product.
	 * @return array price, was.
	 */
	private static function price( \WC_Product $product ) {
		$text = static function ( $amount ) {
			return Order_View::plain( wc_price( $amount ) );
		};

		if ( $product->is_type( 'variable' ) ) {
			$low  = $product->get_variation_price( 'min', true );
			$high = $product->get_variation_price( 'max', true );
			if ( '' === (string) $low ) {
				return array(
					'price' => '',
					'was'   => '',
				);
			}
			return array(
				/* translators: %s: lowest price of a product that has several prices. */
				'price' => (float) $low < (float) $high ? sprintf( __( 'From %s', 'smarto-email' ), $text( $low ) ) : $text( $low ),
				'was'   => '',
			);
		}

		if ( $product->is_type( array( 'simple', 'external', 'variation' ) ) && '' !== (string) $product->get_price() ) {
			$was = '';
			if ( $product->is_on_sale() && '' !== (string) $product->get_regular_price() ) {
				$was = $text( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) );
			}
			return array(
				'price' => $text( wc_get_price_to_display( $product ) ),
				'was'   => $was,
			);
		}

		$html = preg_replace( '#<span class="screen-reader-text">.*?</span>#is', '', (string) $product->get_price_html() );
		$html = preg_replace( '#<del\b.*?</del>#is', '', $html );
		return array(
			'price' => Order_View::plain( $html ),
			'was'   => '',
		);
	}

	/**
	 * A short line about a coupon: what it takes off and its last day.
	 *
	 * @param \WC_Coupon $coupon Coupon.
	 * @return string
	 */
	public static function coupon_line( \WC_Coupon $coupon ) {
		$amount = (float) $coupon->get_amount();
		$value  = 'percent' === $coupon->get_discount_type() ? wc_format_decimal( $amount, '', true ) . '%' : Order_View::plain( wc_price( $amount ) );
		/* translators: %s: what a coupon takes off, such as 10% or $5.00. */
		$line    = $amount > 0 ? sprintf( __( '%s off your order.', 'smarto-email' ), $value ) : '';
		$expires = $coupon->get_date_expires();
		if ( $expires ) {
			/* translators: %s: a date. */
			$line = trim( $line . ' ' . sprintf( __( 'Valid until %s.', 'smarto-email' ), wc_format_datetime( $expires ) ) );
		}
		if ( $coupon->get_free_shipping() ) {
			$line = trim( $line . ' ' . __( 'Free shipping included.', 'smarto-email' ) );
		}
		return $line;
	}
}
