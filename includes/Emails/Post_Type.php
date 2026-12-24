<?php
/**
 * Where emails are stored.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Emails;

use WPSmarto\Email\Core\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each email is one post of a private post type. The design is JSON in post meta and is kept in revisions.
 */
class Post_Type {

	const NAME          = 'smarto_email';
	const META_DOCUMENT = '_smarto_email_document';
	const META_SUBJECT  = '_smarto_email_subject';
	const META_SIZE     = '_smarto_email_size';
	const META_SITE_KEY = '_smarto_email_site_key';
	const META_TEMPLATE = '_smarto_email_template';
	const REVISIONS     = 40;

	/**
	 * Registers the post type and its meta.
	 */
	public static function register() {
		$cap = Capabilities::MANAGE;

		register_post_type(
			self::NAME,
			array(
				'labels'              => array(
					'name'          => __( 'Emails', 'smarto-email' ),
					'singular_name' => __( 'Email', 'smarto-email' ),
				),
				'public'              => false,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => true,
				'supports'            => array( 'title', 'revisions' ),
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_private_posts'   => $cap,
					'delete_published_posts' => $cap,
					'delete_others_posts'    => $cap,
					'edit_private_posts'     => $cap,
					'edit_published_posts'   => $cap,
					'create_posts'           => $cap,
				),
			)
		);

		add_filter( 'wp_' . self::NAME . '_revisions_to_keep', array( __CLASS__, 'revisions_to_keep' ) );

		$meta = array(
			'type'          => 'string',
			'single'        => true,
			'show_in_rest'  => false,
			'auth_callback' => array( Capabilities::class, 'can' ),
		);
		register_post_meta( self::NAME, self::META_DOCUMENT, array_merge( $meta, array( 'revisions_enabled' => true ) ) );
		register_post_meta( self::NAME, self::META_SUBJECT, array_merge( $meta, array( 'revisions_enabled' => true ) ) );
		register_post_meta( self::NAME, self::META_SIZE, array_merge( $meta, array( 'type' => 'integer' ) ) );
		register_post_meta( self::NAME, self::META_SITE_KEY, $meta );
		register_post_meta( self::NAME, self::META_TEMPLATE, $meta );
	}

	/**
	 * How many earlier versions of an email are kept, whatever the site keeps for posts.
	 *
	 * @return int
	 */
	public static function revisions_to_keep() {
		return self::REVISIONS;
	}
}
