<?php
/**
 * REST routes for subscribers.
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
 * List, add, change, delete and import subscribers, and the public address the sign-up form posts to.
 */
class Subscribers_Routes extends Rest_Controller {

	const IMPORT_LIMIT = 500;

	/**
	 * Registers the routes.
	 */
	public function register() {
		$id = '/subscribers/(?P<id>\d+)';

		$this->route( '/subscribers', WP_REST_Server::READABLE, array( $this, 'index' ) );
		$this->route( '/subscribers', WP_REST_Server::CREATABLE, array( $this, 'create' ) );
		$this->route( '/subscribers/import', WP_REST_Server::CREATABLE, array( $this, 'import' ) );
		$this->route( $id, WP_REST_Server::EDITABLE, array( $this, 'update' ) );
		$this->route( $id, WP_REST_Server::DELETABLE, array( $this, 'delete' ) );
		$this->route( '/subscriber-fields', WP_REST_Server::READABLE, array( $this, 'fields' ) );
		$this->route( '/subscriber-fields', WP_REST_Server::CREATABLE, array( $this, 'save_fields' ) );
		$this->route( '/form/preview', WP_REST_Server::CREATABLE, array( $this, 'form_preview' ) );
		$this->route( '/confirmation', WP_REST_Server::READABLE, array( $this, 'confirmation' ) );
		$this->route( '/confirmation', WP_REST_Server::CREATABLE, array( $this, 'confirmation_start' ) );
		$this->route( '/user-sync', WP_REST_Server::READABLE, array( $this, 'user_sync' ) );
		$this->route( '/user-sync', WP_REST_Server::CREATABLE, array( $this, 'user_sync_run' ) );

		register_rest_route(
			self::REST_NAMESPACE,
			'/subscribe',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'subscribe' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Lists subscribers.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function index( WP_REST_Request $request ) {
		$page          = Subscribers::page(
			array(
				'status'   => sanitize_key( (string) $request->get_param( 'status' ) ),
				'list'     => absint( $request->get_param( 'list' ) ),
				'segment'  => absint( $request->get_param( 'segment' ) ),
				'search'   => sanitize_text_field( (string) $request->get_param( 'search' ) ),
				'page'     => absint( $request->get_param( 'page' ) ),
				'per_page' => min( self::IMPORT_LIMIT, max( 1, absint( $request->get_param( 'per_page' ) ? $request->get_param( 'per_page' ) : Subscribers::PER_PAGE ) ) ),
			)
		);
		$page['items'] = array_map( array( $this, 'output' ), $page['items'] );
		$page['counts'] = Subscribers::counts();
		$page['fields'] = Fields::all();
		return rest_ensure_response( $page );
	}

	/**
	 * Adds a subscriber by hand. No confirmation is asked, the site owner vouches for the person.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$email  = isset( $params['email'] ) ? sanitize_email( (string) $params['email'] ) : '';
		if ( ! is_email( $email ) ) {
			return $this->bad_address();
		}
		if ( Subscribers::find_by_email( $email ) ) {
			return new WP_Error( 'smarto_email_exists', __( 'This address is already in your subscribers.', 'smarto-email' ), array( 'status' => 409 ) );
		}

		$result = Subscription::subscribe(
			$email,
			array(
				'first_name' => isset( $params['first_name'] ) ? sanitize_text_field( (string) $params['first_name'] ) : '',
				'last_name'  => isset( $params['last_name'] ) ? sanitize_text_field( (string) $params['last_name'] ) : '',
				'fields'     => isset( $params['fields'] ) ? $params['fields'] : array(),
				'lists'      => isset( $params['lists'] ) ? Lists::ids( $params['lists'] ) : array(),
				'source'     => 'admin',
				'trusted'    => true,
			)
		);
		return is_wp_error( $result ) ? $result : rest_ensure_response( $this->one( $result['id'] ) );
	}

	/**
	 * Changes a subscriber.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		$person = Subscribers::find( $request['id'] );
		if ( ! $person ) {
			return $this->not_found();
		}
		$params = $this->params( $request );
		$fields = array();

		if ( isset( $params['email'] ) ) {
			$email = sanitize_email( (string) $params['email'] );
			if ( ! is_email( $email ) ) {
				return $this->bad_address();
			}
			$other = Subscribers::find_by_email( $email );
			if ( $other && $other['id'] !== $person['id'] ) {
				return new WP_Error( 'smarto_email_exists', __( 'Another subscriber already has this address.', 'smarto-email' ), array( 'status' => 409 ) );
			}
			$fields['email'] = $email;
		}
		foreach ( array( 'first_name', 'last_name' ) as $key ) {
			if ( isset( $params[ $key ] ) ) {
				$fields[ $key ] = sanitize_text_field( (string) $params[ $key ] );
			}
		}
		Subscribers::update( $person['id'], $fields );
		if ( isset( $params['fields'] ) ) {
			Fields::set( $person['id'], $params['fields'] );
		}

		if ( isset( $params['lists'] ) ) {
			Lists::set_for_subscriber( $person['id'], Lists::existing( $params['lists'] ) );
		}
		if ( isset( $params['status'] ) && in_array( $params['status'], Subscribers::STATUSES, true ) ) {
			Subscription::set( $person, $params['status'] );
		}
		return rest_ensure_response( $this->one( $person['id'] ) );
	}

	/**
	 * Deletes a subscriber.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		if ( ! Subscribers::find( $request['id'] ) ) {
			return $this->not_found();
		}
		Subscribers::delete( $request['id'] );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Imports a batch of people. Someone who unsubscribed stays unsubscribed.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function import( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$rows   = isset( $params['rows'] ) && is_array( $params['rows'] ) ? $params['rows'] : array();
		if ( count( $rows ) > self::IMPORT_LIMIT ) {
			/* translators: %d: number of rows. */
			return new WP_Error( 'smarto_email_too_many', sprintf( __( 'Send at most %d rows at a time.', 'smarto-email' ), self::IMPORT_LIMIT ), array( 'status' => 400 ) );
		}
		$lists  = Lists::existing( isset( $params['lists'] ) ? $params['lists'] : array() );
		$result = array_fill_keys( array( 'added', 'updated', 'skipped', 'invalid' ), 0 );

		foreach ( $rows as $row ) {
			$email = is_array( $row ) && isset( $row['email'] ) && is_scalar( $row['email'] ) ? sanitize_email( (string) $row['email'] ) : '';
			if ( ! is_email( $email ) ) {
				++$result['invalid'];
				continue;
			}
			$person = Subscribers::find_by_email( $email );
			if ( $person && 'unsubscribed' === $person['status'] ) {
				++$result['skipped'];
				continue;
			}
			$done = Subscription::subscribe(
				$email,
				array(
					'first_name' => isset( $row['first_name'] ) && is_scalar( $row['first_name'] ) ? sanitize_text_field( (string) $row['first_name'] ) : '',
					'last_name'  => isset( $row['last_name'] ) && is_scalar( $row['last_name'] ) ? sanitize_text_field( (string) $row['last_name'] ) : '',
					'fields'     => isset( $row['fields'] ) ? $row['fields'] : array(),
					'lists'      => $lists,
					'source'     => 'import',
					'trusted'    => true,
				)
			);
			if ( is_wp_error( $done ) ) {
				++$result['invalid'];
			} else {
				++$result[ $person ? 'updated' : 'added' ];
			}
		}
		return rest_ensure_response( $result );
	}

