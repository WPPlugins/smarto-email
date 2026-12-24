<?php
/**
 * Video block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks\Video;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A picture of a video with a play button on it. Mail apps do not play video, so it links to the video.
 */
class Block extends Base_Block {

	const PLAY = 64;

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		$src  = $ctx->url( $attrs['image'] );
		$link = $ctx->url( $attrs['url'] );
		if ( '' === $src ) {
			return '';
		}
		$width  = max( 1, (int) round( $ctx->content_width() * (int) $attrs['width'] / 100 ) );
		$height = (int) round( $width * 9 / 16 );
		$radius = (int) $attrs['radius'];
		$label  = '' !== $attrs['alt'] ? $attrs['alt'] : __( 'Play the video', 'smarto-email' );
		$play   = SMARTO_EMAIL_URL . 'assets/img/play-' . ( 'light' === $attrs['play'] ? 'light' : 'dark' ) . '.png';
		$margin = 'center' === $attrs['align'] ? 'margin:0 auto;' : ( 'right' === $attrs['align'] ? 'margin:0 0 0 auto;' : '' );

		$button = '<img src="' . esc_url( $play ) . '" alt="' . esc_attr( $label ) . '" width="' . self::PLAY . '" height="' . self::PLAY . '" style="display:inline-block;border:0;width:' . self::PLAY . 'px;height:' . self::PLAY . 'px;vertical-align:middle;">';
		$button = '<a href="' . ( '' !== $link ? $link : '#' ) . '" class="se-video" style="display:block;height:' . $height . 'px;line-height:' . $height . 'px;text-align:center;text-decoration:none;">' . $button . '</a>';

		$inner  = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="' . $width . '" align="' . esc_attr( $attrs['align'] ) . '" style="width:100%;max-width:' . $width . 'px;border-collapse:separate;' . $margin . '"><tr>';
		$inner .= '<td class="se-video" background="' . $src . '" bgcolor="#16201b" height="' . $height . '" align="center" valign="middle" style="height:' . $height . 'px;background-color:#16201b;background-image:url(\'' . $src . '\');background-size:cover;background-position:center;border-radius:' . $radius . 'px;text-align:center;">';
		$inner .= '<!--[if gte mso 9]><v:rect xmlns:v="urn:schemas-microsoft-com:vml" fill="true" stroke="false" style="width:' . $width . 'px;height:' . $height . 'px;"><v:fill type="frame" src="' . $src . '" color="#16201b" /><v:textbox inset="0,0,0,0"><![endif]-->';
		$inner .= $button;
		$inner .= '<!--[if gte mso 9]></v:textbox></v:rect><![endif]-->';
		$inner .= '</td></tr></table>';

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
		if ( '' === $attrs['url'] ) {
			return '';
		}
		$label = '' !== $attrs['alt'] ? $attrs['alt'] : __( 'Watch the video', 'smarto-email' );
		return $label . ': ' . $attrs['url'];
	}
}
