<?php
/**
 * REST routes for the site emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\SiteEmails;

use WP_Error;
use WP_REST_Request;
use WP_REST_Server;
use WPSmarto\Email\Core\Rest_Controller;
use WPSmarto\Email\Emails\Repository;
use WPSmarto\Email\Sending\Sender;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * List the site emails, switch one on or off, open or reset its design, preview it and send a test.
 */
class Rest_Routes extends Rest_Controller {

	/**
	 * Registers the routes.
	 */
	public function register() {
		$key = '/site-emails/(?P<key>[a-z0-9_]+)';

		$this->route( '/site-emails', WP_REST_Server::READABLE, array( $this, 'index' ) );
		$this->route( $key, WP_REST_Server::CREATABLE, array( $this, 'update' ) );
		$this->route( $key . '/design', WP_REST_Server::CREATABLE, array( $this, 'design' ) );
		$this->route( $key . '/design', WP_REST_Server::DELETABLE, array( $this, 'reset' ) );
		$this->route( $key . '/preview', WP_REST_Server::READABLE, array( $this, 'preview' ) );
		$this->route( $key . '/test', WP_REST_Server::CREATABLE, array( $this, 'test' ) );
	}

	/**
	 * Lists the site emails in their groups.
	 *
	 * @return \WP_REST_Response
	 */
	public function index() {
		/**
		 * Fires before the site emails are listed, so integrations can look for new emails of their plugin.
		 */
		do_action( 'smarto_email_site_emails_listing' );
		Types::flush();

		$groups = array();
		foreach ( Types::groups() as $group => $label ) {
			$groups[] = array(
				'key'   => $group,
				'label' => $label,
			);
		}
		$items = array();
		foreach ( array_keys( Types::all() ) as $key ) {
			$items[] = $this->item( $key );
		}
		return rest_ensure_response(
			array(
				'groups' => $groups,
				'items'  => $items,
			)
		);
	}

	/**
	 * Switches a site email on or off.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		$key = $this->key( $request );
		if ( is_wp_error( $key ) ) {
			return $key;
		}
		$params = $request->get_json_params();
		if ( is_array( $params ) && array_key_exists( 'enabled', $params ) ) {
			Store::set_enabled( $key, (bool) $params['enabled'] );
		}
		return rest_ensure_response( $this->item( $key ) );
	}

	/**
	 * Makes the design editable and returns the email to open in the builder.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function design( WP_REST_Request $request ) {
		$key = $this->key( $request );
		if ( is_wp_error( $key ) ) {
			return $key;
		}
		$id = Store::email_id( $key );
		if ( ! $id ) {
			$type = Types::get( $key );
			$id   = Repository::create( $type['title'], $type['subject'], Designs::document( $key ) );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			Store::set_email_id( $key, $id );
		}
		return rest_ensure_response( $this->item( $key ) );
	}

	/**
	 * Throws the edited design away.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function reset( WP_REST_Request $request ) {
		$key = $this->key( $request );
		if ( is_wp_error( $key ) ) {
			return $key;
		}
		Store::reset( $key );
		return rest_ensure_response( $this->item( $key ) );
	}

	/**
	 * The email as it will be sent, filled with sample values.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function preview( WP_REST_Request $request ) {
		$key = $this->key( $request );
		if ( is_wp_error( $key ) ) {
			return $key;
		}
		$data     = $this->sample_data();
		$composed = Composer::compose( $key, $data['vars'], wp_get_current_user(), true, $data );
		if ( ! $composed ) {
			return $this->empty_design();
		}
		return rest_ensure_response( $composed );
	}

	/**
	 * Sends the email with sample values to one address.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function test( WP_REST_Request $request ) {
		$key = $this->key( $request );
		if ( is_wp_error( $key ) ) {
			return $key;
		}
		$params = $request->get_json_params();
		$to     = is_array( $params ) && isset( $params['to'] ) ? sanitize_email( $params['to'] ) : '';
		if ( ! is_email( $to ) ) {
			return new WP_Error( 'smarto_email_bad_address', __( 'Enter a valid email address.', 'smarto-email' ), array( 'status' => 400 ) );
		}

		$data     = $this->sample_data();
		$composed = Composer::compose( $key, $data['vars'], wp_get_current_user(), false, $data );
		if ( ! $composed ) {
			return $this->empty_design();
		}
		/* translators: %s: subject line of the email. */
		$result = Sender::send( $to, sprintf( __( '[Test] %s', 'smarto-email' ), $composed['subject'] ), $composed['html'], $composed['text'], 'test' );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 500 ) );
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
	 * One site email as plain data for the app.
	 *
	 * @param string $key Type key.
	 * @return array
	 */
	private function item( $key ) {
		$type   = Types::get( $key );
		$id     = Store::email_id( $key );
		$source = Composer::source( $key );

		return array(
			'key'         => $key,
			'group'       => isset( $type['group'] ) ? (string) $type['group'] : 'other',
			'title'       => isset( $type['title'] ) ? (string) $type['title'] : $key,
			'description' => isset( $type['description'] ) ? (string) $type['description'] : '',
			'recipient'   => isset( $type['recipient'] ) ? (string) $type['recipient'] : '',
			'subject'     => $source ? $source['subject'] : '',
			'enabled'     => Store::is_enabled( $key ),
			'email_id'    => $id,
			'origin'      => isset( $type['origin'] ) ? (string) $type['origin'] : '',
			'notice'      => isset( $type['notice'] ) ? (string) $type['notice'] : '',
		);
	}

	/**
	 * The data a preview or a test send is filled with.
	 *
	 * @return array
	 */
	private function sample_data() {
		/** This filter is documented in includes/Emails/Rest_Routes.php */
		$data = apply_filters( 'smarto_email_preview_data', array( 'user' => wp_get_current_user() ) );
		$data = is_array( $data ) ? $data : array();
		unset( $data['user'] );
		$data['vars'] = isset( $data['vars'] ) && is_array( $data['vars'] ) ? $data['vars'] : Types::samples();
		return $data;
	}

	/**
	 * The type key of a request, or an error.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return string|WP_Error
	 */
	private function key( WP_REST_Request $request ) {
		$key = sanitize_key( (string) $request['key'] );
		return Types::get( $key ) ? $key : new WP_Error( 'smarto_email_no_site_email', __( 'That email was not found.', 'smarto-email' ), array( 'status' => 404 ) );
	}

	/**
	 * The error for a design without content.
	 *
	 * @return WP_Error
	 */
	private function empty_design() {
		return new WP_Error( 'smarto_email_empty_design', __( 'This design is empty. Add a block to it or reset it.', 'smarto-email' ), array( 'status' => 400 ) );
	}
}
