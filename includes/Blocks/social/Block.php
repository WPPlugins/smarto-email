<?php
/**
 * Social links block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Social;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A line of icons that link to social profiles. The icons are pictures that ship with the plugin.
 */
class Block extends Base_Block {

	/**
	 * Names of the networks.
	 *
	 * @return array
	 */
	public static function names() {
		return array(
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'x'         => 'X',
			'linkedin'  => 'LinkedIn',
			'youtube'   => 'YouTube',
			'tiktok'    => 'TikTok',
			'pinterest' => 'Pinterest',
			'whatsapp'  => 'WhatsApp',
			'telegram'  => 'Telegram',
			'threads'   => 'Threads',
			'github'    => 'GitHub',
			'discord'   => 'Discord',
			'reddit'    => 'Reddit',
			'snapchat'  => 'Snapchat',
			'vimeo'     => 'Vimeo',
			'spotify'   => 'Spotify',
			'medium'    => 'Medium',
			'mastodon'  => 'Mastodon',
			'rss'       => 'RSS',
			'website'   => __( 'Website', 'smarto-email' ),
			'email'     => __( 'Email', 'smarto-email' ),
		);
	}

	/**
	 * The links that have an address.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return array Each: network, name, url.
	 */
	private function links_of( array $attrs, $ctx ) {
		$names = self::names();
		$links = array();
		foreach ( $attrs['items'] as $item ) {
			$url = trim( (string) $item['url'] );
			if ( '' === $url || ! isset( $names[ $item['network'] ] ) ) {
				continue;
			}
			$links[] = array(
				'network' => $item['network'],
				'name'    => $names[ $item['network'] ],
				'url'     => $ctx ? $ctx->url( $url ) : $url,
			);
		}
		return $links;
	}

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		$links = $this->links_of( $attrs, $ctx );
		if ( ! $links ) {
			return '';
		}
		$size  = (int) $attrs['size'];
		$gap   = (int) $attrs['gap'];
		$solid = 'solid' === $attrs['style'];
		$bg    = $attrs['bg'] ? $attrs['bg'] : $ctx->button_bg();
		$set   = self::is_light( $solid ? $bg : $ctx->text_color() ) === $solid ? 'dark' : 'light';
		$glyph = $solid ? (int) round( $size * 0.5 ) : $size;
		$pad   = (int) floor( ( $size - $glyph ) / 2 );
		$round = 'circle' === $attrs['shape'] ? $size : ( 'rounded' === $attrs['shape'] ? (int) round( $size * 0.25 ) : 0 );
		$base  = SMARTO_EMAIL_URL . 'assets/social/' . $set . '/';

		$inner = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="' . esc_attr( $attrs['align'] ) . '" style="border-collapse:separate;' . ( 'center' === $attrs['align'] ? 'margin:0 auto;' : '' ) . '"><tr>';
		foreach ( $links as $index => $link ) {
			if ( $index ) {
				$inner .= '<td width="' . $gap . '" style="width:' . $gap . 'px;font-size:0;line-height:0;">&nbsp;</td>';
			}
			$image  = '<img src="' . esc_url( $base . $link['network'] . '.png' ) . '" alt="' . esc_attr( $link['name'] ) . '" width="' . $glyph . '" height="' . $glyph . '" style="display:block;border:0;width:' . $glyph . 'px;height:' . $glyph . 'px;">';
			$cell   = $solid
				? ' bgcolor="' . esc_attr( $bg ) . '" style="width:' . $size . 'px;height:' . $size . 'px;background-color:' . esc_attr( $bg ) . ';border-radius:' . $round . 'px;"'
				: ' style="width:' . $size . 'px;height:' . $size . 'px;"';
			$inner .= '<td width="' . $size . '" height="' . $size . '" align="center" valign="middle"' . $cell . '>';
			$inner .= '<a href="' . $link['url'] . '" title="' . esc_attr( $link['name'] ) . '" style="display:block;padding:' . $pad . 'px;text-decoration:none;">' . $image . '</a></td>';
		}
		$inner .= '</tr></table>';

		return $this->wrap( $inner, $attrs, $attrs['align'] );
	}

	/**
	 * Plain text.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return string
	 */
	public function render_text( array $attrs, $ctx = null ) {
		$lines = array();
		foreach ( $this->links_of( $attrs, null ) as $link ) {
			$lines[] = $link['name'] . ': ' . $link['url'];
		}
		return implode( "\n", $lines );
	}
}
