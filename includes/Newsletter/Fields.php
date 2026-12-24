<?php
/**
 * Custom fields of the subscribers.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the plugin's own table, always read fresh; an IN list put together here holds only placeholders.

/**
 * Fields the site owner adds to the subscribers, such as a company or a birthday.
 * The fields themselves are kept in one option, the values of each person in their own table. An empty value is not stored.
 */
class Fields {

	const OPTION   = 'smarto_email_fields';
	const LIMIT    = 20;
	const TYPES    = array( 'text', 'number', 'date' );
	const RESERVED = array( 'id', 'email', 'first_name', 'last_name', 'name', 'status', 'source', 'lists', 'token', 'fields' );

	/**
	 * Values already read in this request, by subscriber id.
	 *
	 * @var array
	 */
	private static $read = array();

	/**
	 * The fields, in the order the site owner gave them.
	 *
	 * @return array List of { key, label, type }.
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		$fields = array();
		foreach ( is_array( $stored ) ? $stored : array() as $field ) {
			if ( is_array( $field ) && ! empty( $field['key'] ) && is_string( $field['key'] ) && ! isset( $fields[ $field['key'] ] ) ) {
				$fields[ $field['key'] ] = array(
					'key'   => $field['key'],
					'label' => isset( $field['label'] ) ? (string) $field['label'] : $field['key'],
					'type'  => isset( $field['type'] ) && in_array( $field['type'], self::TYPES, true ) ? $field['type'] : 'text',
				);
			}
		}
		return array_values( $fields );
	}

	/**
	 * The type of each field.
	 *
	 * @return array Type by key.
	 */
	public static function types() {
		return wp_list_pluck( self::all(), 'type', 'key' );
	}

	/**
	 * The keys of a comma separated list that are fields, in the order of the fields.
	 *
	 * @param mixed $keys Comma separated keys, or a list of keys.
	 * @return string[]
	 */
	public static function keys( $keys ) {
		$keys = is_array( $keys ) ? $keys : explode( ',', (string) $keys );
		$keys = array_map( 'trim', array_filter( $keys, 'is_scalar' ) );
		return array_values( array_intersect( array_keys( self::types() ), $keys ) );
	}

	/**
	 * Stores the fields. The values of a field that is taken away are deleted with it.
	 *
	 * @param array $raw List of { key, label, type }. A field without a key gets one from its label.
	 * @return array|WP_Error The fields as stored.
	 */
	public static function save( array $raw ) {
		$fields = array();
		foreach ( $raw as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$label = isset( $field['label'] ) && is_scalar( $field['label'] ) ? mb_substr( trim( sanitize_text_field( (string) $field['label'] ) ), 0, 60 ) : '';
			if ( '' === $label ) {
				return new WP_Error( 'smarto_email_field_no_name', __( 'Give every field a name.', 'smarto-email' ), array( 'status' => 400 ) );
			}
			$key = self::key( isset( $field['key'] ) && is_scalar( $field['key'] ) && '' !== (string) $field['key'] ? (string) $field['key'] : $label );
			if ( '' === $key || in_array( $key, self::RESERVED, true ) ) {
				/* translators: %s: name of a field. */
				return new WP_Error( 'smarto_email_field_bad_key', sprintf( __( 'The field "%s" needs another short name for its merge tag. Use letters and numbers.', 'smarto-email' ), $label ), array( 'status' => 400 ) );
			}
			if ( isset( $fields[ $key ] ) ) {
				/* translators: %s: name of a field. */
				return new WP_Error( 'smarto_email_field_twice', sprintf( __( 'Two fields share the short name of "%s". Change one of them.', 'smarto-email' ), $label ), array( 'status' => 400 ) );
			}
			$fields[ $key ] = array(
				'key'   => $key,
				'label' => $label,
				'type'  => isset( $field['type'] ) && in_array( $field['type'], self::TYPES, true ) ? $field['type'] : 'text',
			);
		}
		if ( count( $fields ) > self::LIMIT ) {
			/* translators: %d: number of fields. */
			return new WP_Error( 'smarto_email_field_limit', sprintf( __( 'A site can have at most %d fields.', 'smarto-email' ), self::LIMIT ), array( 'status' => 400 ) );
		}

		$before = self::types();
		update_option( self::OPTION, array_values( $fields ), false );
		foreach ( $before as $key => $type ) {
			if ( ! isset( $fields[ $key ] ) ) {
				self::forget( $key );
			} elseif ( $type !== $fields[ $key ]['type'] ) {
				self::retype( $key, $fields[ $key ]['type'] );
			}
		}
		return self::all();
	}

