<?php
/**
 * REST routes for lists.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WP_Error;
use WP_REST_Request;
use WP_REST_Server;
use WPSmarto\Email\Core\Rest_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * List, add, rename and delete lists. Deleting a list keeps its subscribers.
 */
class Lists_Routes extends Rest_Controller {

	/**
	 * Registers the routes.
	 */
	public function register() {
		$id = '/lists/(?P<id>\d+)';

		$this->route( '/lists', WP_REST_Server::READABLE, array( $this, 'index' ) );
		$this->route( '/lists', WP_REST_Server::CREATABLE, array( $this, 'create' ) );
		$this->route( $id, WP_REST_Server::EDITABLE, array( $this, 'update' ) );
		$this->route( $id, WP_REST_Server::DELETABLE, array( $this, 'delete' ) );
	}

	/**
	 * Lists the lists.
	 *
	 * @return \WP_REST_Response
	 */
	public function index() {
		return rest_ensure_response( array( 'items' => Lists::all() ) );
	}

	/**
	 * Adds a list.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		$fields = $this->fields( $request );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		Lists::create( $fields['name'], $fields['description'] );
		return $this->index();
	}

	/**
	 * Changes a list.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		$fields = $this->fields( $request );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		Lists::update( $request['id'], $fields['name'], $fields['description'] );
		return $this->index();
	}

	/**
	 * Deletes a list.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function delete( WP_REST_Request $request ) {
		Lists::delete( $request['id'] );
		return $this->index();
	}

	/**
	 * Name and description from the request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	private function fields( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$params = is_array( $params ) ? $params : array();
		$name   = isset( $params['name'] ) ? mb_substr( sanitize_text_field( (string) $params['name'] ), 0, 190 ) : '';
		if ( '' === $name ) {
			return new WP_Error( 'smarto_email_no_name', __( 'Give the list a name.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		return array(
			'name'        => $name,
			'description' => isset( $params['description'] ) ? mb_substr( sanitize_text_field( (string) $params['description'] ), 0, 255 ) : '',
		);
	}
}
