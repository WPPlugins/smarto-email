<?php
/**
 * How an email design is written, for AI apps.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Abilities;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Blocks\Registry;
use WPSmarto\Email\Brand\Kit;
use WPSmarto\Email\Document\Condition;
use WPSmarto\Email\Document\Schema;
use WPSmarto\Email\Looks\Library as Looks;
use WPSmarto\Email\MergeTags\Registry as Tags;
use WPSmarto\Email\Renderer\Size_Check;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Built from the same definitions the builder and the sanitizer use, so it is always right for this site:
 * blocks of plugins that are off are left out, and the brand kit and looks are the ones saved here.
 */
class Guide {

	/**
	 * Everything an AI app needs to write a design.
	 *
	 * @return array
	 */
	public static function get() {
		$blocks = array();
		foreach ( Registry::instance()->all() as $block ) {
			$blocks[ $block->name() ] = array(
				'title'      => $block->title(),
				'attributes' => $block->attributes(),
			);
		}

		$looks = array();
		foreach ( Looks::all() as $look ) {
			$looks[] = array(
				'slug'   => $look['slug'],
				'title'  => isset( $look['title'] ) ? $look['title'] : $look['slug'],
				'colors' => isset( $look['colors'] ) ? $look['colors'] : array(),
			);
		}

		return array(
			'format'      => array(
				'document' => '{ "settings": {...}, "rows": [ row, ... ] }. A row holds 1 to ' . Schema::MAX_COLUMNS . ' columns, a column holds blocks. Ids are optional and made when missing.',
				'settings' => array(
					'width'     => Schema::MIN_WIDTH . ' to ' . Schema::MAX_WIDTH . ' pixels, default 600',
					'font'      => Schema::FONTS,
					'look'      => 'slug of a look below; set colors too, the look name alone does not recolor',
					'preheader' => 'short text shown after the subject in the inbox',
					'colors'    => 'page, surface, tint, text, accent, on_accent, line as #hex',
					'dark'      => '{ "on": true, "colors": {same keys} } for readers with dark mode',
					'tracking'  => 'on or off',
				),
				'row'      => array(
					'tone'           => Schema::TONES,
					'bg'             => '#hex, used with tone custom',
					'color'          => '#hex text color, used with tone custom',
					'padding_y'      => '0 to 96',
					'padding_x'      => '0 to 96',
					'stack'          => 'true stacks the columns on phones',
					'hide'           => Schema::HIDE,
					'mobile_padding' => '-1 (same as desktop) or 0 to 96',
					'condition'      => 'see conditions',
					'columns'        => '[ { "width": percent, all widths add up to 100, "blocks": [ block, ... ] } ]',
				),
				'block'    => array(
					'type'        => 'a key of blocks below',
					'attrs'       => 'values for the attributes of that block; missing ones take the default',
					'hide'        => Schema::HIDE,
					'mobile_size' => '0 (same as desktop) or 10 to 40, text size on phones',
					'condition'   => 'see conditions',
				),
			),
			'types'       => array(
				'html'   => 'text with these tags only: ' . implode( ', ', array_keys( Base_Block::allowed_html() ) ) . ' (a with href)',
				'string' => 'plain text',
				'text'   => 'plain text with line breaks',
				'url'    => 'https address or a merge tag such as {{site_url}}',
				'int'    => 'whole number within min and max',
				'color'  => '#hex, or empty for the color of the email',
				'enum'   => 'one of options',
				'bool'   => 'true or false',
				'date'   => 'YYYY-MM-DDTHH:MM in the time of the site',
				'ids'    => 'list of post or product ids',
				'items'  => 'list of objects with the given fields',
			),
			'conditions'  => array(
				'shape' => '{ "tag": "first_name", "op": one of ops, "value": "text for is, is_not, contains" }. The row or block is sent only when it passes. Leave it out to always send.',
				'ops'   => Condition::OPS,
			),
			'blocks'      => $blocks,
			'looks'       => $looks,
			'brand'       => self::brand(),
			'merge_tags'  => Tags::instance()->for_editor(),
			'limits'      => array(
				'size' => 'Keep the rendered email under ' . (int) floor( Size_Check::LIMIT / 1024 ) . ' KB, some inboxes cut longer emails off.',
			),
			'tips'        => array(
				'Merge tags are written {{tag}} or {{tag|fallback}} and work in text, subjects and links.',
				'Images need a full https address. Upload pictures to the media library first and use their address.',
				'Start from get-template when a starter is close to what is wanted, then change it.',
				'Use the colors of the brand when the site has them, unless asked otherwise.',
				'Run check-design before saving to see problems and the size.',
			),
		);
	}

	/**
	 * The parts of the brand kit a design uses.
	 *
	 * @return array
	 */
	private static function brand() {
		$kit = Kit::all();
		return array(
			'saved'        => Kit::is_saved(),
			'company_name' => isset( $kit['company_name'] ) ? $kit['company_name'] : '',
			'logo'         => isset( $kit['logo_url'] ) ? $kit['logo_url'] : '',
			'colors'       => isset( $kit['colors'] ) ? $kit['colors'] : array(),
			'font'         => isset( $kit['font'] ) ? $kit['font'] : '',
			'social'       => isset( $kit['social'] ) ? $kit['social'] : array(),
			'settings'     => Kit::is_saved() ? Kit::document_settings() : null,
		);
	}
}
