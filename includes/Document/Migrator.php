<?php
/**
 * Brings documents saved by older versions up to the current schema.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs on read, never rewrites what is stored until the email is saved again.
 */
class Migrator {

	/**
	 * Returns the document in the current schema.
	 *
	 * @param array $document Stored document.
	 * @return array
	 */
	public static function migrate( array $document ) {
		$version = isset( $document['schema_version'] ) ? (int) $document['schema_version'] : 1;

		// Steps for later schema versions go here, one "if ( $version < N )" block each.

		$document['schema_version'] = max( $version, Schema::VERSION );
		return $document;
	}
}
