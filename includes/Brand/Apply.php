<?php
/**
 * Brings the brand kit to emails that exist already.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Brand;

use WPSmarto\Email\Emails\Post_Type;
use WPSmarto\Email\Emails\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sets the colors and the font of the brand on saved emails, swaps an earlier logo
 * for the new one and, when asked, the links of the Social links blocks. Each changed
 * email keeps a version from before, so the change can be taken back per email.
 */
class Apply {

	const SCOPE_BRAND = 'brand';
	const SCOPE_ALL   = 'all';
	const MAX         = 500;

	/**
	 * How many emails each choice would reach.
	 *
	 * @return array brand and all.
	 */
	public static function counts() {
		$counts = array(
			self::SCOPE_BRAND => 0,
			self::SCOPE_ALL   => 0,
		);
		foreach ( self::ids() as $id ) {
			++$counts[ self::SCOPE_ALL ];
			if ( self::uses_brand( Repository::document( $id ) ) ) {
				++$counts[ self::SCOPE_BRAND ];
			}
		}
		return $counts;
	}

	/**
	 * Applies the brand.
	 *
	 * @param string $scope  "brand" for emails with the look "Your brand", "all" for every email.
	 * @param bool   $social Whether the Social links blocks get the links of the brand.
	 * @return int Number of emails changed.
	 */
	public static function run( $scope, $social = false ) {
		$kit     = Kit::all();
		$changed = 0;

		foreach ( self::ids() as $id ) {
			$document = Repository::document( $id );
			if ( self::SCOPE_ALL !== $scope && ! self::uses_brand( $document ) ) {
				continue;
			}
			$next = self::apply_to( $document, $kit, $social );
			if ( $next === $document ) {
				continue;
			}
			// A version from before first, then the change.
			Repository::update( $id, array(), true );
			if ( true === Repository::update( $id, array( 'document' => $next ), true ) ) {
				++$changed;
			}
		}
		return $changed;
	}

	/**
	 * A document with the brand in it.
	 *
	 * @param array $document Email document.
	 * @param array $kit      Brand kit.
	 * @param bool  $social   Whether Social links blocks get the links of the brand.
	 * @return array
	 */
	public static function apply_to( array $document, array $kit, $social = false ) {
		if ( ! isset( $document['settings'] ) || ! is_array( $document['settings'] ) ) {
			return $document;
		}
		$document['settings']['colors'] = $kit['colors'];
		$document['settings']['font']   = $kit['font'];
		$document['settings']['look']   = Kit::LOOK;

		$old_logos = '' !== $kit['logo_url'] ? array_diff( $kit['old_logos'], array( $kit['logo_url'] ) ) : array();
		$links     = $social ? $kit['social'] : array();
		if ( ( ! $old_logos && ! $links ) || empty( $document['rows'] ) || ! is_array( $document['rows'] ) ) {
			return $document;
		}

		foreach ( $document['rows'] as $r => $row ) {
			$columns = isset( $row['columns'] ) && is_array( $row['columns'] ) ? $row['columns'] : array();
			foreach ( $columns as $c => $column ) {
				$blocks = isset( $column['blocks'] ) && is_array( $column['blocks'] ) ? $column['blocks'] : array();
				foreach ( $blocks as $b => $block ) {
					$document['rows'][ $r ]['columns'][ $c ]['blocks'][ $b ] = self::block( $block, $kit, $old_logos, $links );
				}
			}
		}
		return $document;
	}

	/**
	 * One block with the logo and the links of the brand.
	 *
	 * @param array $block     Block.
	 * @param array $kit       Brand kit.
	 * @param array $old_logos Earlier logo addresses.
	 * @param array $links     Social links, empty to leave them.
	 * @return array
	 */
	private static function block( $block, array $kit, array $old_logos, array $links ) {
		if ( ! is_array( $block ) || ! isset( $block['type'], $block['attrs'] ) || ! is_array( $block['attrs'] ) ) {
			return $block;
		}
		$logo_key = array(
			'image' => 'url',
			'media' => 'image',
		);
		if ( isset( $logo_key[ $block['type'] ] ) ) {
			$key = $logo_key[ $block['type'] ];
			if ( isset( $block['attrs'][ $key ] ) && in_array( $block['attrs'][ $key ], $old_logos, true ) ) {
				$block['attrs'][ $key ] = $kit['logo_url'];
				if ( '' !== $kit['logo_alt'] ) {
					$block['attrs']['alt'] = $kit['logo_alt'];
				}
			}
		}
		if ( 'social' === $block['type'] && $links ) {
			$block['attrs']['items'] = $links;
		}
		return $block;
	}

	/**
	 * Whether an email has the look "Your brand".
	 *
	 * @param array $document Email document.
	 * @return bool
	 */
	private static function uses_brand( $document ) {
		return isset( $document['settings']['look'] ) && Kit::LOOK === $document['settings']['look'];
	}

	/**
	 * Ids of the emails and of the designs of site emails. Templates are left alone.
	 *
	 * @return int[]
	 */
	private static function ids() {
		return get_posts(
			array(
				'post_type'      => Post_Type::NAME,
				'post_status'    => 'publish',
				'posts_per_page' => self::MAX,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'DESC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- run once, on request.
				'meta_query'     => array(
					array(
						'key'     => Post_Type::META_TEMPLATE,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
	}
}
