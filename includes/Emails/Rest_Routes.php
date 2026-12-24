<?php
/**
 * REST routes for emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Emails;

use WP_Error;
use WP_REST_Request;
use WP_REST_Server;
use WPSmarto\Email\Brand\Kit;
use WPSmarto\Email\Core\Rest_Controller;
use WPSmarto\Email\Document\Schema;
use WPSmarto\Email\MergeTags\Resolver;
use WPSmarto\Email\Renderer\Html_Renderer;
use WPSmarto\Email\Renderer\Size_Check;
use WPSmarto\Email\Renderer\Text_Renderer;
use WPSmarto\Email\Sending\Sender;
use WPSmarto\Email\Templates\Library as Templates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * List, create, read, save, copy and delete emails, render a design, and send a test.
 */
class Rest_Routes extends Rest_Controller {

	/**
	 * Registers the routes.
	 */
	public function register() {
		$id = '/emails/(?P<id>\d+)';

		$this->route( '/emails', WP_REST_Server::READABLE, array( $this, 'index' ) );
		$this->route( '/emails', WP_REST_Server::CREATABLE, array( $this, 'create' ) );
		$this->route( $id, WP_REST_Server::READABLE, array( $this, 'read' ) );
		$this->route( $id, WP_REST_Server::EDITABLE, array( $this, 'update' ) );
		$this->route( $id, WP_REST_Server::DELETABLE, array( $this, 'delete' ) );
		$this->route( $id . '/duplicate', WP_REST_Server::CREATABLE, array( $this, 'duplicate' ) );
		$this->route( $id . '/test', WP_REST_Server::CREATABLE, array( $this, 'test' ) );
		$this->route( $id . '/versions', WP_REST_Server::READABLE, array( $this, 'versions' ) );
		$this->route( $id . '/versions/(?P<version>\d+)', WP_REST_Server::READABLE, array( $this, 'version' ) );
		$this->route( '/render', WP_REST_Server::CREATABLE, array( $this, 'render' ) );
	}

	/**
	 * Lists emails.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function index( WP_REST_Request $request ) {
		return rest_ensure_response(
			Repository::page(
				sanitize_text_field( (string) $request->get_param( 'search' ) ),
				absint( $request->get_param( 'page' ) ),
				$this->per_page( $request, Repository::PER_PAGE )
			)
		);
	}

	/**
	 * Creates an email, blank or from a template.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		$params   = $this->params( $request );
		$title    = isset( $params['title'] ) ? (string) $params['title'] : '';
		$subject  = '';
		$document = Schema::blank();
		if ( Kit::is_saved() ) {
			$document['settings'] = Kit::document_settings();
		}

		if ( ! empty( $params['template'] ) ) {
			$template = Templates::get( sanitize_key( $params['template'] ) );
			if ( ! $template ) {
				return new WP_Error( 'smarto_email_no_template', __( 'That template was not found.', 'smarto-email' ), array( 'status' => 404 ) );
			}
			$document = $template['document'];
			$subject  = $template['subject'];
			if ( '' === $title ) {
				$title = $template['title'];
			}
		}

		$id = Repository::create( $title, $subject, $document );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		return rest_ensure_response( Repository::to_array( Repository::find( $id ), true ) );
	}

	/**
	 * Reads one email with its design.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function read( WP_REST_Request $request ) {
		$post = Repository::find( $request['id'] );
		return $post ? rest_ensure_response( Repository::to_array( $post, true ) ) : Repository::not_found();
	}

	/**
	 * Saves an email.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$fields = array();
		foreach ( array( 'title', 'subject', 'document' ) as $key ) {
			if ( array_key_exists( $key, $params ) ) {
				$fields[ $key ] = $params[ $key ];
			}
		}

		$result = Repository::update( $request['id'], $fields, ! empty( $params['checkpoint'] ) );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( Repository::to_array( Repository::find( $request['id'] ) ) );
	}

	/**
	 * Lists the kept versions of an email.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function versions( WP_REST_Request $request ) {
		if ( ! Repository::find( $request['id'] ) ) {
			return Repository::not_found();
		}
		return rest_ensure_response( array( 'items' => Repository::versions( $request['id'] ) ) );
	}

	/**
	 * Reads one kept version of an email with its design.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function version( WP_REST_Request $request ) {
		$version = Repository::version( $request['id'], $request['version'] );
		return is_wp_error( $version ) ? $version : rest_ensure_response( $version );
	}

	/**
	 * Deletes an email.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		$result = Repository::delete( $request['id'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Copies an email.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function duplicate( WP_REST_Request $request ) {
		$id = Repository::duplicate( $request['id'] );
		return is_wp_error( $id ) ? $id : rest_ensure_response( Repository::to_array( Repository::find( $id ) ) );
	}

	/**
	 * Renders a design the way it will be sent. Used by the preview.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function render( WP_REST_Request $request ) {
		$params   = $this->params( $request );
		$document = isset( $params['document'] ) ? $params['document'] : Schema::blank();
		$args     = $this->render_args( isset( $params['subject'] ) ? $params['subject'] : '' );
		$html     = Html_Renderer::render( $document, $args + array( 'force_dark' => ! empty( $params['dark'] ) ) );

		return rest_ensure_response(
			array(
				'subject' => $args['subject'],
				'html'    => $html,
				'text'    => Text_Renderer::render( $document, $args ),
				'size'    => Size_Check::measure( $html ),
			)
		);
	}

	/**
	 * Sends a test of an email to one address.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function test( WP_REST_Request $request ) {
		$post = Repository::find( $request['id'] );
		if ( ! $post ) {
			return Repository::not_found();
		}
		$params = $this->params( $request );
		$to     = isset( $params['to'] ) ? sanitize_email( $params['to'] ) : '';
		if ( ! is_email( $to ) ) {
			return new WP_Error( 'smarto_email_bad_address', __( 'Enter a valid email address.', 'smarto-email' ), array( 'status' => 400 ) );
		}

		$document = isset( $params['document'] ) ? $params['document'] : Repository::document( $post->ID );
		$subject  = isset( $params['subject'] ) ? sanitize_text_field( (string) $params['subject'] ) : (string) get_post_meta( $post->ID, Post_Type::META_SUBJECT, true );
		if ( '' === trim( $subject ) ) {
			$subject = $post->post_title;
		}
		/* translators: %s: subject line of the email. */
		$subject = sprintf( __( '[Test] %s', 'smarto-email' ), $subject );

		$result = Sender::send_document( $to, $subject, $document, $this->sample_data(), 'test' );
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
	 * Render arguments for a preview: the person looking at it stands in for the recipient.
	 *
	 * @param mixed $subject Subject line.
	 * @return array
	 */
	private function render_args( $subject ) {
		$data     = $this->sample_data();
		$resolver = new Resolver( $data, true );
		return array(
			'subject' => $resolver->resolve( sanitize_text_field( (string) $subject ), Resolver::RAW ),
			'data'    => $data,
			'preview' => true,
		);
	}

	/**
	 * Data for a preview or a test: the person looking stands in for the recipient.
	 *
	 * @return array
	 */
	private function sample_data() {
		/**
		 * Filters the data a preview or a test send is filled with.
		 *
		 * @param array $data Send data.
		 */
		$data = apply_filters( 'smarto_email_preview_data', array( 'user' => wp_get_current_user() ) );
		return is_array( $data ) ? $data : array();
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
}
