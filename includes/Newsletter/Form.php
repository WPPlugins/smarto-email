<?php
/**
 * The sign-up form.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WPSmarto\Email\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode [smarto_email_form] and the form behind the block. Works without scripts; with scripts the page does not reload.
 * The form holds nothing tied to a visitor, so cached pages keep working.
 */
class Form {

	const SHORTCODE = 'smarto_email_form';
	const HANDLE    = 'smarto-email-form';

	const LIMIT  = 10;
	const WINDOW = 600;

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render' ) );
		add_action( 'init', array( __CLASS__, 'register_assets' ), 5 );
	}

	/**
	 * Registers the style and the script. They load only on pages that show the form.
	 */
	public static function register_assets() {
		wp_register_style( self::HANDLE, SMARTO_EMAIL_URL . 'assets/css/form.css', array(), SMARTO_EMAIL_VERSION );
		wp_register_script( self::HANDLE, SMARTO_EMAIL_URL . 'assets/js/form.js', array(), SMARTO_EMAIL_VERSION, true );
	}

	/**
	 * What the form can be set to, with the values it has when nothing is set.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'lists'       => '',
			'names'       => 'none',
			'button'      => '',
			'title'       => '',
			'text'        => '',
			'layout'      => 'inline',
			'labels'      => 'hidden',
			'email_label' => '',
			'first_label' => '',
			'last_label'  => '',
			'fields'      => '',
			'choose'      => 'no',
			'consent'     => '',
			'privacy'     => 'no',
			'success'     => '',
			'color'       => '',
			'text_color'  => '',
			'radius'      => '',
		);
	}

	/**
	 * Prints the form.
	 *
	 * @param array|string $atts Shortcode attributes, see defaults().
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts( self::defaults(), is_array( $atts ) ? $atts : array(), self::SHORTCODE );

		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );

		$ids     = Lists::ids( (string) $atts['lists'] );
		$lists   = implode( ',', $ids );
		$choices = self::yes( $atts['choose'] ) && count( $ids ) > 1 ? self::names( $ids ) : array();
		$consent = trim( sanitize_text_field( (string) $atts['consent'] ) );
		$policy  = self::yes( $atts['privacy'] ) ? self::policy() : '';
		$success = mb_substr( sanitize_text_field( (string) $atts['success'] ), 0, 300 );
		$need    = ( '' !== $consent ? 'c' : '' ) . ( $choices ? 'p' : '' );
		$shown   = 'shown' === $atts['labels'];
		$extra   = implode( ',', Fields::keys( (string) $atts['fields'] ) );

		$fields = array();
		if ( in_array( $atts['names'], array( 'first', 'both' ), true ) ) {
			$fields['first_name'] = self::text( $atts['first_label'], __( 'First name', 'smarto-email' ) );
		}
		if ( 'both' === $atts['names'] ) {
			$fields['last_name'] = self::text( $atts['last_label'], __( 'Last name', 'smarto-email' ) );
		}
		$email = self::text( $atts['email_label'], __( 'Email address', 'smarto-email' ) );
		$span  = $shown ? 'smarto-email-form-label' : 'screen-reader-text';

		$classes = 'smarto-email-form' . ( 'stack' === $atts['layout'] ? ' is-stack' : '' ) . ( $shown ? ' has-labels' : '' );
		$style   = self::style( $atts );

		$html  = '<form class="' . esc_attr( $classes ) . '"' . ( '' !== $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . ' method="post" action="' . esc_url( home_url( '/' ) ) . '" data-endpoint="' . esc_url( rest_url( 'smarto-email/v1/subscribe' ) ) . '">';
		$html .= '<input type="hidden" name="smarto_email_subscribe" value="1">';
		$html .= '<input type="hidden" name="lists" value="' . esc_attr( $lists ) . '">';
		$html .= '<input type="hidden" name="need" value="' . esc_attr( $need ) . '">';
		$html .= '<input type="hidden" name="done" value="' . esc_attr( $success ) . '">';
		if ( '' !== $extra ) {
			$html .= '<input type="hidden" name="fields" value="' . esc_attr( $extra ) . '">';
		}
		$html .= '<input type="hidden" name="sig" value="' . esc_attr( self::sign( $lists, $need, $success, $extra ) ) . '">';
		if ( '' !== trim( (string) $atts['title'] ) ) {
			$html .= '<p class="smarto-email-form-title">' . esc_html( trim( (string) $atts['title'] ) ) . '</p>';
		}
		if ( '' !== trim( (string) $atts['text'] ) ) {
			$html .= '<p class="smarto-email-form-text">' . esc_html( trim( sanitize_text_field( (string) $atts['text'] ) ) ) . '</p>';
		}
		$html .= '<div class="smarto-email-form-fields">';
		foreach ( $fields as $name => $label ) {
			$html .= '<label class="smarto-email-form-field"><span class="' . $span . '">' . esc_html( $label ) . '</span>'
				. '<input type="text" name="' . esc_attr( $name ) . '"' . ( $shown ? '' : ' placeholder="' . esc_attr( $label ) . '"' ) . ' maxlength="100" autocomplete="' . ( 'first_name' === $name ? 'given-name' : 'family-name' ) . '"></label>';
		}
		$html .= '<label class="smarto-email-form-field"><span class="' . $span . '">' . esc_html( $email ) . '</span>'
			. '<input type="email" name="email"' . ( $shown ? '' : ' placeholder="' . esc_attr( $email ) . '"' ) . ' maxlength="190" autocomplete="email" required></label>';
		$html .= self::extra_fields( $extra, $shown );
		$html .= '<div class="smarto-email-form-extra" aria-hidden="true"><label>' . esc_html__( 'Leave this field empty', 'smarto-email' )
			. '<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
		if ( $choices ) {
			$html .= '<fieldset class="smarto-email-form-choices"><legend class="screen-reader-text">' . esc_html__( 'What you want to get', 'smarto-email' ) . '</legend>';
			foreach ( $choices as $id => $name ) {
				$html .= '<label class="smarto-email-form-check"><input type="checkbox" name="pick[]" value="' . esc_attr( (string) $id ) . '" checked><span>' . esc_html( $name ) . '</span></label>';
			}
			$html .= '</fieldset>';
		}
		if ( '' !== $consent ) {
			$html .= '<label class="smarto-email-form-check smarto-email-form-consent"><input type="checkbox" name="consent" value="1" required><span>' . esc_html( $consent ) . ( '' !== $policy ? ' ' . $policy : '' ) . '</span></label>';
		} elseif ( '' !== $policy ) {
			$html .= '<p class="smarto-email-form-note">' . $policy . '</p>';
		}
		$html .= '<button type="submit" class="smarto-email-form-button">' . esc_html( self::text( $atts['button'], __( 'Subscribe', 'smarto-email' ) ) ) . '</button>';
		$html .= '</div><p class="smarto-email-form-message" role="status" aria-live="polite"></p></form>';
		return $html;
	}

	/**
	 * Handles what the form sends.
	 *
	 * @param array $input Raw fields: email, first_name, last_name, lists, need, done, fields, cf, sig, pick, consent, website.
	 * @return array { ok, message }
	 */
	public static function submit( array $input ) {
		$lists = self::field( $input, 'lists' );
		$lists = implode( ',', Lists::ids( $lists ) );
		$need  = preg_replace( '/[^cp]/', '', self::field( $input, 'need' ) );
		$own   = mb_substr( sanitize_text_field( wp_unslash( self::field( $input, 'done' ) ) ), 0, 300 );
		$extra = implode( ',', Fields::keys( self::field( $input, 'fields' ) ) );
		// What the form was set to counts only with the signature the site wrote under it.
		if ( ! hash_equals( self::sign( $lists, $need, $own, $extra ), self::field( $input, 'sig' ) ) ) {
			$lists = '';
			$need  = '';
			$own   = '';
			$extra = '';
		}

		$done = array(
			'ok'      => true,
			'message' => self::thanks( $own ),
		);
		// A filled trap field means a script wrote the form. It gets the same answer and nothing is saved.
		if ( ! empty( $input['website'] ) ) {
			return $done;
		}

		$email = sanitize_email( wp_unslash( self::field( $input, 'email' ) ) );
		if ( ! is_email( $email ) ) {
			return self::problem( __( 'Enter a valid email address.', 'smarto-email' ) );
		}
		if ( false !== strpos( $need, 'c' ) && empty( $input['consent'] ) ) {
			return self::problem( __( 'Tick the box to agree before you subscribe.', 'smarto-email' ) );
		}
		if ( false !== strpos( $need, 'p' ) ) {
			$picked = isset( $input['pick'] ) && is_array( $input['pick'] ) ? array_map( 'absint', $input['pick'] ) : array();
			$lists  = implode( ',', array_intersect( Lists::ids( $lists ), $picked ) );
			if ( '' === $lists ) {
				return self::problem( __( 'Choose at least one thing you want to get.', 'smarto-email' ) );
			}
		}
		if ( self::too_many() ) {
			return self::problem( __( 'Too many sign-ups from here. Try again in a few minutes.', 'smarto-email' ) );
		}

		$result = Subscription::subscribe(
			$email,
			array(
				'first_name' => sanitize_text_field( wp_unslash( self::field( $input, 'first_name' ) ) ),
				'last_name'  => sanitize_text_field( wp_unslash( self::field( $input, 'last_name' ) ) ),
				'fields'     => self::extra_values( $input, $extra ),
				'lists'      => $lists,
				'source'     => 'form',
			)
		);
		return is_wp_error( $result ) ? self::problem( $result->get_error_message() ) : $done;
	}

	/**
	 * A link to the privacy policy page of the site, or an empty text when the site has none.
	 *
	 * @return string
	 */
	private static function policy() {
		$url = get_privacy_policy_url();
		return '' === $url ? '' : '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Privacy policy', 'smarto-email' ) . '</a>';
	}

	/**
	 * The message after a sign-up.
	 *
	 * @param string $own The message set on the form, or an empty text.
	 * @return string
	 */
	private static function thanks( $own ) {
		if ( '' !== $own ) {
			return $own;
		}
		return Settings::get( 'double_opt_in' )
			? __( 'Thank you. Check your inbox and confirm your subscription.', 'smarto-email' )
			: __( 'Thank you. You are subscribed.', 'smarto-email' );
	}

	/**
	 * One text field of what was sent, as text.
	 *
	 * @param array  $input Raw fields.
	 * @param string $key   Field name.
	 * @return string
	 */
	private static function field( array $input, $key ) {
		return isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? (string) $input[ $key ] : '';
	}

	/**
	 * A text of the form, or the fallback when it is empty.
	 *
	 * @param mixed  $value    What was set.
	 * @param string $fallback Text to use otherwise.
	 * @return string
	 */
	private static function text( $value, $fallback ) {
		$value = trim( sanitize_text_field( (string) $value ) );
		return '' === $value ? $fallback : $value;
	}

	/**
	 * Whether an attribute is switched on.
	 *
	 * @param mixed $value Attribute value.
	 * @return bool
	 */
	private static function yes( $value ) {
		return true === $value || in_array( strtolower( (string) $value ), array( 'yes', 'true', '1', 'on' ), true );
	}

	/**
	 * The names of lists, in the order given.
	 *
	 * @param int[] $ids List ids.
	 * @return array Name by id.
	 */
	private static function names( array $ids ) {
		$names = array();
		foreach ( Lists::all() as $list ) {
			$names[ (int) $list['id'] ] = (string) $list['name'];
		}
		$found = array();
		foreach ( $ids as $id ) {
			if ( isset( $names[ $id ] ) ) {
				$found[ $id ] = $names[ $id ];
			}
		}
		return $found;
	}

	/**
	 * The colors and the corners of the form as CSS custom properties.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	private static function style( array $atts ) {
		$style = '';
		$color = sanitize_hex_color( (string) $atts['color'] );
		$text  = sanitize_hex_color( (string) $atts['text_color'] );
		if ( $color ) {
			$style .= '--smarto-email-form-button:' . $color . ';';
		}
		if ( $text ) {
			$style .= '--smarto-email-form-button-text:' . $text . ';';
		}
		if ( '' !== (string) $atts['radius'] && is_numeric( $atts['radius'] ) ) {
			$style .= '--smarto-email-form-radius:' . min( 40, absint( $atts['radius'] ) ) . 'px;';
		}
		return $style;
	}

	/**
	 * Signs what a form was set to, so a visitor cannot put themselves on other lists or write the message of the site.
	 *
	 * @param string $lists   List ids, comma separated.
	 * @param string $need    What the form asks for: c for consent, p for a choice of lists.
	 * @param string $success The message after a sign-up.
	 * @param string $fields  Keys of the custom fields the form asks for, comma separated.
	 * @return string
	 */
	private static function sign( $lists, $need = '', $success = '', $fields = '' ) {
		return substr( wp_hash( 'smarto_email_form|' . $lists . '|' . $need . '|' . $success . ( '' === $fields ? '' : '|' . $fields ) ), 0, 20 );
	}

	/**
	 * The inputs of the custom fields a form asks for.
	 *
	 * @param string $keys  Field keys, comma separated.
	 * @param bool   $shown Whether the labels show above the fields.
	 * @return string
	 */
	private static function extra_fields( $keys, $shown ) {
		$html = '';
		$keys = '' === $keys ? array() : explode( ',', $keys );
		foreach ( Fields::all() as $field ) {
			if ( ! in_array( $field['key'], $keys, true ) ) {
				continue;
			}
			// A date field shows no placeholder in most browsers, so its label always shows.
			$label = $shown || 'date' === $field['type'];
			$type  = 'text' === $field['type'] ? 'type="text" maxlength="255"' : ( 'number' === $field['type'] ? 'type="number" step="any"' : 'type="date"' );
			$html .= '<label class="smarto-email-form-field"><span class="' . ( $label ? 'smarto-email-form-label' : 'screen-reader-text' ) . '">' . esc_html( $field['label'] ) . '</span>'
				. '<input ' . $type . ' name="cf[' . esc_attr( $field['key'] ) . ']"' . ( $label ? '' : ' placeholder="' . esc_attr( $field['label'] ) . '"' ) . '></label>';
		}
		return $html;
	}

	/**
	 * What a visitor typed into the custom fields the form asks for.
	 *
	 * @param array  $input Raw fields.
	 * @param string $keys  Field keys the form was set to, comma separated.
	 * @return array Raw value by key.
	 */
	private static function extra_values( array $input, $keys ) {
		$values = array();
		$sent   = isset( $input['cf'] ) && is_array( $input['cf'] ) ? $input['cf'] : array();
		foreach ( '' === $keys ? array() : explode( ',', $keys ) as $key ) {
			if ( isset( $sent[ $key ] ) && is_scalar( $sent[ $key ] ) ) {
				$values[ $key ] = wp_unslash( (string) $sent[ $key ] );
			}
		}
		return $values;
	}

	/**
	 * Whether too many sign-ups came from one place in a short time. The address itself is never stored.
	 *
	 * @return bool
	 */
	private static function too_many() {
		$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( '' === $address ) {
			return false;
		}
		$key   = 'smarto_email_signups_' . md5( wp_hash( $address ) );
		$count = (int) get_transient( $key );
		if ( $count >= self::LIMIT ) {
			return true;
		}
		set_transient( $key, $count + 1, self::WINDOW );
		return false;
	}

	/**
	 * An answer that says what went wrong.
	 *
	 * @param string $message Message.
	 * @return array
	 */
	private static function problem( $message ) {
		return array(
			'ok'      => false,
			'message' => $message,
		);
	}
}
