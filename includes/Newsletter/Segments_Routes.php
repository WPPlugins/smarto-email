<?php
/**
 * REST routes for segments.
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
 * List, add, change and delete segments, and count who fits a set of rules before it is saved.
 */
class Segments_Routes extends Rest_Controller {

	/**
	 * Registers the routes.
	 */
	public function register() {
		$id = '/segments/(?P<id>\d+)';

		$this->route( '/segments', WP_REST_Server::READABLE, array( $this, 'index' ) );
		$this->route( '/segments', WP_REST_Server::CREATABLE, array( $this, 'create' ) );
		$this->route( '/segments/count', WP_REST_Server::CREATABLE, array( $this, 'count' ) );
		$this->route( $id, WP_REST_Server::EDITABLE, array( $this, 'update' ) );
		$this->route( $id, WP_REST_Server::DELETABLE, array( $this, 'delete' ) );
	}

	/**
	 * Lists the segments.
	 *
	 * @return \WP_REST_Response
	 */
	public function index() {
		return rest_ensure_response(
			array(
				'items'   => Segments::all(),
				'sources' => Segments::sources(),
				'fields'  => Fields::all(),
			)
		);
	}

	/**
	 * Adds a segment.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		$fields = $this->fields( $request );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		if ( Segments::total() >= Segments::LIMIT ) {
			return new WP_Error( 'smarto_email_segment_limit', __( 'You have reached the number of segments one site can hold. Delete one you no longer use first.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		Segments::create( $fields['name'], $fields['match'], $fields['rules'] );
		return $this->index();
	}

	/**
	 * Changes a segment.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		if ( ! Segments::find( $request['id'] ) ) {
			return $this->not_found();
		}
		$fields = $this->fields( $request );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		Segments::update( $request['id'], $fields['name'], $fields['match'], $fields['rules'] );
		return $this->index();
	}

	/**
	 * Deletes a segment, unless a campaign still has to go out to it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		$waiting = Segments::waiting_campaigns( $request['id'] );
		if ( $waiting ) {
			return new WP_Error(
				'smarto_email_segment_in_use',
				/* translators: %s: names of campaigns. */
				sprintf( __( 'This segment is used by a campaign that is not sent yet: %s. Change that campaign first.', 'smarto-email' ), implode( ', ', array_slice( $waiting, 0, 3 ) ) ),
				array( 'status' => 409 )
			);
		}
		Segments::delete( $request['id'] );
		return $this->index();
	}

	/**
	 * Counts who fits rules that are not saved yet.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function count( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$rules  = Segments::clean( isset( $params['rules'] ) && is_array( $params['rules'] ) ? $params['rules'] : array() );
		$counts = Subscribers::counts();
		return rest_ensure_response(
			array(
				'count' => Segments::count(
					array(
						'match' => isset( $params['match'] ) && 'any' === $params['match'] ? 'any' : 'all',
						'rules' => $rules,
					)
				),
				'total' => $counts['subscribed'],
				'rules' => count( $rules ),
			)
		);
	}

	/**
	 * Name, match and rules from the request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	private function fields( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$name   = isset( $params['name'] ) ? mb_substr( sanitize_text_field( (string) $params['name'] ), 0, 190 ) : '';
		if ( '' === $name ) {
			return new WP_Error( 'smarto_email_no_name', __( 'Give the segment a name.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		$rules = Segments::clean( isset( $params['rules'] ) && is_array( $params['rules'] ) ? $params['rules'] : array() );
		if ( ! $rules ) {
			return new WP_Error( 'smarto_email_no_rules', __( 'Add at least one complete rule to the segment.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		return array(
			'name'  => $name,
			'match' => isset( $params['match'] ) && 'any' === $params['match'] ? 'any' : 'all',
			'rules' => $rules,
		);
	}

	/**
	 * The JSON body of the request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	private function params( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		return is_array( $params ) ? $params : array();
	}

	/**
	 * The error for a segment that is gone.
	 *
	 * @return WP_Error
	 */
	private function not_found() {
		return new WP_Error( 'smarto_email_not_found', __( 'That segment no longer exists.', 'smarto-email' ), array( 'status' => 404 ) );
	}
}
