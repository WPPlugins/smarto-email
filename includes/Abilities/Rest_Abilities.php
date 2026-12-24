<?php
/**
 * Abilities that run the REST routes of the plugin.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Abilities;

use WP_Error;
use WP_REST_Request;
use WPSmarto\Email\Core\Capabilities;
use WPSmarto\Email\Core\Rest_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each ability calls the same route the screens use, so the same checks and cleaning apply.
 * Meta: annotations (readonly, destructive, idempotent), confirm (ask the person first) and
 * admin (changes how the plugin works for the whole site rather than one item).
 */
class Rest_Abilities {

	/**
	 * Registers one ability that calls a route.
	 *
	 * @param string $name        Full ability name.
	 * @param array  $args        label, description, method, path ({key} parts come from the input), properties,
	 *                            required, kind (read, write, delete), confirm, admin, category, open, callback (runs instead of the route).
	 */
	public static function add( $name, array $args ) {
		$kind  = isset( $args['kind'] ) ? $args['kind'] : 'read';
		$input = array(
			'type'                 => 'object',
			'properties'           => isset( $args['properties'] ) ? $args['properties'] : array(),
			'additionalProperties' => ! empty( $args['open'] ),
			'default'              => array(),
		);
		if ( ! empty( $args['required'] ) ) {
			$input['required'] = $args['required'];
		}
		$method = $args['method'];
		$path   = $args['path'];

		wp_register_ability(
			$name,
			array(
				'label'               => $args['label'],
				'description'         => $args['description'],
				'category'            => isset( $args['category'] ) ? $args['category'] : Abilities::CATEGORY,
				'input_schema'        => $input,
				'execute_callback'    => isset( $args['callback'] ) ? $args['callback'] : static function ( $input = array() ) use ( $method, $path ) {
					return self::call( $method, $path, (array) $input );
				},
				'permission_callback' => array( Capabilities::class, 'can' ),
				'meta'                => array(
					'annotations'  => array(
						'readonly'    => 'read' === $kind,
						'destructive' => 'delete' === $kind,
						'idempotent'  => 'write' !== $kind,
					),
					'confirm'      => ! empty( $args['confirm'] ) || 'delete' === $kind,
					'admin'        => ! empty( $args['admin'] ),
					'show_in_rest' => false,
				),
			)
		);
	}

	/**
	 * Runs a route of Smarto Email as the current user.
	 *
	 * @param string $method HTTP method.
	 * @param string $path   Path under the namespace, with {name} parts filled from the input.
	 * @param array  $input  Input.
	 * @return mixed|WP_Error
	 */
	public static function call( $method, $path, array $input ) {
		foreach ( array( 'id', 'key', 'version', 'slug', 'step' ) as $part ) {
			if ( false === strpos( $path, '{' . $part . '}' ) ) {
				continue;
			}
			$value = isset( $input[ $part ] ) ? sanitize_key( (string) $input[ $part ] ) : '';
			if ( '' === $value ) {
				/* translators: %s: name of a missing value. */
				return new WP_Error( 'smarto_email_missing', sprintf( __( '"%s" is missing.', 'smarto-email' ), $part ) );
			}
			$path = str_replace( '{' . $part . '}', $value, $path );
			unset( $input[ $part ] );
		}

		$request = new WP_REST_Request( $method, '/' . Rest_Controller::REST_NAMESPACE . $path );
		if ( 'GET' === $method || 'DELETE' === $method ) {
			$request->set_query_params( $input );
		}
		if ( 'GET' !== $method ) {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( (string) wp_json_encode( (object) $input ) );
		}

		$response = rest_do_request( $request );
		if ( $response->is_error() ) {
			return $response->as_error();
		}
		return $response->get_data();
	}

