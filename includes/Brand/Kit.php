<?php
/**
 * The brand kit.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Brand;

use WPSmarto\Email\Blocks\Social\Block as Social_Block;
use WPSmarto\Email\Document\Sanitizer;
use WPSmarto\Email\Document\Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logo, colors, font and company details kept in one place. New emails and the
 * WordPress emails start from it, and it shows in the builder as the "Your brand" look.
 */
class Kit {

	const OPTION = 'smarto_email_brand';
	const LOOK   = 'brand';

	const MAX_SOCIAL    = 12;
	const MAX_OLD_LOGOS = 5;

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_filter( 'smarto_email_looks', array( __CLASS__, 'add_look' ), 5 );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'company_name' => '',
			'address'      => '',
			'logo_url'     => '',
			'logo_alt'     => '',
			'logo_width'   => 30,
			'font'         => 'sans',
			'colors'       => Schema::colors(),
			'social'       => array(),
			'old_logos'    => array(),
		);
	}

	/**
	 * Whether a brand kit was ever saved.
	 *
	 * @return bool
	 */
	public static function is_saved() {
		return is_array( get_option( self::OPTION ) );
	}

	/**
	 * The brand kit, with defaults filled in.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		$kit   = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );

		$kit['colors']    = array_merge( Schema::colors(), is_array( $kit['colors'] ) ? $kit['colors'] : array() );
		$kit['social']    = is_array( $kit['social'] ) ? array_values( $kit['social'] ) : array();
		$kit['old_logos'] = is_array( $kit['old_logos'] ) ? array_values( $kit['old_logos'] ) : array();
		return $kit;
	}

	/**
	 * Saves the given keys and leaves the others as they are.
	 *
	 * @param array $input Raw input.
	 * @return array The saved brand kit.
	 */
	public static function update( array $input ) {
		$kit = self::all();

		if ( isset( $input['company_name'] ) ) {
			$kit['company_name'] = sanitize_text_field( (string) $input['company_name'] );
		}
		if ( isset( $input['address'] ) ) {
			$kit['address'] = sanitize_textarea_field( (string) $input['address'] );
		}
		if ( isset( $input['logo_url'] ) ) {
			$logo = esc_url_raw( (string) $input['logo_url'] );
			if ( '' !== $kit['logo_url'] && $logo !== $kit['logo_url'] ) {
				// Remembered so emails that show the earlier logo can get the new one.
				$kit['old_logos'] = array_slice( array_values( array_unique( array_merge( array( $kit['logo_url'] ), $kit['old_logos'] ) ) ), 0, self::MAX_OLD_LOGOS );
			}
			$kit['logo_url'] = $logo;
		}
		if ( isset( $input['logo_alt'] ) ) {
			$kit['logo_alt'] = sanitize_text_field( (string) $input['logo_alt'] );
		}
		if ( isset( $input['logo_width'] ) ) {
			$kit['logo_width'] = Sanitizer::int( $input['logo_width'], 10, 100 );
		}
		if ( isset( $input['font'] ) && in_array( $input['font'], Schema::FONTS, true ) ) {
			$kit['font'] = $input['font'];
		}
		if ( isset( $input['colors'] ) && is_array( $input['colors'] ) ) {
			foreach ( array_keys( Schema::colors() ) as $key ) {
				$color = isset( $input['colors'][ $key ] ) ? Sanitizer::color( $input['colors'][ $key ] ) : '';
				if ( '' !== $color ) {
					$kit['colors'][ $key ] = $color;
				}
			}
		}

		if ( isset( $input['social'] ) && is_array( $input['social'] ) ) {
			$kit['social'] = self::social( $input['social'] );
		}

		update_option( self::OPTION, $kit, false );
		return $kit;
	}

	/**
	 * Cleans a list of social links.
	 *
	 * @param array $items Raw items.
	 * @return array Each with network and url.
	 */
	private static function social( array $items ) {
		$networks = Social_Block::names();
		$links    = array();
		foreach ( $items as $item ) {
			$network = is_array( $item ) && isset( $item['network'] ) ? sanitize_key( $item['network'] ) : '';
			$url     = is_array( $item ) && isset( $item['url'] ) ? Social_Block::sanitize_url( trim( (string) $item['url'] ) ) : '';
			if ( '' === $url || ! isset( $networks[ $network ] ) ) {
				continue;
			}
			$links[] = array(
				'network' => $network,
				'url'     => $url,
			);
		}
		return array_slice( $links, 0, self::MAX_SOCIAL );
	}

	/**
	 * Email settings that carry the brand.
	 *
	 * @return array
	 */
	public static function document_settings() {
		$kit      = self::all();
		$settings = Schema::settings();

		$settings['font']   = $kit['font'];
		$settings['colors'] = $kit['colors'];
		$settings['look']   = self::is_saved() ? self::LOOK : $settings['look'];
		return $settings;
	}

	/**
	 * Puts the brand in front of the bundled looks once it is saved.
	 *
	 * @param array $looks Looks.
	 * @return array
	 */
	public static function add_look( $looks ) {
		if ( ! self::is_saved() ) {
			return $looks;
		}
		$kit = self::all();
		array_unshift(
			$looks,
			array(
				'slug'   => self::LOOK,
				'title'  => __( 'Your brand', 'smarto-email' ),
				'order'  => 0,
				'colors' => $kit['colors'],
			)
		);
		return $looks;
	}
}
