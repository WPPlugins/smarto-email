<?php
/**
 * REST routes the builder uses for the posts block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Content;

use WP_REST_Request;
use WPSmarto\Email\Core\Rest_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives the posts block its cards, its picker and the categories of the site.
 */
class Rest_Routes extends Rest_Controller {

	const FOUND = 20;

	/**
	 * Registers the routes.
	 */
	public function register() {
		$this->route( '/posts/cards', 'GET', array( $this, 'cards' ) );
		$this->route( '/posts/categories', 'GET', array( $this, 'categories' ) );
	}

	/**
	 * Cards of the posts a block shows, or of the posts that match a search.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function cards( WP_REST_Request $request ) {
		if ( null !== $request->get_param( 'search' ) ) {
			return array( 'items' => Posts::search( sanitize_text_field( (string) $request->get_param( 'search' ) ), self::FOUND ) );
		}
		return array(
			'items' => Posts::cards(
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
	 * Categories that have posts.
	 *
	 * @return array
	 */
	public function categories() {
		return array( 'items' => Posts::categories() );
	}
}
