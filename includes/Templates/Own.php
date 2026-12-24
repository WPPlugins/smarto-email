<?php
/**
 * Templates made on this site.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Templates;

use WP_Error;
use WP_Post;
use WPSmarto\Email\Document\Sanitizer;
use WPSmarto\Email\Emails\Post_Type;
use WPSmarto\Email\Emails\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A template of your own is a copy of an email, kept as a post of the email type
 * with a mark, so it stays out of the Emails screen. It can be saved as a file and
 * read back on another site.
 */
class Own {

	const PREFIX  = 'own-';
	const FORMAT  = 'smarto-email-template';
	const VERSION = 1;
	const MAX     = 200;

	/**
	 * All templates of this site, newest first.
	 *
	 * @return array Each like a starter template, with id and own.
	 */
	public static function all() {
		$posts = get_posts(
			array(
				'post_type'      => Post_Type::NAME,
				'post_status'    => 'publish',
				'posts_per_page' => self::MAX,
				'orderby'        => 'date',
				'order'          => 'DESC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only the marked posts are templates.
				'meta_key'       => Post_Type::META_TEMPLATE,
			)
		);
		return array_map( array( __CLASS__, 'to_array' ), $posts );
	}

	/**
	 * One template by its id or its slug.
	 *
	 * @param int|string $id Template id, or "own-<id>".
	 * @return array|null
	 */
	public static function get( $id ) {
		$post = self::find( $id );
		return $post ? self::to_array( $post ) : null;
	}

	/**
	 * Whether a slug names a template of this site.
	 *
	 * @param string $slug Template slug.
	 * @return bool
	 */
	public static function is_slug( $slug ) {
		return 0 === strpos( (string) $slug, self::PREFIX );
	}

	/**
	 * Keeps a design as a template.
	 *
	 * @param array $input title, description, subject and document.
	 * @return int|WP_Error Template id.
	 */
	public static function create( array $input ) {
		$title = isset( $input['title'] ) ? sanitize_text_field( (string) $input['title'] ) : '';
		$id    = Repository::create(
			'' !== $title ? $title : __( 'Untitled template', 'smarto-email' ),
			isset( $input['subject'] ) ? (string) $input['subject'] : '',
			isset( $input['document'] ) ? $input['document'] : array()
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, Post_Type::META_TEMPLATE, '1' );
		self::describe( $id, isset( $input['description'] ) ? $input['description'] : '' );
		return $id;
	}

	/**
	 * Keeps a copy of an email as a template.
	 *
	 * @param int   $email_id Email id.
	 * @param array $input    Optional title, description, subject and document. What is missing comes from the email.
	 * @return int|WP_Error Template id.
	 */
	public static function from_email( $email_id, array $input = array() ) {
		$post = Repository::find( $email_id );
		if ( ! $post ) {
			return Repository::not_found();
		}
		return self::create(
			array_merge(
				array(
					'title'    => $post->post_title,
					'subject'  => get_post_meta( $post->ID, Post_Type::META_SUBJECT, true ),
					'document' => Repository::document( $post->ID ),
				),
				$input
			)
		);
	}

	/**
	 * Changes the name and the description.
	 *
	 * @param int   $id    Template id.
	 * @param array $input title and description, each optional.
	 * @return true|WP_Error
	 */
	public static function update( $id, array $input ) {
		$post = self::find( $id );
		if ( ! $post ) {
			return self::not_found();
		}
		if ( isset( $input['description'] ) ) {
			self::describe( $post->ID, $input['description'] );
		}
		if ( isset( $input['title'] ) && '' !== trim( (string) $input['title'] ) ) {
			$result = wp_update_post(
				array(
					'ID'         => $post->ID,
					'post_title' => sanitize_text_field( (string) $input['title'] ),
				),
				true
			);
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		return true;
	}

	/**
	 * Deletes a template. Emails made from it stay.
	 *
	 * @param int $id Template id.
	 * @return true|WP_Error
	 */
	public static function delete( $id ) {
		$post = self::find( $id );
		return $post ? Repository::delete( $post->ID ) : self::not_found();
	}

	/**
	 * The content of a template file for an email or a template.
	 *
	 * @param int $id Email or template id.
	 * @return array|WP_Error
	 */
	public static function file( $id ) {
		$post = Repository::find( $id );
		if ( ! $post ) {
			return Repository::not_found();
		}
		// The sender belongs to this site, so it stays out of the file.
		$document = Repository::document( $post->ID );
		unset( $document['settings']['sender'] );
		return array(
			'format'      => self::FORMAT,
			'version'     => self::VERSION,
			'title'       => $post->post_title,
			'description' => $post->post_excerpt,
			'subject'     => (string) get_post_meta( $post->ID, Post_Type::META_SUBJECT, true ),
			'document'    => $document,
		);
	}

	/**
	 * Makes a template from the content of a template file.
	 *
	 * @param mixed $data Decoded file.
	 * @return int|WP_Error Template id.
	 */
	public static function import( $data ) {
		$valid = is_array( $data )
			&& isset( $data['format'], $data['document'] )
			&& self::FORMAT === $data['format']
			&& is_array( $data['document'] )
			&& isset( $data['document']['rows'] )
			&& is_array( $data['document']['rows'] );
		if ( ! $valid ) {
			return new WP_Error( 'smarto_email_bad_template_file', __( 'That file is not a Smarto Email template.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		return self::create( $data );
	}

	/**
	 * The "no such template" error.
	 *
	 * @return WP_Error
	 */
	public static function not_found() {
		return new WP_Error( 'smarto_email_no_template', __( 'That template was not found.', 'smarto-email' ), array( 'status' => 404 ) );
	}

	/**
	 * Finds the post of a template.
	 *
	 * @param int|string $id Template id, or "own-<id>".
	 * @return WP_Post|null
	 */
	private static function find( $id ) {
		$id   = self::is_slug( $id ) ? substr( (string) $id, strlen( self::PREFIX ) ) : $id;
		$post = Repository::find( (int) $id );
		return $post && get_post_meta( $post->ID, Post_Type::META_TEMPLATE, true ) ? $post : null;
	}

	/**
	 * Saves the description of a template.
	 *
	 * @param int    $id          Template id.
	 * @param string $description Description.
	 */
	private static function describe( $id, $description ) {
		global $wpdb;
		$description = mb_substr( sanitize_text_field( (string) $description ), 0, 200 );
		// Written directly so a new description does not count as a new version of the design.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update( $wpdb->posts, array( 'post_excerpt' => $description ), array( 'ID' => (int) $id ) );
		clean_post_cache( (int) $id );
	}

	/**
	 * A template as plain data.
	 *
	 * @param WP_Post $post Template post.
	 * @return array
	 */
	private static function to_array( WP_Post $post ) {
		return array(
			'slug'        => self::PREFIX . $post->ID,
			'id'          => $post->ID,
			'own'         => true,
			'title'       => $post->post_title,
			'category'    => __( 'My templates', 'smarto-email' ),
			'description' => $post->post_excerpt,
			'subject'     => (string) get_post_meta( $post->ID, Post_Type::META_SUBJECT, true ),
			'order'       => 0,
			'document'    => Sanitizer::sanitize( Repository::document( $post->ID ) ),
		);
	}
}
