<?php
/**
 * REST routes of the list of people who are not tracked.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Tracking;

use WP_Error;
use WP_REST_Request;
use WPSmarto\Email\Core\Rest_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists, adds and removes addresses.
 */
class Rest_Routes extends Rest_Controller {

	/**
	 * Registers the routes.
	 */
	public function register() {
		$this->route( '/tracking/optouts', 'GET', array( $this, 'index' ) );
		$this->route( '/tracking/optouts', 'POST', array( $this, 'add' ) );
		$this->route( '/tracking/optouts', 'DELETE', array( $this, 'remove' ) );
	}

	/**
	 * One page of the list.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function index( WP_REST_Request $request ) {
		return rest_ensure_response( Optout::page( sanitize_text_field( (string) $request->get_param( 'search' ) ), absint( $request->get_param( 'page' ) ) ) );
	}

	/**
	 * Adds an address.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function add( WP_REST_Request $request ) {
		if ( ! Optout::add( sanitize_text_field( (string) $request->get_param( 'email' ) ) ) ) {
			return new WP_Error( 'smarto_email_bad_address', __( 'That email address is not valid.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		return rest_ensure_response( Optout::page() );
	}

	/**
	 * Removes an address.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function remove( WP_REST_Request $request ) {
		Optout::remove( sanitize_text_field( (string) $request->get_param( 'email' ) ) );
		return rest_ensure_response( Optout::page() );
	}
}
