<?php
/**
 * What one email design asks for when it is sent.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Sending;

use WPSmarto\Email\Log\Logger;
use WPSmarto\Email\Tracking\Tracker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sender of a design, whether it is tracked and which design it is, read once and applied around wp_mail().
 */
class Options {

	/**
	 * The options of a design: name, email, reply_to, track (only when off) and email_id (only when known).
	 *
	 * @param mixed $document Email document.
	 * @param int   $email_id Optional. The saved email the document belongs to.
	 * @return array
	 */
	public static function of( $document, $email_id = 0 ) {
		$options = Identity::of( $document );
		if ( is_array( $document ) && isset( $document['settings']['tracking'] ) && 'off' === $document['settings']['tracking'] ) {
			$options['track'] = false;
		}
		if ( absint( $email_id ) ) {
			$options['email_id'] = absint( $email_id );
		}
		return $options;
	}

	/**
	 * Puts the options in place for the email our own code sends next.
	 *
	 * @param array $options Options from of().
	 */
	public static function open( array $options ) {
		Identity::use_sender( $options );
		Tracker::hold( isset( $options['track'] ) && false === $options['track'] );
		Logger::design( isset( $options['email_id'] ) ? $options['email_id'] : 0 );
	}

	/**
	 * Takes them away again after the email was handed over.
	 */
	public static function close() {
		Identity::use_sender( array() );
		Tracker::hold( false );
		Logger::design( 0 );
	}

	/**
	 * Puts the options in place for a designed WordPress email that is passing through wp_mail().
	 * Called for every email, with an empty array for the ones that are not designed.
	 *
	 * @param array $options Options from of().
	 */
	public static function design( array $options ) {
		Identity::use_design_sender( $options );
		Tracker::hold_design( isset( $options['track'] ) && false === $options['track'] );
	}
}
