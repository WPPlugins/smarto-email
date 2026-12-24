<?php
/**
 * REST routes for saved rows and blocks.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Saved;

use WP_REST_Request;
use WP_REST_Server;
use WPSmarto\Email\Core\Rest_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * List, save, rename and delete the rows and blocks kept for other emails.
 */
class Rest_Routes extends Rest_Controller {

	/**
	 * Registers the routes.
	 */
	public function register() {
		$id = '/saved/(?P<id>[a-z0-9]+)';

		$this->route( '/saved', WP_REST_Server::READABLE, array( $this, 'index' ) );
		$this->route( '/saved', WP_REST_Server::CREATABLE, array( $this, 'create' ) );
		$this->route( $id, WP_REST_Server::EDITABLE, array( $this, 'update' ) );
		$this->route( $id, WP_REST_Server::DELETABLE, array( $this, 'delete' ) );
	}

	/**
	 * Lists the saved items.
	 *
	 * @return array
	 */
	public function index() {
		return array( 'items' => Store::all() );
	}

	/**
	 * Saves a row or a block.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$params = is_array( $params ) ? $params : array();
		$item   = Store::add(
			isset( $params['kind'] ) ? sanitize_key( (string) $params['kind'] ) : '',
			isset( $params['title'] ) ? (string) $params['title'] : '',
			isset( $params['data'] ) ? $params['data'] : null
		);
		return is_wp_error( $item ) ? $item : rest_ensure_response( $item );
	}

	/**
	 * Renames a saved item.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$item   = Store::rename( (string) $request['id'], is_array( $params ) && isset( $params['title'] ) ? (string) $params['title'] : '' );
		return is_wp_error( $item ) ? $item : rest_ensure_response( $item );
	}

	/**
	 * Deletes a saved item.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		$result = Store::delete( (string) $request['id'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( array( 'deleted' => true ) );
	}
}
