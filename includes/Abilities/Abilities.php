<?php
/**
 * What AI apps may do with Smarto Email, through the WordPress Abilities API.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Abilities;

use WP_Error;
use WPSmarto\Email\Admin\Menu;
use WPSmarto\Email\Brand\Kit;
use WPSmarto\Email\Core\Capabilities;
use WPSmarto\Email\Document\Schema;
use WPSmarto\Email\Emails\Post_Type;
use WPSmarto\Email\Emails\Repository;
use WPSmarto\Email\Sending\Sender;
use WPSmarto\Email\Templates\Library as Templates;
use WPSmarto\Email\Templates\Own;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Design abilities: read the format, list, read, create and change emails, check them, keep them as templates and send
 * a test. Nothing here reaches subscribers. An MCP server such as Smart MCP shows them to AI apps.
 */
class Abilities {

	const CATEGORY = 'smarto-email';
	const PREFIX   = 'smarto-email/';
	const PER_PAGE = 20;

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
		add_filter( 'smarto_email_ability_list', array( __CLASS__, 'all' ) );
	}

	/**
	 * Every ability of Smarto Email and its add-ons, for MCP servers that support older WordPress versions
	 * and so should not call the Abilities API themselves: apply_filters( 'smarto_email_ability_list', array() ).
	 *
	 * @param array $list Abilities so far.
	 * @return \WP_Ability[]
	 */
	public static function all( $list = array() ) {
		if ( ! did_action( 'init' ) ) {
			return (array) $list;
		}
		return array_merge( (array) $list, wp_get_abilities( array( 'category' => self::CATEGORY ) ) );
	}

	/**
	 * The category the abilities of Smarto Email and its add-ons share.
	 */
	public static function category() {
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Smarto Email', 'smarto-email' ),
				'description' => __( 'Design emails and templates with Smarto Email.', 'smarto-email' ),
			)
		);
	}

	/**
	 * Registers the abilities.
	 */
	public static function register() {
		$id       = array(
			'type'        => 'integer',
			'description' => __( 'Email id from list-emails.', 'smarto-email' ),
		);
		$design   = array(
			'type'        => 'object',
			'description' => __( 'The design: { settings, rows }, as design-guide explains.', 'smarto-email' ),
		);
		$subject  = array(
			'type'        => 'string',
			'description' => __( 'Subject line. Merge tags work.', 'smarto-email' ),
		);
		$title    = array(
			'type'        => 'string',
			'description' => __( 'Name of the email, only the site owner sees it.', 'smarto-email' ),
		);
		$readonly = array(
			'readonly'    => true,
			'destructive' => false,
			'idempotent'  => true,
		);
		$write    = array(
			'readonly'    => false,
			'destructive' => false,
			'idempotent'  => false,
		);

		self::add(
			'design-guide',
			__( 'Design guide', 'smarto-email' ),
			__( 'How to write an email design for this site: the document format, every block with its attributes, looks, the brand kit and the merge tags. Read it before creating or changing a design.', 'smarto-email' ),
			array(),
			array( __CLASS__, 'design_guide' ),
			$readonly
		);
		self::add(
			'list-emails',
			__( 'List emails', 'smarto-email' ),
			__( 'Emails designed in Smarto Email, newest edit first, with a search.', 'smarto-email' ),
			array(
				'search' => array( 'type' => 'string' ),
				'page'   => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
			),
			array( __CLASS__, 'list_emails' ),
			$readonly
		);
		self::add(
			'get-email',
			__( 'Get an email', 'smarto-email' ),
			__( 'One email with its subject and its whole design.', 'smarto-email' ),
			array( 'id' => $id ),
			array( __CLASS__, 'get_email' ),
			$readonly,
			array( 'id' )
		);
		self::add(
			'create-email',
			__( 'Create an email', 'smarto-email' ),
			__( 'Saves a new email from a design, or from a template slug of list-templates, and gives the link to open it in the builder. Answers with the problems found in the design.', 'smarto-email' ),
			array(
				'title'    => $title,
				'subject'  => $subject,
				'document' => $design,
				'template' => array(
					'type'        => 'string',
					'description' => __( 'Start from this template slug instead of a design.', 'smarto-email' ),
				),
			),
			array( __CLASS__, 'create_email' ),
			$write
		);
		self::add(
			'update-email',
			__( 'Change an email', 'smarto-email' ),
			__( 'Saves a new name, subject or whole design for an email. The version before stays in its history and can be restored in the builder. Answers with the problems found in the design.', 'smarto-email' ),
			array(
				'id'       => $id,
				'title'    => $title,
				'subject'  => $subject,
				'document' => $design,
			),
			array( __CLASS__, 'update_email' ),
			$write,
			array( 'id' )
		);
		self::add(
			'check-design',
			__( 'Check a design', 'smarto-email' ),
			__( 'Checks a design or a saved email without saving: problems, unknown merge tags, the size against the limit of some inboxes, and the plain text version. Set html to also get the HTML.', 'smarto-email' ),
			array(
				'id'       => $id,
				'document' => $design,
				'subject'  => $subject,
				'html'     => array( 'type' => 'boolean' ),
			),
			array( __CLASS__, 'check_design' ),
			$readonly
		);
		self::add(
			'list-templates',
			__( 'List templates', 'smarto-email' ),
			__( 'The templates on this site: the ones made here first, then the starters, optionally one category.', 'smarto-email' ),
			array(
				'category' => array( 'type' => 'string' ),
			),
			array( __CLASS__, 'list_templates' ),
			$readonly
		);
		self::add(
			'get-template',
			__( 'Get a template', 'smarto-email' ),
			__( 'One template with its subject and its whole design, as a starting point.', 'smarto-email' ),
			array( 'slug' => array( 'type' => 'string' ) ),
			array( __CLASS__, 'get_template' ),
			$readonly,
			array( 'slug' )
		);
		self::add(
			'save-as-template',
			__( 'Save as a template', 'smarto-email' ),
			__( 'Keeps a copy of an email as a template of this site, so new emails can start from it.', 'smarto-email' ),
			array(
				'email_id'    => $id,
				'title'       => array( 'type' => 'string' ),
				'description' => array( 'type' => 'string' ),
			),
			array( __CLASS__, 'save_as_template' ),
			$write,
			array( 'email_id' )
		);
		self::add(
			'send-test',
			__( 'Send a test', 'smarto-email' ),
			__( 'Sends one test of an email to one address, by default the address of the person using the AI app. The subject starts with [Test].', 'smarto-email' ),
			array(
				'id' => $id,
				'to' => array(
					'type'   => 'string',
					'format' => 'email',
				),
			),
			array( __CLASS__, 'send_test' ),
			$write + array( 'confirm' => true ),
			array( 'id' )
		);

		Rest_Abilities::register();

		/**
		 * Fires after the abilities of Smarto Email are registered. Add-ons register theirs here, in the
		 * category Abilities::CATEGORY.
		 */
		do_action( 'smarto_email_abilities' );
	}

	/**
	 * Registers one ability of Smarto Email.
	 *
	 * @param string   $name        Name after the prefix.
	 * @param string   $label       Label.
	 * @param string   $description What it does, for the AI app.
	 * @param array    $properties  Input properties.
	 * @param callable $callback    What runs.
	 * @param array    $annotations readonly, destructive, idempotent, and confirm for actions to ask about first.
	 * @param string[] $required    Required properties.
	 */
	private static function add( $name, $label, $description, array $properties, $callback, array $annotations, array $required = array() ) {
		$confirm = ! empty( $annotations['confirm'] );
		unset( $annotations['confirm'] );
		$input = array(
			'type'                 => 'object',
			'properties'           => $properties,
			'additionalProperties' => false,
			'default'              => array(),
		);
		if ( $required ) {
			$input['required'] = $required;
		}
		wp_register_ability(
			self::PREFIX . $name,
			array(
				'label'               => $label,
				'description'         => $description,
				'category'            => self::CATEGORY,
				'input_schema'        => $input,
				'execute_callback'    => $callback,
				'permission_callback' => array( Capabilities::class, 'can' ),
				'meta'                => array(
					'annotations'  => $annotations,
					'confirm'      => $confirm,
					'admin'        => false,
					'show_in_rest' => false,
				),
			)
		);
	}

	/**
	 * The design guide.
	 *
	 * @return array
	 */
	public static function design_guide() {
		return Guide::get();
	}

	/**
	 * A page of emails.
	 *
	 * @param array $input search and page.
	 * @return array
	 */
	public static function list_emails( $input = array() ) {
		$input  = (array) $input;
		$result = Repository::page( isset( $input['search'] ) ? sanitize_text_field( $input['search'] ) : '', isset( $input['page'] ) ? absint( $input['page'] ) : 1, self::PER_PAGE );
		foreach ( $result['items'] as $index => $item ) {
			unset( $result['items'][ $index ]['size'] );
			$result['items'][ $index ]['builder_url'] = self::builder_url( $item['id'] );
		}
		return $result;
	}

	/**
	 * One email with its design.
	 *
	 * @param array $input id.
	 * @return array|WP_Error
	 */
	public static function get_email( $input = array() ) {
		$post = Repository::find( isset( $input['id'] ) ? absint( $input['id'] ) : 0 );
		if ( ! $post ) {
			return Repository::not_found();
		}
		return Repository::to_array( $post, true ) + array( 'builder_url' => self::builder_url( $post->ID ) );
	}

	/**
	 * A new email from a design or a template.
	 *
	 * @param array $input title, subject, document or template.
	 * @return array|WP_Error
	 */
	public static function create_email( $input = array() ) {
		$input    = (array) $input;
		$title    = isset( $input['title'] ) ? (string) $input['title'] : '';
		$subject  = isset( $input['subject'] ) ? (string) $input['subject'] : '';
		$problems = array();

		if ( ! empty( $input['template'] ) ) {
			$template = Templates::get( sanitize_key( $input['template'] ) );
			if ( ! $template ) {
				return new WP_Error( 'smarto_email_no_template', __( 'That template was not found. Use a slug from list-templates.', 'smarto-email' ) );
			}
			$document = $template['document'];
			$subject  = '' !== $subject ? $subject : $template['subject'];
			$title    = '' !== $title ? $title : $template['title'];
		} elseif ( isset( $input['document'] ) ) {
			$checked  = Check::clean( $input['document'] );
			$document = $checked['document'];
			$problems = $checked['problems'];
		} else {
			$document = Schema::blank();
			if ( Kit::is_saved() ) {
				$document['settings'] = Kit::document_settings();
			}
		}

		$id = Repository::create( $title, $subject, $document );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		return self::saved( $id, $problems );
	}

	/**
	 * Changes an email.
	 *
	 * @param array $input id and title, subject or document.
	 * @return array|WP_Error
	 */
	public static function update_email( $input = array() ) {
		$input    = (array) $input;
		$id       = isset( $input['id'] ) ? absint( $input['id'] ) : 0;
		$fields   = array_intersect_key( $input, array_flip( array( 'title', 'subject' ) ) );
		$problems = array();
		if ( ! Repository::find( $id ) ) {
			return Repository::not_found();
		}
		if ( isset( $input['document'] ) ) {
			$checked            = Check::clean( $input['document'] );
			$fields['document'] = $checked['document'];
			$problems           = $checked['problems'];
		}
		if ( ! $fields ) {
			return new WP_Error( 'smarto_email_nothing', __( 'Send a title, a subject or a document to change.', 'smarto-email' ) );
		}
		$result = Repository::update( $id, $fields, true );
		return is_wp_error( $result ) ? $result : self::saved( $id, $problems );
	}

	/**
	 * Checks a design without saving.
	 *
	 * @param array $input document or id, subject, html.
	 * @return array|WP_Error
	 */
	public static function check_design( $input = array() ) {
		$input   = (array) $input;
		$subject = isset( $input['subject'] ) ? (string) $input['subject'] : '';
		if ( isset( $input['document'] ) ) {
			$checked = Check::clean( $input['document'] );
		} elseif ( ! empty( $input['id'] ) && Repository::find( absint( $input['id'] ) ) ) {
			$checked = array(
				'document' => Repository::document( absint( $input['id'] ) ),
				'problems' => array(),
			);
			$subject = '' !== $subject ? $subject : (string) get_post_meta( absint( $input['id'] ), Post_Type::META_SUBJECT, true );
		} else {
			return new WP_Error( 'smarto_email_nothing', __( 'Send a document or the id of an email.', 'smarto-email' ) );
		}
		return array( 'problems' => self::with_subject( $checked['problems'], $subject ) ) + Check::preview( $checked['document'], $subject, ! empty( $input['html'] ) );
	}

	/**
	 * The templates, without their designs.
	 *
	 * @param array $input category.
	 * @return array
	 */
	public static function list_templates( $input = array() ) {
		$category = isset( $input['category'] ) ? sanitize_text_field( $input['category'] ) : '';
		$items    = array();
		foreach ( array_merge( Own::all(), Templates::all() ) as $template ) {
			if ( '' !== $category && $template['category'] !== $category ) {
				continue;
			}
			$items[] = array(
				'slug'        => $template['slug'],
				'title'       => $template['title'],
				'category'    => $template['category'],
				'description' => $template['description'],
				'own'         => ! empty( $template['own'] ),
			);
		}
		return array( 'items' => $items );
	}

	/**
	 * One template with its design.
	 *
	 * @param array $input slug.
	 * @return array|WP_Error
	 */
	public static function get_template( $input = array() ) {
		$template = Templates::get( isset( $input['slug'] ) ? sanitize_key( $input['slug'] ) : '' );
		if ( ! $template ) {
			return new WP_Error( 'smarto_email_no_template', __( 'That template was not found. Use a slug from list-templates.', 'smarto-email' ) );
		}
		return array_intersect_key( $template, array_flip( array( 'slug', 'title', 'category', 'description', 'subject', 'document' ) ) );
	}

	/**
	 * Keeps an email as a template.
	 *
	 * @param array $input email_id, title, description.
	 * @return array|WP_Error
	 */
	public static function save_as_template( $input = array() ) {
		$input = (array) $input;
		$extra = array_filter( array_intersect_key( $input, array_flip( array( 'title', 'description' ) ) ), 'strlen' );
		$id    = Own::from_email( isset( $input['email_id'] ) ? absint( $input['email_id'] ) : 0, $extra );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$template = Own::get( $id );
		return array(
			'slug'  => $template ? $template['slug'] : Own::PREFIX . $id,
			'title' => $template ? $template['title'] : '',
		);
	}

	/**
	 * Sends a test.
	 *
	 * @param array $input id and to.
	 * @return array|WP_Error
	 */
	public static function send_test( $input = array() ) {
		$input = (array) $input;
		$post  = Repository::find( isset( $input['id'] ) ? absint( $input['id'] ) : 0 );
		if ( ! $post ) {
			return Repository::not_found();
		}
		$to = ! empty( $input['to'] ) ? sanitize_email( (string) $input['to'] ) : wp_get_current_user()->user_email;
		if ( ! is_email( $to ) ) {
			return new WP_Error( 'smarto_email_bad_address', __( 'Enter a valid email address.', 'smarto-email' ) );
		}
		$subject = (string) get_post_meta( $post->ID, Post_Type::META_SUBJECT, true );
		/* translators: %s: subject line of the email. */
		$subject = sprintf( __( '[Test] %s', 'smarto-email' ), '' !== trim( $subject ) ? $subject : $post->post_title );
		$data    = apply_filters( 'smarto_email_preview_data', array( 'user' => wp_get_current_user() ) );
		$result  = Sender::send_document( $to, $subject, Repository::document( $post->ID ), is_array( $data ) ? $data : array(), 'test' );
		return is_wp_error( $result ) ? $result : array(
			'sent' => true,
			'to'   => $to,
		);
	}

	/**
	 * What create and update answer.
	 *
	 * @param int      $id       Email id.
	 * @param string[] $problems Problems of the design.
	 * @return array
	 */
	private static function saved( $id, array $problems ) {
		$post    = Repository::find( $id );
		$subject = (string) get_post_meta( $id, Post_Type::META_SUBJECT, true );
		$preview = Check::preview( Repository::document( $id ), $subject );
		return array(
			'id'           => $id,
			'title'        => $post ? $post->post_title : '',
			'builder_url'  => self::builder_url( $id ),
			'problems'     => self::with_subject( $problems, $subject ),
			'size_kb'      => $preview['size_kb'],
			'too_large'    => $preview['too_large'],
			'unknown_tags' => $preview['unknown_tags'],
		);
	}

	/**
	 * Adds a note when the subject is missing.
	 *
	 * @param string[] $problems Problems.
	 * @param string   $subject  Subject line.
	 * @return string[]
	 */
	private static function with_subject( array $problems, $subject ) {
		if ( '' === trim( (string) $subject ) ) {
			$problems[] = __( 'The email has no subject yet.', 'smarto-email' );
		}
		return $problems;
	}

	/**
	 * Where the email opens in the builder.
	 *
	 * @param int $id Email id.
	 * @return string
	 */
	public static function builder_url( $id ) {
		return add_query_arg(
			array(
				'page'  => Menu::SLUG,
				'email' => (int) $id,
			),
			admin_url( 'admin.php' )
		);
	}
}