	/**
	 * The abilities of the free plugin beyond designing.
	 */
	public static function register() {
		$p   = Abilities::PREFIX;
		$id  = array( 'type' => 'integer' );
		$pg  = array(
			'type'    => 'integer',
			'minimum' => 1,
		);
		$str = array( 'type' => 'string' );
		$ids = array(
			'type'  => 'array',
			'items' => array( 'type' => 'integer' ),
		);

		// Emails.
		self::add( $p . 'duplicate-email', self::d( __( 'Copy an email', 'smarto-email' ), __( 'Makes a copy of an email.', 'smarto-email' ), 'POST', '/emails/{id}/duplicate', array( 'id' => $id ), 'write', array( 'id' ) ) );
		self::add( $p . 'delete-email', self::d( __( 'Delete an email', 'smarto-email' ), __( 'Deletes an email for good. Campaigns and automations that use it stop working.', 'smarto-email' ), 'DELETE', '/emails/{id}', array( 'id' => $id ), 'delete', array( 'id' ) ) );
		self::add( $p . 'list-versions', self::d( __( 'List versions', 'smarto-email' ), __( 'Earlier versions of an email: id, date, author.', 'smarto-email' ), 'GET', '/emails/{id}/versions', array( 'id' => $id ), 'read', array( 'id' ) ) );
		self::add( $p . 'get-version', self::d( __( 'Get a version', 'smarto-email' ), __( 'One earlier version of an email with its design. To restore it, save its document with update-email.', 'smarto-email' ), 'GET', '/emails/{id}/versions/{version}', array( 'id' => $id, 'version' => $id ), 'read', array( 'id', 'version' ) ) );

		// Templates.
		self::add( $p . 'rename-template', self::d( __( 'Rename a template', 'smarto-email' ), __( 'Changes the name or description of a template made on this site (its id is the number in its slug).', 'smarto-email' ), 'PUT', '/templates/{id}', array( 'id' => $id, 'title' => $str, 'description' => $str ), 'write', array( 'id' ) ) );
		self::add( $p . 'delete-template', self::d( __( 'Delete a template', 'smarto-email' ), __( 'Deletes a template made on this site. Emails made from it stay.', 'smarto-email' ), 'DELETE', '/templates/{id}', array( 'id' => $id ), 'delete', array( 'id' ) ) );

		// WordPress and store emails.
		self::add( $p . 'list-site-emails', self::d( __( 'List site emails', 'smarto-email' ), __( 'The emails WordPress and WooCommerce send, each with whether your design is on and the id of its design email.', 'smarto-email' ), 'GET', '/site-emails', array(), 'read' ) );
		self::add( $p . 'edit-site-email', self::d( __( 'Design a site email', 'smarto-email' ), __( 'Makes the design of one site email editable and answers with its email id. Change it with update-email, then switch it on with switch-site-email.', 'smarto-email' ), 'POST', '/site-emails/{key}/design', array( 'key' => $str ), 'write', array( 'key' ) ) );
		self::add( $p . 'preview-site-email', self::d( __( 'Preview a site email', 'smarto-email' ), __( 'The site email as it would go out with sample data.', 'smarto-email' ), 'GET', '/site-emails/{key}/preview', array( 'key' => $str ), 'read', array( 'key' ) ) );
		self::add( $p . 'test-site-email', self::d( __( 'Test a site email', 'smarto-email' ), __( 'Sends one test of a site email to one address.', 'smarto-email' ), 'POST', '/site-emails/{key}/test', array( 'key' => $str, 'to' => $str ), 'write', array( 'key', 'to' ), true ) );
		self::add( $p . 'switch-site-email', self::d( __( 'Switch a site email', 'smarto-email' ), __( 'Turns your design of a site email on or off. While on, the site sends that email in your design.', 'smarto-email' ), 'POST', '/site-emails/{key}', array( 'key' => $str, 'enabled' => array( 'type' => 'boolean' ) ), 'write', array( 'key', 'enabled' ), true, true ) );
		self::add( $p . 'reset-site-email', self::d( __( 'Reset a site email', 'smarto-email' ), __( 'Throws away your design of a site email; it goes back to the starting design.', 'smarto-email' ), 'DELETE', '/site-emails/{key}/design', array( 'key' => $str ), 'delete', array( 'key' ), true, true ) );

		// Brand.
		self::add( $p . 'get-brand', self::d( __( 'Get the brand kit', 'smarto-email' ), __( 'Company name, address, logo, colors, font and social profiles.', 'smarto-email' ), 'GET', '/brand', array(), 'read' ) );
		self::add( $p . 'update-brand', self::d( __( 'Change the brand kit', 'smarto-email' ), __( 'Saves the given keys of the brand kit: company_name, address, logo_url, logo_alt, logo_width, font, colors, social.', 'smarto-email' ), 'POST', '/brand', array(), 'write', array(), false, true, true ) );
		self::add( $p . 'apply-brand', self::d( __( 'Apply the brand', 'smarto-email' ), __( 'Puts the brand colors, font and logo on existing emails: scope "brand" (emails using the Your brand look) or "all". Each changed email keeps a version from before.', 'smarto-email' ), 'POST', '/brand/apply', array( 'scope' => array( 'type' => 'string', 'enum' => array( 'brand', 'all' ) ), 'social' => array( 'type' => 'boolean' ) ), 'write', array(), true ) );

		// Email log.
		self::add( $p . 'list-log', self::d( __( 'List the email log', 'smarto-email' ), __( 'Emails the site sent, newest first: status (sent or failed), search in subject and recipient, page.', 'smarto-email' ), 'GET', '/log', array( 'status' => $str, 'search' => $str, 'page' => $pg, 'per_page' => $pg ), 'read' ) );
		self::add( $p . 'get-log-entry', self::d( __( 'Get a log entry', 'smarto-email' ), __( 'One sent email with its headers and content when the content was kept.', 'smarto-email' ), 'GET', '/log/{id}', array( 'id' => $id ), 'read', array( 'id' ) ) );
		self::add( $p . 'resend-log-entry', self::d( __( 'Send a logged email again', 'smarto-email' ), __( 'Sends a logged email again to the same recipients.', 'smarto-email' ), 'POST', '/log/{id}/resend', array( 'id' => $id ), 'write', array( 'id' ), true ) );
		self::add( $p . 'delete-log-entry', self::d( __( 'Delete a log entry', 'smarto-email' ), __( 'Deletes one entry of the log.', 'smarto-email' ), 'DELETE', '/log/{id}', array( 'id' => $id ), 'delete', array( 'id' ) ) );
		self::add( $p . 'clear-log', self::d( __( 'Clear the email log', 'smarto-email' ), __( 'Deletes every entry of the log.', 'smarto-email' ), 'DELETE', '/log', array(), 'delete', array(), true, true ) );

		// People who are never tracked.
		self::add( $p . 'list-untracked', self::d( __( 'List untracked people', 'smarto-email' ), __( 'Addresses whose opens and clicks are never counted.', 'smarto-email' ), 'GET', '/tracking/optouts', array( 'search' => $str, 'page' => $pg ), 'read' ) );
		self::add( $p . 'add-untracked', self::d( __( 'Stop tracking an address', 'smarto-email' ), __( 'Opens and clicks of this address are never counted.', 'smarto-email' ), 'POST', '/tracking/optouts', array( 'email' => $str ), 'write', array( 'email' ) ) );
		self::add( $p . 'remove-untracked', self::d( __( 'Track an address again', 'smarto-email' ), __( 'Takes an address off the untracked list.', 'smarto-email' ), 'DELETE', '/tracking/optouts', array( 'email' => $str ), 'write', array( 'email' ) ) );

		// Subscribers.
		$person = array(
			'email'      => $str,
			'first_name' => $str,
			'last_name'  => $str,
			'lists'      => $ids,
			'fields'     => array(
				'type'        => 'object',
				'description' => __( 'Values of your own fields by key, see list-fields.', 'smarto-email' ),
			),
		);
		self::add( $p . 'list-subscribers', self::d( __( 'List subscribers', 'smarto-email' ), __( 'People with their status, lists and fields: filter by status (subscribed, pending, unsubscribed), list id, segment id or a search.', 'smarto-email' ), 'GET', '/subscribers', array( 'status' => $str, 'list' => $id, 'segment' => $id, 'search' => $str, 'page' => $pg, 'per_page' => $pg ), 'read' ) );
		self::add( $p . 'add-subscriber', self::d( __( 'Add a subscriber', 'smarto-email' ), __( 'Adds a person as subscribed, without a confirmation email. Only add people who agreed to get emails.', 'smarto-email' ), 'POST', '/subscribers', $person, 'write', array( 'email' ), true ) );
		self::add( $p . 'update-subscriber', self::d( __( 'Change a subscriber', 'smarto-email' ), __( 'Changes the address, name, lists, fields or status (subscribed, unsubscribed) of a person.', 'smarto-email' ), 'PUT', '/subscribers/{id}', array( 'id' => $id, 'status' => $str ) + $person, 'write', array( 'id' ) ) );
		self::add( $p . 'delete-subscriber', self::d( __( 'Delete a subscriber', 'smarto-email' ), __( 'Deletes a person and their list memberships for good.', 'smarto-email' ), 'DELETE', '/subscribers/{id}', array( 'id' => $id ), 'delete', array( 'id' ) ) );
		self::add( $p . 'import-subscribers', self::d( __( 'Import subscribers', 'smarto-email' ), __( 'Adds up to 500 people at once: rows of { email, first_name, last_name, fields }, put on the given lists. Only import people who agreed to get emails.', 'smarto-email' ), 'POST', '/subscribers/import', array( 'rows' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ), 'lists' => $ids ), 'write', array( 'rows' ), true ) );
		self::add( $p . 'list-fields', self::d( __( 'List subscriber fields', 'smarto-email' ), __( 'Your own subscriber fields: key, label, type (text, number, date).', 'smarto-email' ), 'GET', '/subscriber-fields', array(), 'read' ) );
		self::add( $p . 'save-fields', self::d( __( 'Save subscriber fields', 'smarto-email' ), __( 'Saves the whole list of your own fields as items of { key, label, type }. A field left out is deleted with its values.', 'smarto-email' ), 'POST', '/subscriber-fields', array( 'items' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ) ), 'write', array( 'items' ), true, true ) );

		// Lists.
		self::add( $p . 'list-lists', self::d( __( 'List the lists', 'smarto-email' ), __( 'Subscriber lists with how many people are on each.', 'smarto-email' ), 'GET', '/lists', array(), 'read' ) );
		self::add( $p . 'create-list', self::d( __( 'Create a list', 'smarto-email' ), __( 'Adds a subscriber list.', 'smarto-email' ), 'POST', '/lists', array( 'name' => $str, 'description' => $str ), 'write', array( 'name' ) ) );
		self::add( $p . 'update-list', self::d( __( 'Change a list', 'smarto-email' ), __( 'Renames a list or changes its description.', 'smarto-email' ), 'PUT', '/lists/{id}', array( 'id' => $id, 'name' => $str, 'description' => $str ), 'write', array( 'id' ) ) );
		self::add( $p . 'delete-list', self::d( __( 'Delete a list', 'smarto-email' ), __( 'Deletes a list. The people stay subscribers.', 'smarto-email' ), 'DELETE', '/lists/{id}', array( 'id' => $id ), 'delete', array( 'id' ) ) );

		// Segments.
		$rules = array(
			'type'        => 'array',
			'items'       => array( 'type' => 'object' ),
			'description' => __( 'Rules of { field, op, value }. Fields: list (in, not_in, list id), signed_up (within, not_within days; after, before YYYY-MM-DD), source (is, is_not), email (contains, not_contains), name (has, missing), campaign (sent, not_sent, campaign id), cf_<field key> for your own fields. More fields when an add-on adds them.', 'smarto-email' ),
		);
		$match = array(
			'type' => 'string',
			'enum' => array( 'all', 'any' ),
		);
		self::add( $p . 'list-segments', self::d( __( 'List segments', 'smarto-email' ), __( 'Saved segments with their rules and how many subscribed people fit.', 'smarto-email' ), 'GET', '/segments', array(), 'read' ) );
		self::add( $p . 'count-segment', self::d( __( 'Count a segment', 'smarto-email' ), __( 'How many subscribed people fit some rules, without saving.', 'smarto-email' ), 'POST', '/segments/count', array( 'match' => $match, 'rules' => $rules ), 'read', array( 'rules' ) ) );
		self::add( $p . 'create-segment', self::d( __( 'Create a segment', 'smarto-email' ), __( 'Saves a segment: a name, match all or any, and rules.', 'smarto-email' ), 'POST', '/segments', array( 'name' => $str, 'match' => $match, 'rules' => $rules ), 'write', array( 'name', 'rules' ) ) );
		self::add( $p . 'update-segment', self::d( __( 'Change a segment', 'smarto-email' ), __( 'Changes the name, match or rules of a segment.', 'smarto-email' ), 'PUT', '/segments/{id}', array( 'id' => $id, 'name' => $str, 'match' => $match, 'rules' => $rules ), 'write', array( 'id' ) ) );
		self::add( $p . 'delete-segment', self::d( __( 'Delete a segment', 'smarto-email' ), __( 'Deletes a segment. Campaigns waiting for it must get another one first.', 'smarto-email' ), 'DELETE', '/segments/{id}', array( 'id' => $id ), 'delete', array( 'id' ) ) );

		// Campaigns.
		$campaign = array(
			'name'       => $str,
			'subject'    => $str,
			'email_id'   => $id,
			'lists'      => $ids,
			'segment_id' => $id,
		);
		self::add( $p . 'list-campaigns', self::d( __( 'List campaigns', 'smarto-email' ), __( 'Campaigns with status, audience and numbers (sent, opened, clicked).', 'smarto-email' ), 'GET', '/campaigns', array( 'page' => $pg, 'per_page' => $pg ), 'read' ) );
		self::add( $p . 'get-campaign', self::d( __( 'Get a campaign report', 'smarto-email' ), __( 'One campaign with its numbers and failed addresses.', 'smarto-email' ), 'GET', '/campaigns/{id}', array( 'id' => $id ), 'read', array( 'id' ) ) );
		self::add( $p . 'create-campaign', self::d( __( 'Create a campaign', 'smarto-email' ), __( 'Saves a campaign as a draft: name, subject, email_id (the design), lists (empty means every subscribed person) and an optional segment_id. Nothing is sent.', 'smarto-email' ), 'POST', '/campaigns', $campaign, 'write', array( 'name' ) ) );
		self::add( $p . 'update-campaign', self::d( __( 'Change a campaign', 'smarto-email' ), __( 'Changes a draft campaign.', 'smarto-email' ), 'PUT', '/campaigns/{id}', array( 'id' => $id ) + $campaign, 'write', array( 'id' ) ) );
		self::add( $p . 'test-campaign', self::d( __( 'Test a campaign', 'smarto-email' ), __( 'Sends one test of a campaign to one address.', 'smarto-email' ), 'POST', '/campaigns/{id}/test', array( 'id' => $id, 'to' => $str ), 'write', array( 'id', 'to' ), true ) );
		self::add( $p . 'send-campaign', self::d( __( 'Send or schedule a campaign', 'smarto-email' ), __( 'Sends a draft campaign to its audience now, or at "at" (YYYY-MM-DDTHH:MM in the time of the site). Emails that left cannot be taken back.', 'smarto-email' ), 'POST', '/campaigns/{id}/send', array( 'id' => $id, 'at' => $str ), 'write', array( 'id' ), true ) );
		self::add( $p . 'pause-campaign', self::d( __( 'Pause a campaign', 'smarto-email' ), __( 'Pauses a sending campaign, or cancels the schedule of a scheduled one.', 'smarto-email' ), 'POST', '/campaigns/{id}/pause', array( 'id' => $id ), 'write', array( 'id' ) ) );
		self::add( $p . 'resume-campaign', self::d( __( 'Go on with a campaign', 'smarto-email' ), __( 'Goes on sending a paused campaign, or tries the failed emails of a sent one again.', 'smarto-email' ), 'POST', '/campaigns/{id}/resume', array( 'id' => $id ), 'write', array( 'id' ), true ) );
		self::add( $p . 'duplicate-campaign', self::d( __( 'Copy a campaign', 'smarto-email' ), __( 'Makes a draft copy of a campaign.', 'smarto-email' ), 'POST', '/campaigns/{id}/duplicate', array( 'id' => $id ), 'write', array( 'id' ) ) );
		self::add( $p . 'delete-campaign', self::d( __( 'Delete a campaign', 'smarto-email' ), __( 'Deletes a campaign that is not sending, with its report.', 'smarto-email' ), 'DELETE', '/campaigns/{id}', array( 'id' => $id ), 'delete', array( 'id' ) ) );

		// Settings.
		self::add( $p . 'get-settings', self::d( __( 'Get the settings', 'smarto-email' ), __( 'The settings of Smarto Email: sender, log, tracking, double opt-in, campaign speed, pages and user sync.', 'smarto-email' ), 'GET', '/settings', array(), 'read' ) );
		self::add( $p . 'update-settings', self::d( __( 'Change the settings', 'smarto-email' ), __( 'Saves the given keys of get-settings. Turning on tracking or switching off double opt-in changes what subscribers get; ask the person first.', 'smarto-email' ), 'POST', '/settings', array(), 'write', array(), true, true, true ) );
	}

	/**
	 * Arguments for add(), in a short form.
	 *
	 * @param string   $label       Label.
	 * @param string   $description Description.
	 * @param string   $method      HTTP method.
	 * @param string   $path        Path.
	 * @param array    $properties  Input properties.
	 * @param string   $kind        read, write or delete.
	 * @param string[] $required    Required properties.
	 * @param bool     $confirm     Ask the person first.
	 * @param bool     $admin       Changes how the plugin works for the whole site.
	 * @param bool     $open        Accept any keys, for settings objects.
	 * @return array
	 */
	private static function d( $label, $description, $method, $path, array $properties, $kind, array $required = array(), $confirm = false, $admin = false, $open = false ) {
		return array(
			'label'       => $label,
			'description' => $description,
			'method'      => $method,
			'path'        => $path,
			'properties'  => $properties,
			'kind'        => $kind,
			'required'    => $required,
			'confirm'     => $confirm,
			'admin'       => $admin,
			'open'        => $open,
		);
	}
}
