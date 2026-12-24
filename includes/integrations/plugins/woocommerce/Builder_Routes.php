<?php
/**
 * REST routes the builder uses for the store blocks.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce;

use WP_REST_Request;
use WPSmarto\Email\Core\Rest_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives the products block its cards and its picker, and lists the coupons of the store for the coupon block.
 */
class Builder_Routes extends Rest_Controller {

	const FOUND = 20;

	/**
	 * Registers the routes.
	 */
	public function register() {
		$this->route( '/wc/product-cards', 'GET', array( $this, 'products' ) );
		$this->route( '/wc/coupons', 'GET', array( $this, 'coupons' ) );
	}

	/**
	 * Cards of the products a block shows, or of the products that match a search.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function products( WP_REST_Request $request ) {
		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
		if ( '' !== $search ) {
			return array( 'items' => Product_View::search( $search, self::FOUND ) );
		}

		return array(
			'items' => Product_View::cards(
				array(
					'source'   => sanitize_key( (string) $request->get_param( 'source' ) ),
					'ids'      => wp_parse_id_list( $request->get_param( 'include' ) ),
					'category' => absint( $request->get_param( 'category' ) ),
					'count'    => absint( $request->get_param( 'count' ) ),
				)
			),
		);
	}

	/**
	 * Coupons of the store by code, newest first. Only for people who may manage coupons.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function coupons( WP_REST_Request $request ) {
		if ( ! current_user_can( 'edit_shop_coupons' ) ) {
			return array( 'items' => array() );
		}

		$posts = get_posts(
			array(
				'post_type'      => 'shop_coupon',
				'post_status'    => 'publish',
				's'              => sanitize_text_field( (string) $request->get_param( 'search' ) ),
				'posts_per_page' => self::FOUND,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);

		$items = array();
		foreach ( $posts as $id ) {
			$coupon = new \WC_Coupon( $id );
			if ( '' === (string) $coupon->get_code() ) {
				continue;
			}
			$expires = $coupon->get_date_expires();
			if ( $expires && $expires->getTimestamp() < time() ) {
				continue;
			}
			$items[] = array(
				'id'   => (int) $coupon->get_id(),
				'name' => strtoupper( $coupon->get_code() ),
				'note' => Product_View::coupon_line( $coupon ),
			);
		}
		return array( 'items' => $items );
	}
}
