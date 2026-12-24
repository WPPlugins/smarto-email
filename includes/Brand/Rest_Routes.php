<?php
/**
 * REST routes for the brand kit.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Brand;

use WP_REST_Request;
use WP_REST_Server;
use WPSmarto\Email\Core\Rest_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GET and POST /brand, and /brand/apply for emails that exist already.
 */
class Rest_Routes extends Rest_Controller {

	/**
	 * Registers the routes.
	 */
	public function register() {
		$this->route( '/brand', WP_REST_Server::READABLE, array( $this, 'get' ) );
		$this->route( '/brand', WP_REST_Server::CREATABLE, array( $this, 'save' ) );
		$this->route( '/brand/apply', WP_REST_Server::READABLE, array( $this, 'counts' ) );
		$this->route( '/brand/apply', WP_REST_Server::CREATABLE, array( $this, 'apply' ) );
	}

	/**
	 * Returns the brand kit.
	 *
	 * @return \WP_REST_Response
	 */
	public function get() {
		return rest_ensure_response( Kit::all() );
	}

	/**
	 * Saves the brand kit.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function save( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		return rest_ensure_response( Kit::update( is_array( $params ) ? $params : array() ) );
	}

	/**
	 * How many emails the brand can be applied to.
	 *
	 * @return \WP_REST_Response
	 */
	public function counts() {
		return rest_ensure_response( Apply::counts() );
	}

	/**
	 * Applies the brand to saved emails.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function apply( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$scope  = is_array( $params ) && isset( $params['scope'] ) && Apply::SCOPE_ALL === $params['scope'] ? Apply::SCOPE_ALL : Apply::SCOPE_BRAND;
		return rest_ensure_response(
			array(
				'changed' => Apply::run( $scope, is_array( $params ) && ! empty( $params['social'] ) ),
			)
		);
	}
}
