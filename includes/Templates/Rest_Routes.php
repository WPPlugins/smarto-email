<?php
/**
 * REST routes for the templates.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Templates;

use WP_REST_Request;
use WP_REST_Server;
use WPSmarto\Email\Core\Rest_Controller;
use WPSmarto\Email\Renderer\Html_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the templates, each with its rendered HTML so the cards show the real email,
 * and keeps the templates made on this site.
 */
class Rest_Routes extends Rest_Controller {

	const PER_PAGE = 24;

	/**
	 * Registers the routes.
	 */
	public function register() {
		$id = '/templates/(?P<id>\d+)';

		$this->route( '/templates', WP_REST_Server::READABLE, array( $this, 'index' ) );
		$this->route( '/templates', WP_REST_Server::CREATABLE, array( $this, 'create' ) );
		$this->route( '/templates/import', WP_REST_Server::CREATABLE, array( $this, 'import' ) );
		$this->route( $id, WP_REST_Server::EDITABLE, array( $this, 'update' ) );
		$this->route( $id, WP_REST_Server::DELETABLE, array( $this, 'delete' ) );
		$this->route( $id . '/file', WP_REST_Server::READABLE, array( $this, 'file' ) );
	}

	/**
	 * One page of templates: the ones of this site first, then the starters. Only the cards of the page are rendered.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function index( WP_REST_Request $request ) {
		$all        = array_merge( Own::all(), Library::all() );
		$categories = array_values( array_unique( array_filter( wp_list_pluck( $all, 'category' ) ) ) );
		$category   = sanitize_text_field( (string) $request->get_param( 'category' ) );
		if ( '' !== $category ) {
			$all = array_values(
				array_filter(
					$all,
					static function ( $template ) use ( $category ) {
						return $template['category'] === $category;
					}
				)
			);
		}

		$size  = $this->per_page( $request, self::PER_PAGE );
		$page  = max( 1, absint( $request->get_param( 'page' ) ) );
		$items = array();
		foreach ( array_slice( $all, ( $page - 1 ) * $size, $size ) as $template ) {
			$items[] = $this->card( $template );
		}
		return rest_ensure_response(
			array(
				'items'      => $items,
				'total'      => count( $all ),
				'pages'      => (int) ceil( count( $all ) / $size ),
				'categories' => $categories,
			)
		);
	}

	/**
	 * Keeps an email as a template.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$input  = array();
		foreach ( array( 'title', 'description', 'subject', 'document' ) as $key ) {
			if ( isset( $params[ $key ] ) ) {
				$input[ $key ] = $params[ $key ];
			}
		}
		$id = Own::from_email( isset( $params['email_id'] ) ? absint( $params['email_id'] ) : 0, $input );
		return is_wp_error( $id ) ? $id : rest_ensure_response( $this->card( Own::get( $id ) ) );
	}

	/**
	 * Makes a template from a template file.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function import( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$id     = Own::import( isset( $params['file'] ) ? $params['file'] : null );
		return is_wp_error( $id ) ? $id : rest_ensure_response( $this->card( Own::get( $id ) ) );
	}

	/**
	 * Renames a template of this site.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		$result = Own::update( $request['id'], $this->params( $request ) );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $this->card( Own::get( $request['id'] ) ) );
	}

	/**
	 * Deletes a template of this site.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		$result = Own::delete( $request['id'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * The template file of an email or a template.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function file( WP_REST_Request $request ) {
		$file = Own::file( $request['id'] );
		return is_wp_error( $file ) ? $file : rest_ensure_response( $file );
	}

	/**
	 * A template as the app shows it.
	 *
	 * @param array $template Template.
	 * @return array
	 */
	private function card( array $template ) {
		return array(
			'slug'         => $template['slug'],
			'id'           => isset( $template['id'] ) ? (int) $template['id'] : 0,
			'own'          => ! empty( $template['own'] ),
			'title'        => $template['title'],
			'category'     => $template['category'],
			'description'  => $template['description'],
			'subject'      => $template['subject'],
			'preview_html' => Html_Renderer::render(
				$template['document'],
				array(
					'data'    => array( 'user' => wp_get_current_user() ),
					'preview' => true,
				)
			),
		);
	}

	/**
	 * The JSON body of a request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	private function params( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		return is_array( $params ) ? $params : array();
	}
}
