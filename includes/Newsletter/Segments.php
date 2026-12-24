<?php
/**
 * Reads and writes the segments and turns them into a filter on the subscribers.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the plugin's own tables, always read fresh; a WHERE put together here holds only placeholders.

/**
 * A segment is a saved set of rules. Who is in it is worked out each time it is used, so it is always up to date.
 * A rule is { field, op, value }. A rule on a custom field has the field "cf_" and the key of the field. The rules are joined with "all" (every rule fits) or "any" (at least one fits).
 */
class Segments {

	const LIMIT = 100;
	const RULES = 20;
	const OPS   = array(
		'list'      => array( 'in', 'not_in' ),
		'signed_up' => array( 'within', 'not_within', 'after', 'before' ),
		'source'    => array( 'is', 'is_not' ),
		'email'     => array( 'contains', 'not_contains' ),
		'name'      => array( 'has', 'missing' ),
		'campaign'  => array( 'sent', 'not_sent' ),
	);

	const FIELD     = 'cf_';
	const FIELD_OPS = array(
		'text'   => array( 'is', 'is_not', 'contains', 'not_contains', 'filled', 'empty' ),
		'number' => array( 'is', 'is_not', 'more', 'less', 'filled', 'empty' ),
		'date'   => array( 'is', 'after', 'before', 'filled', 'empty' ),
	);

	/**
	 * Finds a segment.
	 *
	 * @param int $id Segment id.
	 * @return array|null
	 */
	public static function find( $id ) {
		global $wpdb;
		if ( ! $id ) {
			return null;
		}
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', Tables::name( 'segments' ), $id ), ARRAY_A );
		return is_array( $row ) ? self::shape( $row ) : null;
	}