	/**
	 * The values of some subscribers.
	 *
	 * @param int[] $ids Subscriber ids.
	 * @return array Values by key, by subscriber id. Every id asked for is there.
	 */
	public static function of( array $ids ) {
		global $wpdb;
		$ids    = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
		$values = array_fill_keys( $ids, array() );
		$types  = self::types();
		if ( ! $ids || ! $types ) {
			return $values;
		}
		$marks = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $marks holds only placeholders.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT subscriber_id, field_key, value FROM %i WHERE subscriber_id IN ( {$marks} )", array_merge( array( Tables::name( 'subscriber_fields' ) ), $ids ) ), ARRAY_A );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( isset( $types[ $row['field_key'] ] ) ) {
				$values[ (int) $row['subscriber_id'] ][ $row['field_key'] ] = (string) $row['value'];
			}
		}
		return $values;
	}

	/**
	 * The values of one subscriber. Read once in a request.
	 *
	 * @param int $id Subscriber id.
	 * @return array Value by key.
	 */
	public static function of_one( $id ) {
		$id = absint( $id );
		if ( ! $id ) {
			return array();
		}
		if ( ! isset( self::$read[ $id ] ) ) {
			if ( count( self::$read ) > 200 ) {
				self::$read = array();
			}
			$values            = self::of( array( $id ) );
			self::$read[ $id ] = $values[ $id ];
		}
		return self::$read[ $id ];
	}

	/**
	 * Stores values of a subscriber. A key that is not given stays as it is, an empty value takes the stored one away.
	 *
	 * @param int   $id           Subscriber id.
	 * @param mixed $values       Raw value by key.
	 * @param bool  $only_missing True to leave values the person already has untouched.
	 */
	public static function set( $id, $values, $only_missing = false ) {
		global $wpdb;
		$id     = absint( $id );
		$values = self::clean( $values );
		if ( ! $id || ! $values ) {
			return;
		}
		$have = $only_missing ? self::of( array( $id ) )[ $id ] : array();
		foreach ( $values as $key => $value ) {
			if ( isset( $have[ $key ] ) || ( $only_missing && '' === $value ) ) {
				continue;
			}
			if ( '' === $value ) {
				$wpdb->delete( Tables::name( 'subscriber_fields' ), array( 'subscriber_id' => $id, 'field_key' => $key ), array( '%d', '%s' ) );
			} else {
				$wpdb->replace( Tables::name( 'subscriber_fields' ), array( 'subscriber_id' => $id, 'field_key' => $key, 'value' => $value ), array( '%d', '%s', '%s' ) );
			}
		}
		unset( self::$read[ $id ] );
	}

	/**
	 * Deletes every value of a subscriber.
	 *
	 * @param int $id Subscriber id.
	 */
	public static function delete_of( $id ) {
		global $wpdb;
		$wpdb->delete( Tables::name( 'subscriber_fields' ), array( 'subscriber_id' => (int) $id ), array( '%d' ) );
		unset( self::$read[ (int) $id ] );
	}

	/**
	 * Keeps the values of known fields, each in the form of its type. A value that does not fit its type becomes empty.
	 *
	 * @param mixed $values Raw value by key.
	 * @return array Clean value by key.
	 */
	public static function clean( $values ) {
		$clean = array();
		if ( ! is_array( $values ) ) {
			return $clean;
		}
		foreach ( self::types() as $key => $type ) {
			if ( isset( $values[ $key ] ) && is_scalar( $values[ $key ] ) ) {
				$clean[ $key ] = self::value( $type, $values[ $key ] );
			}
		}
		return $clean;
	}

	/**
	 * One value in the form of its type, or an empty text.
	 *
	 * @param string $type  text, number or date.
	 * @param mixed  $value Raw value.
	 * @return string
	 */
	public static function value( $type, $value ) {
		$value = trim( sanitize_text_field( (string) $value ) );
		if ( '' === $value ) {
			return '';
		}
		if ( 'number' === $type ) {
			$value = str_replace( ',', '.', $value );
			return is_numeric( $value ) && strlen( $value ) <= 30 ? $value : '';
		}
		if ( 'date' === $type ) {
			if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts ) ) {
				return checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ? $value : '';
			}
			$time = strtotime( $value );
			return false === $time ? '' : gmdate( 'Y-m-d', $time );
		}
		return mb_substr( $value, 0, 255 );
	}

	/**
	 * A value as people read it: a date in the date format of the site.
	 *
	 * @param string $type  text, number or date.
	 * @param string $value Stored value.
	 * @return string
	 */
	public static function shown( $type, $value ) {
		if ( 'date' === $type && '' !== $value ) {
			$time = strtotime( $value . ' 00:00:00 UTC' );
			return false === $time ? $value : date_i18n( get_option( 'date_format' ), $time, true );
		}
		return (string) $value;
	}

	/**
	 * The short name of a field: lowercase letters, numbers and underscores, as a merge tag needs it.
	 *
	 * @param string $text Raw key, or a label.
	 * @return string
	 */
	private static function key( $text ) {
		$key = strtolower( remove_accents( $text ) );
		$key = preg_replace( '/[^a-z0-9]+/', '_', $key );
		return substr( trim( (string) $key, '_' ), 0, 30 );
	}

	/**
	 * Deletes every value of a field.
	 *
	 * @param string $key Field key.
	 */
	private static function forget( $key ) {
		global $wpdb;
		$wpdb->delete( Tables::name( 'subscriber_fields' ), array( 'field_key' => $key ), array( '%s' ) );
		self::$read = array();
	}

	/**
	 * Takes away the values that do not fit the new type of a field. A text field keeps everything.
	 *
	 * @param string $key  Field key.
	 * @param string $type New type.
	 */
	private static function retype( $key, $type ) {
		global $wpdb;
		if ( 'number' === $type ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE field_key = %s AND value NOT REGEXP '^-?[0-9]+([.][0-9]+)?$'", Tables::name( 'subscriber_fields' ), $key ) );
		} elseif ( 'date' === $type ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE field_key = %s AND value NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'", Tables::name( 'subscriber_fields' ), $key ) );
		}
		self::$read = array();
	}
}