	/**
	 * The custom fields of the subscribers.
	 *
	 * @return \WP_REST_Response
	 */
	public function fields() {
		return rest_ensure_response( array( 'items' => Fields::all() ) );
	}

	/**
	 * Stores the custom fields. A field that is left out is deleted with its values.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function save_fields( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$fields = Fields::save( isset( $params['items'] ) && is_array( $params['items'] ) ? $params['items'] : array() );
		return is_wp_error( $fields ) ? $fields : rest_ensure_response( array( 'items' => $fields ) );
	}

	/**
	 * The sign-up form as it will look, for the screen that sets it up.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function form_preview( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$atts   = array();
		foreach ( array_keys( Form::defaults() ) as $key ) {
			if ( is_array( $params ) && isset( $params[ $key ] ) && is_scalar( $params[ $key ] ) ) {
				$atts[ $key ] = (string) $params[ $key ];
			}
		}
		return rest_ensure_response( array( 'html' => Form::render( $atts ) ) );
	}

	/**
	 * What the settings screen shows about the confirmation email and the public pages.
	 *
	 * @return \WP_REST_Response
	 */
	public function confirmation() {
		return rest_ensure_response( Confirmation::state() );
	}

	/**
	 * Makes the confirmation email the site owner can design, and chooses it.
	 *
	 * @return \WP_REST_Response|WP_Error
	 */
	public function confirmation_start() {
		$id = Confirmation::start();
		return is_wp_error( $id ) ? $id : rest_ensure_response( Confirmation::state() );
	}

