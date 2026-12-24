<?php
/**
 * REST routes for the settings screen.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Core;

use WP_REST_Request;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GET and POST /settings.
 */
class Settings_Routes extends Rest_Controller {

	/**
	 * Registers the routes.
	 */
	public function register() {
		$this->route( '/settings', WP_REST_Server::READABLE, array( $this, 'get' ) );
		$this->route( '/settings', WP_REST_Server::CREATABLE, array( $this, 'save' ) );
	}

	/**
	 * Returns the settings.
	 *
	 * @return \WP_REST_Response
	 */
	public function get() {
		return rest_ensure_response( Settings::all() );
	}

	/**
	 * Saves the settings.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$saved  = Settings::update( is_array( $params ) ? $params : array() );
		return is_wp_error( $saved ) ? $saved : rest_ensure_response( $saved );
	}
}
