<?php
/**
 * Builds a site email from its design.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\SiteEmails;

use WP_User;
use WPSmarto\Email\Emails\Post_Type;
use WPSmarto\Email\Emails\Repository;
use WPSmarto\Email\MergeTags\Resolver;
use WPSmarto\Email\Renderer\Html_Renderer;
use WPSmarto\Email\Renderer\Text_Renderer;
use WPSmarto\Email\Sending\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uses the edited design when there is one and the starting design otherwise.
 */
class Composer {

	/**
	 * The design and subject in use for a site email.
	 *
	 * @param string $key Type key.
	 * @return array|null subject and document, or null for an unknown key.
	 */
	public static function source( $key ) {
		$type = Types::get( $key );
		if ( ! $type ) {
			return null;
		}
		$id       = Store::email_id( $key );
		$subject  = $id ? (string) get_post_meta( $id, Post_Type::META_SUBJECT, true ) : '';
		$document = $id ? Repository::document( $id ) : Designs::document( $key );

		return array(
			'subject'  => '' !== trim( $subject ) ? $subject : (string) $type['subject'],
			'document' => $document,
			'email_id' => (int) $id,
		);
	}

	/**
	 * The finished email.
	 *
	 * @param string       $key     Type key.
	 * @param array        $vars    Values of the tags of this email.
	 * @param WP_User|null $user    The recipient, when it is one known user.
	 * @param bool         $preview Whether this is a preview.
	 * @param array        $extra   Optional. More send data, such as the order the email is about.
	 * @return array|null subject, html and text, or null when there is nothing to send, so the original email goes out.
	 */
	public static function compose( $key, array $vars, $user = null, $preview = false, array $extra = array() ) {
		$source = self::source( $key );
		if ( ! $source || ! $source['document']['rows'] ) {
			return null;
		}

		$data = array( 'vars' => $vars ) + $extra;
		if ( $user instanceof WP_User ) {
			$data['user'] = $user;
		}

		$resolver = new Resolver( $data, $preview );
		$subject  = $resolver->resolve( $source['subject'], Resolver::RAW );
		$args     = array(
			'subject' => $subject,
			'data'    => $data,
			'preview' => $preview,
		);

		$html = Html_Renderer::render( $source['document'], $args );
		return array(
			'subject' => $subject,
			'html'    => $preview ? $html : Delivery::with_options( $html, Options::of( $source['document'], isset( $source['email_id'] ) ? $source['email_id'] : 0 ) ),
			'text'    => Text_Renderer::render( $source['document'], $args ),
		);
	}
}