	/**
	 * The roles of the site, for the settings of adding users.
	 *
	 * @return \WP_REST_Response
	 */
	public function user_sync() {
		return rest_ensure_response( User_Sync::state() );
	}

	/**
	 * Adds one batch of the users the site already has to the subscribers.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function user_sync_run( WP_REST_Request $request ) {
		return rest_ensure_response( User_Sync::run( absint( $request->get_param( 'offset' ) ) ) );
	}

	/**
	 * Takes a sign-up from the form on the site. Open to everyone.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function subscribe( WP_REST_Request $request ) {
		$input = array();
		foreach ( array( 'email', 'first_name', 'last_name', 'lists', 'need', 'done', 'fields', 'sig', 'consent', 'website' ) as $key ) {
			$value = $request->get_param( $key );
			if ( is_scalar( $value ) ) {
				$input[ $key ] = wp_slash( (string) $value );
			}
		}
		$pick = $request->get_param( 'pick' );
		if ( is_array( $pick ) ) {
			$input['pick'] = array_map( 'absint', array_slice( $pick, 0, 50 ) );
		}
		$extra = $request->get_param( 'cf' );
		if ( is_array( $extra ) ) {
			$input['cf'] = array();
			foreach ( array_slice( $extra, 0, Fields::LIMIT, true ) as $key => $value ) {
				if ( is_scalar( $value ) ) {
					$input['cf'][ $key ] = wp_slash( (string) $value );
				}
			}
		}
		$result   = Form::submit( $input );
		$response = rest_ensure_response( $result );
		$response->set_status( $result['ok'] ? 200 : 400 );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * One subscriber the way the screen gets it.
	 *
	 * @param int $id Subscriber id.
	 * @return array
	 */
	private function one( $id ) {
		$person = $this->output( Subscribers::find( $id ) );
		$lists  = Lists::of_subscribers( array( $person['id'] ) );
		$extra            = Fields::of( array( $person['id'] ) );
		$person['lists']  = $lists[ $person['id'] ];
		$person['fields'] = (object) $extra[ $person['id'] ];
		return $person;
	}

	/**
	 * Leaves out the token. It is what the links in emails are signed with and no screen needs it.
	 *
	 * @param array $person Subscriber.
	 * @return array
	 */
	private function output( array $person ) {
		unset( $person['token'] );
		return $person;
	}

	/**
	 * JSON body of a request as an array.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	private function params( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		return is_array( $params ) ? $params : array();
	}

	/**
	 * The error for an address that is not valid.
	 *
	 * @return WP_Error
	 */
	private function bad_address() {
		return new WP_Error( 'smarto_email_bad_address', __( 'Enter a valid email address.', 'smarto-email' ), array( 'status' => 400 ) );
	}

	/**
	 * The error for a subscriber that is gone.
	 *
	 * @return WP_Error
	 */
	private function not_found() {
		return new WP_Error( 'smarto_email_not_found', __( 'That subscriber no longer exists.', 'smarto-email' ), array( 'status' => 404 ) );
	}
}
