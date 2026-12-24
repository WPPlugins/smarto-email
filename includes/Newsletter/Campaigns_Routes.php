<?php
/**
 * REST routes for campaigns.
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
 * List, add, change, copy and delete campaigns, send them, pause them and read their report.
 */
class Campaigns_Routes extends Rest_Controller {

	/**
	 * Registers the routes.
	 */
	public function register() {
		$id = '/campaigns/(?P<id>\d+)';

		$this->route( '/campaigns', WP_REST_Server::READABLE, array( $this, 'index' ) );
		$this->route( '/campaigns', WP_REST_Server::CREATABLE, array( $this, 'create' ) );
		$this->route( $id, WP_REST_Server::READABLE, array( $this, 'read' ) );
		$this->route( $id, WP_REST_Server::EDITABLE, array( $this, 'update' ) );
		$this->route( $id, WP_REST_Server::DELETABLE, array( $this, 'delete' ) );
		$this->route( $id . '/send', WP_REST_Server::CREATABLE, array( $this, 'send' ) );
		$this->route( $id . '/pause', WP_REST_Server::CREATABLE, array( $this, 'pause' ) );
		$this->route( $id . '/resume', WP_REST_Server::CREATABLE, array( $this, 'resume' ) );
		$this->route( $id . '/test', WP_REST_Server::CREATABLE, array( $this, 'test' ) );
		$this->route( $id . '/duplicate', WP_REST_Server::CREATABLE, array( $this, 'duplicate' ) );
	}

	/**
	 * One page of campaigns.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function index( WP_REST_Request $request ) {
		Dispatcher::ensure();
		return rest_ensure_response( Campaigns::page( absint( $request->get_param( 'page' ) ), $this->per_page( $request, Campaigns::PER_PAGE ) ) );
	}

	/**
	 * Adds a campaign as a draft.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		$fields = $this->fields( $request );
		if ( empty( $fields['name'] ) || '' === trim( (string) $fields['name'] ) ) {
			return new WP_Error( 'smarto_email_no_name', __( 'Give the campaign a name.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		$id = Campaigns::create( $fields );
		if ( ! $id ) {
			return new WP_Error( 'smarto_email_not_saved', __( 'The campaign could not be saved.', 'smarto-email' ), array( 'status' => 500 ) );
		}
		return rest_ensure_response( Campaigns::find( $id ) );
	}

	/**
	 * Reads one campaign with its report.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function read( WP_REST_Request $request ) {
		$campaign = Campaigns::find( $request['id'] );
		if ( ! $campaign ) {
			return Dispatcher::not_found();
		}
		$campaign['failures'] = Queue::failures( $campaign['id'] );

		/**
		 * Filters the report of one campaign. An add-on adds more of what happened with it here.
		 *
		 * @param array $campaign Campaign with its numbers and failures.
		 */
		return rest_ensure_response( apply_filters( 'smarto_email_campaign_report', $campaign ) );
	}

	/**
	 * Changes a campaign that was not started yet.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		$campaign = Campaigns::find( $request['id'] );
		if ( ! $campaign ) {
			return Dispatcher::not_found();
		}
		if ( 'draft' !== $campaign['status'] ) {
			return new WP_Error( 'smarto_email_campaign_started', __( 'A campaign can only be changed while it is a draft.', 'smarto-email' ), array( 'status' => 409 ) );
		}
		$fields = $this->fields( $request );
		if ( isset( $fields['name'] ) && '' === trim( (string) $fields['name'] ) ) {
			return new WP_Error( 'smarto_email_no_name', __( 'Give the campaign a name.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		Campaigns::update( $campaign['id'], $fields );
		return rest_ensure_response( Campaigns::find( $campaign['id'] ) );
	}

	/**
	 * Deletes a campaign. One that is sending has to be paused first.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		$campaign = Campaigns::find( $request['id'] );
		if ( ! $campaign ) {
			return Dispatcher::not_found();
		}
		if ( 'sending' === $campaign['status'] ) {
			return new WP_Error( 'smarto_email_campaign_sending', __( 'Pause the campaign before you delete it.', 'smarto-email' ), array( 'status' => 409 ) );
		}
		Campaigns::delete( $campaign['id'] );
		Dispatcher::plan();
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Sends a campaign now, or at the time given as "at".
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function send( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$at     = is_array( $params ) && isset( $params['at'] ) && is_scalar( $params['at'] ) ? sanitize_text_field( (string) $params['at'] ) : '';
		$result = Dispatcher::start( $request['id'], $at );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * Pauses a campaign, or takes a scheduled one back to a draft.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function pause( WP_REST_Request $request ) {
		$result = Dispatcher::pause( $request['id'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * Goes on with a paused campaign, or tries the failed emails of a finished one again.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function resume( WP_REST_Request $request ) {
		$result = Dispatcher::resume( $request['id'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * Sends a test of a campaign to one address.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function test( WP_REST_Request $request ) {
		$campaign = Campaigns::find( $request['id'] );
		if ( ! $campaign ) {
			return Dispatcher::not_found();
		}
		$params = $request->get_json_params();
		$to     = is_array( $params ) && isset( $params['to'] ) ? sanitize_email( (string) $params['to'] ) : '';
		if ( ! is_email( $to ) ) {
			return new WP_Error( 'smarto_email_bad_address', __( 'Enter a valid email address.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		$result = Dispatcher::test( $campaign, $to );
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			if ( empty( $data['status'] ) ) {
				$result->add_data( array( 'status' => 500 ) );
			}
			return $result;
		}
		return rest_ensure_response(
			array(
				'sent' => true,
				'to'   => $to,
			)
		);
	}

	/**
	 * Copies a campaign as a new draft.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function duplicate( WP_REST_Request $request ) {
		$campaign = Campaigns::find( $request['id'] );
		if ( ! $campaign ) {
			return Dispatcher::not_found();
		}
		$id = Campaigns::create(
			array(
				/* translators: %s: name of the campaign that is copied. */
				'name'       => sprintf( __( '%s (copy)', 'smarto-email' ), $campaign['name'] ),
				'subject'    => $campaign['subject'],
				'email_id'   => $campaign['email_id'],
				'lists'      => $campaign['lists'],
				'segment_id' => $campaign['segment_id'],
			)
		);
		return rest_ensure_response( Campaigns::find( $id ) );
	}

	/**
	 * The fields of a campaign that came with the request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	private function fields( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$params = is_array( $params ) ? $params : array();
		return array_intersect_key( $params, array_flip( array( 'name', 'subject', 'email_id', 'lists', 'segment_id' ) ) );
	}
}
