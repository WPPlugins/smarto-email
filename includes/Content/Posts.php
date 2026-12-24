<?php
/**
 * Posts of the site, as cards for the posts block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds published posts and turns them into what an email shows of a post.
 */
class Posts {

	const MAX   = 12;
	const WORDS = 60;

	/**
	 * Cards of the posts a block shows.
	 *
	 * @param array $attrs source (latest, category, picked), ids, category, count.
	 * @return array
	 */
	public static function cards( array $attrs ) {
		$source = isset( $attrs['source'] ) ? (string) $attrs['source'] : 'latest';
		$count  = max( 1, min( self::MAX, isset( $attrs['count'] ) ? (int) $attrs['count'] : 3 ) );
		$args   = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $count,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'has_password'        => false,
		);

		if ( 'picked' === $source ) {
			$ids = array_slice( array_filter( array_map( 'absint', isset( $attrs['ids'] ) ? (array) $attrs['ids'] : array() ) ), 0, self::MAX );
			if ( ! $ids ) {
				return array();
			}
			$args['post__in']       = $ids;
			$args['orderby']        = 'post__in';
			$args['posts_per_page'] = count( $ids );
		} elseif ( 'category' === $source && ! empty( $attrs['category'] ) ) {
			$args['cat'] = absint( $attrs['category'] );
		}

		/**
		 * Filters the query of the posts block.
		 *
		 * @param array $args  Arguments for get_posts().
		 * @param array $attrs Attributes of the block.
		 */
		$args = apply_filters( 'smarto_email_posts_query', $args, $attrs );

		return array_map( array( __CLASS__, 'card' ), get_posts( $args ) );
	}

	/**
	 * Published posts by a word of their title.
	 *
	 * @param string $search Search term.
	 * @param int    $limit  How many.
	 * @return array
	 */
	public static function search( $search, $limit ) {
		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				's'              => (string) $search,
				'posts_per_page' => max( 1, (int) $limit ),
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
				'has_password'   => false,
			)
		);
		return array_map( array( __CLASS__, 'card' ), $posts );
	}

	/**
	 * Categories that have posts.
	 *
	 * @return array Each: value, label.
	 */
	public static function categories() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => true,
				'number'     => 200,
			)
		);
		$items = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$items[] = array(
				'value' => (int) $term->term_id,
				'label' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
			);
		}
		return $items;
	}

	/**
	 * What an email shows of a post.
	 *
	 * @param \WP_Post $post Post.
	 * @return array
	 */
	public static function card( $post ) {
		$image   = get_the_post_thumbnail_url( $post, 'large' );
		$excerpt = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : strip_shortcodes( $post->post_content );
		$excerpt = wp_trim_words( wp_strip_all_tags( excerpt_remove_blocks( $excerpt ) ), self::WORDS, '' );
		$title   = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );

		return array(
			'id'      => (int) $post->ID,
			'name'    => '' !== $title ? $title : '#' . $post->ID,
			'url'     => (string) get_permalink( $post ),
			'image'   => $image ? (string) $image : '',
			'excerpt' => html_entity_decode( $excerpt, ENT_QUOTES, 'UTF-8' ),
			'date'    => (string) get_the_date( '', $post ),
			'note'    => (string) get_the_date( '', $post ),
		);
	}
}
