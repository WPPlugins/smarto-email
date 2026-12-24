<?php
/**
 * Reads and writes emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Emails;

use WP_Error;
use WP_Post;
use WP_Query;
use WPSmarto\Email\Document\Sanitizer;
use WPSmarto\Email\Document\Schema;
use WPSmarto\Email\Renderer\Html_Renderer;
use WPSmarto\Email\Tracking\Totals;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only class that touches the stored emails. Everything else asks here.
 */
class Repository {

	const PER_PAGE = 50;

	const VERSION_GAP = 300;

	/**
	 * Finds an email post.
	 *
	 * @param int $id Email id.
	 * @return WP_Post|null
	 */
	public static function find( $id ) {
		$post = get_post( (int) $id );
		return $post instanceof WP_Post && Post_Type::NAME === $post->post_type ? $post : null;
	}

	/**
	 * The stored document of an email.
	 *
	 * @param int $id Email id.
	 * @return array
	 */
	public static function document( $id ) {
		$raw      = get_post_meta( (int) $id, Post_Type::META_DOCUMENT, true );
		$document = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : null;
		return Sanitizer::sanitize( is_array( $document ) ? $document : Schema::blank() );
	}

	/**
	 * A page of emails, newest edit first.
	 *
	 * @param string $search   Search words.
	 * @param int    $page     Page number.
	 * @param int    $per_page Emails per page.
	 * @return array
	 */
	public static function page( $search = '', $page = 1, $per_page = self::PER_PAGE ) {
		$query = new WP_Query(
			array(
				'post_type'      => Post_Type::NAME,
				'post_status'    => 'publish',
				'posts_per_page' => max( 1, (int) $per_page ),
				'paged'          => max( 1, (int) $page ),
				'orderby'        => 'modified',
				'order'          => 'DESC',
				's'              => (string) $search,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- designs of site emails and templates are listed on their own screens.
				'meta_query'     => array(
					array(
						'key'     => Post_Type::META_SITE_KEY,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => Post_Type::META_TEMPLATE,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		$items  = array();
		$totals = Totals::of( wp_list_pluck( $query->posts, 'ID' ) );
		foreach ( $query->posts as $post ) {
			$item           = self::to_array( $post );
			$item['totals'] = isset( $totals[ $post->ID ] ) ? $totals[ $post->ID ] : null;
			$items[]        = $item;
		}
		return array(
			'items' => $items,
			'total' => (int) $query->found_posts,
			'pages' => (int) $query->max_num_pages,
		);
	}

	/**
	 * Creates an email.
	 *
	 * @param string $title    Email name.
	 * @param string $subject  Subject line.
	 * @param array  $document Email document.
	 * @return int|WP_Error
	 */
	public static function create( $title, $subject, $document ) {
		$title = sanitize_text_field( $title );
		$id    = wp_insert_post(
			array(
				'post_type'   => Post_Type::NAME,
				'post_status' => 'publish',
				'post_title'  => '' !== $title ? $title : __( 'Untitled email', 'smarto-email' ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		self::store( $id, $subject, $document );
		return $id;
	}

	/**
	 * Saves changes to an email. Only the given fields change.
	 *
	 * A version is kept for the history, at most one every few minutes unless the save asks for one.
	 *
	 * @param int   $id         Email id.
	 * @param array $fields     title, subject and document, each optional.
	 * @param bool  $checkpoint Optional. Keep a version of this save for sure.
	 * @return true|WP_Error
	 */
	public static function update( $id, array $fields, $checkpoint = false ) {
		$post = self::find( $id );
		if ( ! $post ) {
			return self::not_found();
		}

		// Meta first, so the revision made by the post update below holds the new design.
		if ( array_key_exists( 'document', $fields ) || array_key_exists( 'subject', $fields ) ) {
			self::store(
				$post->ID,
				array_key_exists( 'subject', $fields ) ? $fields['subject'] : get_post_meta( $post->ID, Post_Type::META_SUBJECT, true ),
				array_key_exists( 'document', $fields ) ? $fields['document'] : self::document( $post->ID )
			);
		}

		$skip = ! $checkpoint && self::has_fresh_version( $post->ID );
		if ( $skip ) {
			remove_action( 'post_updated', 'wp_save_post_revision', 10 );
		}
		$title  = array_key_exists( 'title', $fields ) ? sanitize_text_field( $fields['title'] ) : $post->post_title;
		$result = wp_update_post(
			array(
				'ID'         => $post->ID,
				'post_title' => '' !== $title ? $title : __( 'Untitled email', 'smarto-email' ),
			),
			true
		);
		if ( $skip ) {
			add_action( 'post_updated', 'wp_save_post_revision', 10, 1 );
		}
		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Whether the newest kept version of an email is only a few minutes old.
	 *
	 * @param int $id Email id.
	 * @return bool
	 */
	private static function has_fresh_version( $id ) {
		$newest = wp_get_post_revisions( $id, array( 'posts_per_page' => 1 ) );
		$newest = $newest ? reset( $newest ) : null;
		return $newest && time() - (int) strtotime( $newest->post_modified_gmt . ' UTC' ) < self::VERSION_GAP;
	}

	/**
	 * The kept versions of an email, newest first.
	 *
	 * @param int $id Email id.
	 * @return array Each: id, date, author.
	 */
	public static function versions( $id ) {
		$items = array();
		foreach ( wp_get_post_revisions( (int) $id, array( 'posts_per_page' => Post_Type::REVISIONS ) ) as $revision ) {
			if ( wp_is_post_autosave( $revision ) ) {
				continue;
			}
			$author  = get_userdata( (int) $revision->post_author );
			$items[] = array(
				'id'     => (int) $revision->ID,
				'date'   => mysql2date( 'Y-m-d\TH:i:s', $revision->post_modified_gmt, false ) . 'Z',
				'author' => $author ? $author->display_name : '',
				'title'  => $revision->post_title,
			);
		}
		return $items;
	}

	/**
	 * One kept version of an email with its design.
	 *
	 * @param int $id         Email id.
	 * @param int $version_id Version id.
	 * @return array|WP_Error title, subject, document.
	 */
	public static function version( $id, $version_id ) {
		$version_id = (int) $version_id;
		$revision   = wp_get_post_revision( $version_id );
		if ( ! $revision || (int) $revision->post_parent !== (int) $id || ! self::find( $id ) ) {
			return self::not_found();
		}
		$raw      = get_post_meta( $revision->ID, Post_Type::META_DOCUMENT, true );
		$document = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : null;
		return array(
			'id'       => (int) $revision->ID,
			'title'    => $revision->post_title,
			'subject'  => (string) get_post_meta( $revision->ID, Post_Type::META_SUBJECT, true ),
			'document' => Sanitizer::sanitize( is_array( $document ) ? $document : Schema::blank() ),
		);
	}

	/**
	 * Copies an email.
	 *
	 * @param int $id Email id.
	 * @return int|WP_Error
	 */
	public static function duplicate( $id ) {
		$post = self::find( $id );
		if ( ! $post ) {
			return self::not_found();
		}
		/* translators: %s: name of the email that was copied. */
		$title = sprintf( __( '%s (copy)', 'smarto-email' ), $post->post_title );
		return self::create( $title, get_post_meta( $post->ID, Post_Type::META_SUBJECT, true ), self::document( $post->ID ) );
	}

	/**
	 * Deletes an email for good.
	 *
	 * @param int $id Email id.
	 * @return true|WP_Error
	 */
	public static function delete( $id ) {
		$post = self::find( $id );
		if ( ! $post ) {
			return self::not_found();
		}
		if ( ! wp_delete_post( $post->ID, true ) ) {
			return new WP_Error( 'smarto_email_delete_failed', __( 'The email could not be deleted.', 'smarto-email' ), array( 'status' => 500 ) );
		}
		Totals::delete( $post->ID );
		return true;
	}

	/**
	 * An email as plain data for the app.
	 *
	 * @param WP_Post $post          Email post.
	 * @param bool    $with_document Include the document.
	 * @return array
	 */
	public static function to_array( WP_Post $post, $with_document = false ) {
		$data = array(
			'id'       => $post->ID,
			'title'    => $post->post_title,
			'subject'  => (string) get_post_meta( $post->ID, Post_Type::META_SUBJECT, true ),
			'size'     => (int) get_post_meta( $post->ID, Post_Type::META_SIZE, true ),
			'modified' => mysql2date( 'Y-m-d\TH:i:s', $post->post_modified_gmt, false ) . 'Z',
		);
		if ( $with_document ) {
			$data['document'] = self::document( $post->ID );
		}
		return $data;
	}

	/**
	 * Writes subject, document and size.
	 *
	 * @param int    $id       Email id.
	 * @param string $subject  Subject line.
	 * @param mixed  $document Email document.
	 */
	private static function store( $id, $subject, $document ) {
		$document = Sanitizer::sanitize( $document );
		$subject  = sanitize_text_field( (string) $subject );

		update_post_meta( $id, Post_Type::META_DOCUMENT, wp_slash( wp_json_encode( $document ) ) );
		update_post_meta( $id, Post_Type::META_SUBJECT, wp_slash( $subject ) );
		update_post_meta( $id, Post_Type::META_SIZE, strlen( Html_Renderer::render( $document, array( 'subject' => $subject ) ) ) );
	}

	/**
	 * The "no such email" error.
	 *
	 * @return WP_Error
	 */
	public static function not_found() {
		return new WP_Error( 'smarto_email_not_found', __( 'That email no longer exists.', 'smarto-email' ), array( 'status' => 404 ) );
	}
}
