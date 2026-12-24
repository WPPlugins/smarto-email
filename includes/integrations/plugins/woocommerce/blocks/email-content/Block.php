<?php
/**
 * Original content block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce\Blocks\Email_Content;

use WPSmarto\Email\Blocks\Base_Block;
use WPSmarto\Email\Integrations\WooCommerce\Markup;
use WPSmarto\Email\Integrations\WooCommerce\Order_View;
use WPSmarto\Email\Renderer\Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The content WooCommerce or an extension wrote for this email, without its own header and footer,
 * shown in the look of the design. It keeps emails we have no blocks for complete.
 */
class Block extends Base_Block {

	/**
	 * The content of the email without the WooCommerce header and footer.
	 *
	 * @param Context|null $ctx Render context.
	 * @return string|null Markup, not filtered yet. Null when there is no WooCommerce email.
	 */
	private function body( $ctx ) {
		$email = $ctx ? $ctx->data( 'wc_email' ) : null;
		if ( ! $email instanceof \WC_Email ) {
			return null;
		}

		$muted = self::mute( array( 'woocommerce_email_header', 'woocommerce_email_footer' ) );
		try {
			$html = Markup::capture(
				static function () use ( $email ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- captured, then filtered with wp_kses_post() before it is used.
					echo $email->get_content_html();
				}
			);
		} finally {
			self::unmute( $muted );
		}
		return $html;
	}

	/**
	 * Takes every callback off the hooks for a moment, so the header and footer print nothing.
	 *
	 * @param string[] $hooks Hook names.
	 * @return array The callbacks by hook and priority, for unmute().
	 */
	private static function mute( array $hooks ) {
		global $wp_filter;
		$muted = array();
		foreach ( $hooks as $hook ) {
			if ( isset( $wp_filter[ $hook ] ) && $wp_filter[ $hook ] instanceof \WP_Hook ) {
				$muted[ $hook ] = $wp_filter[ $hook ]->callbacks;
				remove_all_actions( $hook );
			}
		}
		return $muted;
	}

	/**
	 * Puts the callbacks back in their order.
	 *
	 * @param array $muted What mute() returned.
	 */
	private static function unmute( array $muted ) {
		foreach ( $muted as $hook => $priorities ) {
			foreach ( $priorities as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					add_action( $hook, $callback['function'], $priority, $callback['accepted_args'] );
				}
			}
		}
	}

	/**
	 * HTML for the email.
	 *
	 * @param array   $attrs Clean attributes.
	 * @param Context $ctx   Render context.
	 * @return string
	 */
	public function render( array $attrs, Context $ctx ) {
		$body = $this->body( $ctx );
		if ( null === $body ) {
			if ( ! Order_View::of( $ctx ) ) {
				return '';
			}
			$sample = '<div style="' . Markup::style( $ctx, 15, '', 1.6 ) . '">' . esc_html__( 'The content WooCommerce wrote for this email shows here.', 'smarto-email' ) . '</div>';
			return $this->wrap( $sample, $attrs );
		}

		$html = Markup::foreign( $body, $ctx );
		return '' === $html ? '' : $this->wrap( $html, $attrs );
	}

	/**
	 * Plain text.
	 *
	 * @param array        $attrs Clean attributes.
	 * @param Context|null $ctx   Render context.
	 * @return string
	 */
	public function render_text( array $attrs, $ctx = null ) {
		$body = $this->body( $ctx );
		if ( null === $body ) {
			return '';
		}
		$body = preg_replace( '#<(style|script)\b[^>]*>.*?</\1>#is', '', $body );
		$body = preg_replace( '#</(p|div|h[1-6]|li|tr)>#i', "\n", (string) $body );
		return trim( preg_replace( "/\n\s*\n+/", "\n", Order_View::plain( $body ) ) );
	}
}
