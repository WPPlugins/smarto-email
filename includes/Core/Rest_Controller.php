<?php
/**
 * Base for REST route classes.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared namespace and permission check.
 */
abstract class Rest_Controller {

	const REST_NAMESPACE = 'smarto-email/v1';

	const MAX_PER_PAGE = 100;

	/**
	 * Registers the routes of the feature.
	 */
	abstract public function register();

	/**
	 * Permission callback used by every route.
	 *
	 * @return bool
	 */
	public function permission() {
		return Capabilities::can();
	}

	/**
	 * How many items a list page asks for, within the allowed range.
	 *
	 * @param \WP_REST_Request $request  Request.
	 * @param int              $fallback Size when the request names none.
	 * @return int
	 */
	protected function per_page( $request, $fallback ) {
		$size = absint( $request->get_param( 'per_page' ) );
		return $size ? min( self::MAX_PER_PAGE, $size ) : (int) $fallback;
	}

	/**
	 * Shorthand for register_rest_route with the shared permission check.
	 *
	 * @param string   $route    Route.
	 * @param string   $methods  HTTP methods.
	 * @param callable $callback Handler.
	 * @param array    $args     Argument schema.
	 */
	protected function route( $route, $methods, $callback, array $args = array() ) {
		register_rest_route(
			self::REST_NAMESPACE,
			$route,
			array(
				'methods'             => $methods,
				'callback'            => $callback,
				'permission_callback' => array( $this, 'permission' ),
				'args'                => $args,
			)
		);
	}
}