	/**
	 * Every segment with the number of subscribed people in it.
	 *
	 * @return array
	 */
	public static function all() {
		global $wpdb;
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY name ASC LIMIT %d', Tables::name( 'segments' ), self::LIMIT ), ARRAY_A );
		$items = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$item          = self::shape( $row );
			$item['count'] = self::count( $item );
			$items[]       = $item;
		}
		return $items;
	}

	/**
	 * How many segments there are.
	 *
	 * @return int
	 */
	public static function total() {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', Tables::name( 'segments' ) ) );
	}

	/**
	 * Adds a segment.
	 *
	 * @param string $name  Name.
	 * @param string $match all or any.
	 * @param array  $rules Raw rules.
	 * @return int The new id, or 0.
	 */
	public static function create( $name, $match, array $rules ) {
		global $wpdb;
		$done = $wpdb->insert(
			Tables::name( 'segments' ),
			array(
				'name'       => $name,
				'match_type' => 'any' === $match ? 'any' : 'all',
				'rules'      => wp_json_encode( self::clean( $rules ) ),
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		return $done ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Changes a segment.
	 *
	 * @param int    $id    Segment id.
	 * @param string $name  Name.
	 * @param string $match all or any.
	 * @param array  $rules Raw rules.
	 */
	public static function update( $id, $name, $match, array $rules ) {
		global $wpdb;
		$wpdb->update(
			Tables::name( 'segments' ),
			array(
				'name'       => $name,
				'match_type' => 'any' === $match ? 'any' : 'all',
				'rules'      => wp_json_encode( self::clean( $rules ) ),
			),
			array( 'id' => (int) $id )
		);
	}

	/**
	 * Deletes a segment.
	 *
	 * @param int $id Segment id.
	 */
	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( Tables::name( 'segments' ), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/**
	 * The names of the campaigns that still have to go out to this segment.
	 *
	 * @param int $id Segment id.
	 * @return string[]
	 */
	public static function waiting_campaigns( $id ) {
		global $wpdb;
		$names = $wpdb->get_col( $wpdb->prepare( "SELECT name FROM %i WHERE segment_id = %d AND status IN ( 'draft', 'scheduled' )", Tables::name( 'campaigns' ), $id ) );
		return is_array( $names ) ? $names : array();
	}

	/**
	 * How many subscribed people fit the rules.
	 *
	 * @param array $segment A segment, or just { match, rules } with clean rules.
	 * @return int
	 */
	public static function count( array $segment ) {
		global $wpdb;
		list( $where, $values ) = self::where( $segment );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $where is built in where() and holds only placeholders.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i s WHERE s.status = 'subscribed' AND {$where}", array_merge( array( Tables::name( 'subscribers' ) ), $values ) ) );
	}

	/**
	 * The filter for the people a campaign goes to: subscribed, on one of the lists, and in the segment.
	 *
	 * @param mixed $list_ids   List ids. Empty means every list.
	 * @param int   $segment_id Segment id, or 0 for no segment. A segment that is gone fits nobody.
	 * @return array { SQL text over the subscribers table as "s", values for its placeholders }
	 */
	public static function audience( $list_ids, $segment_id = 0 ) {
		$list_ids = Lists::ids( $list_ids );
		$where    = "s.status = 'subscribed'";
		$values   = array();
		if ( $list_ids ) {
			$where   .= ' AND EXISTS ( SELECT 1 FROM %i m WHERE m.subscriber_id = s.id AND m.list_id IN ( ' . implode( ',', array_fill( 0, count( $list_ids ), '%d' ) ) . ' ) )';
			$values[] = Tables::name( 'list_subscribers' );
			$values   = array_merge( $values, $list_ids );
		}
		if ( $segment_id ) {
			list( $part, $more ) = self::where_of( $segment_id );
			$where              .= ' AND ' . $part;
			$values              = array_merge( $values, $more );
		}
		return array( $where, $values );
	}

	/**
	 * The filter of a stored segment.
	 *
	 * @param int $id Segment id.
	 * @return array { SQL text, values }
	 */
	public static function where_of( $id ) {
		$segment = self::find( $id );
		return $segment ? self::where( $segment ) : array( '1 = 0', array() );
	}

	/**
	 * Turns rules into a filter on the subscribers table, which the query names "s".
	 *
	 * @param array $segment { match, rules } with clean rules.
	 * @return array { SQL text, values }
	 */
	public static function where( array $segment ) {
		$parts  = array();
		$values = array();
		foreach ( isset( $segment['rules'] ) && is_array( $segment['rules'] ) ? $segment['rules'] : array() as $rule ) {
			list( $part, $more ) = self::rule( $rule );
			$parts[]             = $part;
			$values              = array_merge( $values, $more );
		}
		if ( ! $parts ) {
			return array( '1 = 1', array() );
		}
		$glue = isset( $segment['match'] ) && 'any' === $segment['match'] ? ' OR ' : ' AND ';
		return array( '( ' . implode( $glue, $parts ) . ' )', $values );
	}

	/**
	 * Keeps the rules that are complete and known, with clean values. Rules of an add-on that is not active stay as they are.
	 *
	 * @param array $rules Raw rules.
	 * @return array
	 */
	public static function clean( array $rules ) {
		$clean = array();
		foreach ( $rules as $rule ) {
			if ( count( $clean ) >= self::RULES ) {
				break;
			}
			$field = is_array( $rule ) && isset( $rule['field'] ) ? sanitize_key( $rule['field'] ) : '';
			$op    = is_array( $rule ) && isset( $rule['op'] ) ? sanitize_key( $rule['op'] ) : '';
			$raw   = isset( $rule['value'] ) ? $rule['value'] : '';
			$type  = self::field_type( $field );
			if ( '' === $field || '' === $op || ( '' !== $type && ! in_array( $op, self::FIELD_OPS[ $type ], true ) ) ) {
				continue;
			}
			if ( '' === $type && ! self::known( $field, $op ) ) {
				// A rule of an add-on that is not active stays as it is and fits nobody, so a segment never grows by itself.
				$clean[] = array(
					'field' => $field,
					'op'    => $op,
					'value' => is_scalar( $raw ) ? mb_substr( sanitize_text_field( (string) $raw ), 0, 100 ) : '',
				);
				continue;
			}
			$value = '' === $type ? self::value( $field, $op, $raw ) : self::field_value( $type, $op, $raw );
			if ( null === $value ) {
				continue;
			}
			$clean[] = array(
				'field' => $field,
				'op'    => $op,
				'value' => $value,
			);
		}
		return $clean;
	}

	/**
	 * The rules a segment can use, with their operators.
	 *
	 * @return array Operators by field.
	 */
	public static function ops() {
		/**
		 * Filters the rules of segments and their operators. An add-on that adds a rule also cleans its value
		 * with `smarto_email_segment_value` and answers its SQL with `smarto_email_segment_rule`.
		 *
		 * @param array $ops Operators by field.
		 */
		return (array) apply_filters( 'smarto_email_segment_ops', self::OPS );
	}

	/**
	 * Whether a rule that is not about a custom field can be used now.
	 *
	 * @param string $field Field.
	 * @param string $op    Operator.
	 * @return bool
	 */
	private static function known( $field, $op ) {
		$ops = self::ops();
		return isset( $ops[ $field ] ) && in_array( $op, (array) $ops[ $field ], true );
	}

	/**
	 * Where people came from, for the "source" rule.
	 *
	 * @return string[]
	 */
	public static function sources() {
		global $wpdb;
		$sources = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT source FROM %i WHERE source <> '' ORDER BY source ASC LIMIT 50", Tables::name( 'subscribers' ) ) );
		return is_array( $sources ) ? array_values( $sources ) : array();
	}

	/**
	 * A row as the app reads it.
	 *
	 * @param array $row Database row.
	 * @return array
	 */
	public static function shape( array $row ) {
		$rules = json_decode( (string) $row['rules'], true );
		return array(
			'id'      => (int) $row['id'],
			'name'    => (string) $row['name'],
			'match'   => 'any' === $row['match_type'] ? 'any' : 'all',
			'rules'   => self::clean( is_array( $rules ) ? $rules : array() ),
			'created' => str_replace( ' ', 'T', (string) $row['created_at'] ) . 'Z',
		);
	}

	/**
	 * The clean value of one rule, or null when the rule cannot be used.
	 *
	 * @param string $field Field.
	 * @param string $op    Operator.
	 * @param mixed  $value Raw value.
	 * @return mixed
	 */
	private static function value( $field, $op, $value ) {
		switch ( $field ) {
			case 'list':
			case 'campaign':
				return absint( $value ) ? absint( $value ) : null;
			case 'signed_up':
				if ( in_array( $op, array( 'after', 'before' ), true ) ) {
					return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) && strtotime( $value . ' 00:00:00' ) ? (string) $value : null;
				}
				return absint( $value ) ? min( 3650, absint( $value ) ) : null;
			case 'source':
				$value = sanitize_key( (string) $value );
				return '' === $value ? null : $value;
			case 'email':
				$value = mb_substr( sanitize_text_field( (string) $value ), 0, 100 );
				return '' === $value ? null : $value;
			case 'name':
				return '';
			default:
				/**
				 * Filters the clean value of a segment rule an add-on added. Null drops the rule.
				 *
				 * @param mixed  $clean Clean value, null until an add-on answers.
				 * @param string $field Field.
				 * @param string $op    Operator.
				 * @param mixed  $value Raw value.
				 */
				return apply_filters( 'smarto_email_segment_value', null, $field, $op, $value );
		}
	}

	/**
	 * The type of the custom field a rule is about, or an empty text when the rule is about something else.
	 * A rule on a field that was deleted stays and fits nobody, so a segment never grows by itself.
	 *
	 * @param string $field Field of a rule.
	 * @return string
	 */
	private static function field_type( $field ) {
		if ( 0 !== strpos( $field, self::FIELD ) || ! preg_match( '/^[a-z0-9_]{1,30}$/', substr( $field, strlen( self::FIELD ) ) ) ) {
			return '';
		}
		$types = Fields::types();
		$key   = substr( $field, strlen( self::FIELD ) );
		return isset( $types[ $key ] ) ? $types[ $key ] : 'text';
	}

	/**
	 * The clean value of a rule on a custom field, or null when the rule cannot be used.
	 *
	 * @param string $type  Type of the field.
	 * @param string $op    Operator.
	 * @param mixed  $value Raw value.
	 * @return string|null
	 */
	private static function field_value( $type, $op, $value ) {
		if ( in_array( $op, array( 'filled', 'empty' ), true ) ) {
			return '';
		}
		$value = is_scalar( $value ) ? Fields::value( $type, $value ) : '';
		if ( 'text' === $type ) {
			$value = mb_substr( $value, 0, 100 );
		}
		return '' === $value ? null : $value;
	}

	/**
	 * A clean rule on a custom field as SQL.
	 *
	 * @param array  $rule Clean rule.
	 * @param string $type Type of the field.
	 * @return array { SQL text, values }
	 */
	private static function field_rule( array $rule, $type ) {
		global $wpdb;
		$op     = $rule['op'];
		$not    = in_array( $op, array( 'is_not', 'not_contains', 'empty' ), true );
		$values = array( Tables::name( 'subscriber_fields' ), substr( $rule['field'], strlen( self::FIELD ) ) );
		$test   = '';
		if ( in_array( $op, array( 'contains', 'not_contains' ), true ) ) {
			$test     = ' AND cf.value LIKE %s';
			$values[] = '%' . $wpdb->esc_like( $rule['value'] ) . '%';
		} elseif ( 'number' === $type && in_array( $op, array( 'is', 'is_not', 'more', 'less' ), true ) ) {
			$signs    = array(
				'more' => '>',
				'less' => '<',
			);
			$test     = ' AND CAST( cf.value AS DECIMAL(30,10) ) ' . ( isset( $signs[ $op ] ) ? $signs[ $op ] : '=' ) . ' CAST( %s AS DECIMAL(30,10) )';
			$values[] = $rule['value'];
		} elseif ( in_array( $op, array( 'is', 'is_not', 'after', 'before' ), true ) ) {
			$signs    = array(
				'after'  => '>',
				'before' => '<',
			);
			$test     = ' AND cf.value ' . ( isset( $signs[ $op ] ) ? $signs[ $op ] : '=' ) . ' %s';
			$values[] = $rule['value'];
		}
		return array( ( $not ? 'NOT ' : '' ) . 'EXISTS ( SELECT 1 FROM %i cf WHERE cf.subscriber_id = s.id AND cf.field_key = %s' . $test . ' )', $values );
	}

	/**
	 * One clean rule as SQL.
	 *
	 * @param array $rule Clean rule.
	 * @return array { SQL text, values }
	 */
	private static function rule( array $rule ) {
		global $wpdb;
		$op    = $rule['op'];
		$value = $rule['value'];
		$not   = 0 === strpos( $op, 'not_' ) || in_array( $op, array( 'no', 'is_not', 'missing' ), true );
		$type  = self::field_type( $rule['field'] );
		if ( '' !== $type ) {
			return self::field_rule( $rule, $type );
		}
		if ( ! self::known( $rule['field'], $op ) ) {
			return array( '1 = 0', array() );
		}

		/**
		 * Filters the SQL of a segment rule. An add-on answers the rules it added with
		 * { SQL text over the subscribers table as "s", values for its placeholders }.
		 *
		 * @param array|null $sql  Null until an add-on answers.
		 * @param array      $rule Clean rule.
		 * @param bool       $not  Whether the operator is a negative one.
		 */
		$sql = apply_filters( 'smarto_email_segment_rule', null, $rule, $not );
		if ( is_array( $sql ) && 2 === count( $sql ) ) {
			return array( (string) $sql[0], (array) $sql[1] );
		}

		switch ( $rule['field'] ) {
			case 'list':
				return array(
					( $not ? 'NOT ' : '' ) . 'EXISTS ( SELECT 1 FROM %i rm WHERE rm.subscriber_id = s.id AND rm.list_id = %d )',
					array( Tables::name( 'list_subscribers' ), $value ),
				);
			case 'signed_up':
				if ( 'after' === $op ) {
					return array( 's.created_at > %s', array( self::day( $value, '23:59:59' ) ) );
				}
				if ( 'before' === $op ) {
					return array( 's.created_at < %s', array( self::day( $value, '00:00:00' ) ) );
				}
				return array( 'within' === $op ? 's.created_at >= %s' : 's.created_at < %s', array( self::ago( $value ) ) );
			case 'source':
				return array( $not ? 's.source <> %s' : 's.source = %s', array( $value ) );
			case 'email':
				return array( $not ? 's.email NOT LIKE %s' : 's.email LIKE %s', array( '%' . $wpdb->esc_like( strtolower( $value ) ) . '%' ) );
			case 'name':
				return array( $not ? "( s.first_name = '' AND s.last_name = '' )" : "( s.first_name <> '' OR s.last_name <> '' )", array() );
			case 'campaign':
				return array(
					( $not ? 'NOT ' : '' ) . "EXISTS ( SELECT 1 FROM %i rq WHERE rq.subscriber_id = s.id AND rq.campaign_id = %d AND rq.status = 'sent' )",
					array( Tables::name( 'queue' ), $value ),
				);
			default:
				return array( '1 = 0', array() );
		}
	}

	/**
	 * The GMT time a number of days ago.
	 *
	 * @param int $days Days.
	 * @return string
	 */
	private static function ago( $days ) {
		return gmdate( 'Y-m-d H:i:s', time() - (int) $days * DAY_IN_SECONDS );
	}

	/**
	 * A moment of a day in the time zone of the site, as GMT text.
	 *
	 * @param string $date Y-m-d.
	 * @param string $time H:i:s.
	 * @return string
	 */
	private static function day( $date, $time ) {
		return get_gmt_from_date( $date . ' ' . $time );
	}
}
