<?php
/**
 * REST routes for the email log.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Log;

use WP_Error;
use WP_REST_Request;
use WP_REST_Server;
use WPSmarto\Email\Core\Rest_Controller;
use WPSmarto\Email\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * List, read, export, send again, delete and clear.
 */
class Rest_Routes extends Rest_Controller {

	/**
	 * Registers the routes.
	 */
	public function register() {
		$id = '/log/(?P<id>\d+)';
		$this->route( '/log', WP_REST_Server::READABLE, array( $this, 'index' ) );
		$this->route( '/log', WP_REST_Server::DELETABLE, array( $this, 'clear' ) );
		$this->route( '/log/export', WP_REST_Server::READABLE, array( $this, 'export' ) );
		$this->route( $id, WP_REST_Server::READABLE, array( $this, 'show' ) );
		$this->route( $id, WP_REST_Server::DELETABLE, array( $this, 'delete' ) );
		$this->route( $id . '/resend', WP_REST_Server::CREATABLE, array( $this, 'resend' ) );
	}

	/**
	 * One page of the log.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function index( WP_REST_Request $request ) {
		$result = Repository::page(
			array(
				'status'   => sanitize_key( (string) $request->get_param( 'status' ) ),
				'search'   => sanitize_text_field( (string) $request->get_param( 'search' ) ),
				'page'     => absint( $request->get_param( 'page' ) ),
				'per_page' => $this->per_page( $request, Repository::PER_PAGE ),
			)
		);

		$result['counts']  = Repository::counts();
		$result['enabled'] = (bool) Settings::get( 'log_enabled' );
		$result['content']  = (bool) Settings::get( 'log_content' );
		$result['tracking'] = Settings::get( 'track_opens' ) || Settings::get( 'track_clicks' );
		return rest_ensure_response( $result );
	}

	/**
	 * The entries that match, for a file.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function export( WP_REST_Request $request ) {
		return rest_ensure_response(
			array(
				'items' => Repository::export(
					array(
						'status' => sanitize_key( (string) $request->get_param( 'status' ) ),
						'search' => sanitize_text_field( (string) $request->get_param( 'search' ) ),
					)
				),
				'limit' => Repository::EXPORT_LIMIT,
			)
		);
	}

	/**
	 * One entry with its content.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function show( WP_REST_Request $request ) {
		$entry = $this->entry( $request );
		if ( is_wp_error( $entry ) ) {
			return $entry;
		}
		$entry['attachments_kept'] = count( Resender::files_of( $entry ) );
		unset( $entry['files'] );
		return rest_ensure_response( $entry );
	}

	/**
	 * Sends an entry again.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function resend( WP_REST_Request $request ) {
		$entry = $this->entry( $request );
		if ( is_wp_error( $entry ) ) {
			return $entry;
		}
		$result = Resender::resend( $entry );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response(
			array(
				'sent' => true,
				'to'   => $entry['to'],
			) + Resender::attachments()
		);
	}

	/**
	 * Deletes an entry.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		$entry = $this->entry( $request );
		if ( is_wp_error( $entry ) ) {
			return $entry;
		}
		Repository::delete( $entry['id'] );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Deletes every entry.
	 *
	 * @return \WP_REST_Response
	 */
	public function clear() {
		Repository::clear();
		return rest_ensure_response( array( 'cleared' => true ) );
	}

	/**
	 * The entry of the request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	private function entry( WP_REST_Request $request ) {
		$entry = Repository::find( absint( $request['id'] ) );
		if ( ! $entry ) {
			return new WP_Error( 'smarto_email_not_found', __( 'That log entry no longer exists.', 'smarto-email' ), array( 'status' => 404 ) );
		}
		return $entry;
	}
}
