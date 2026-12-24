<?php
/**
 * The newsletter tables.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subscribers, lists, who is on which list, segments, campaigns, the send queue of each campaign and the values of custom fields.
 */
class Tables {

	const NAMES = array( 'subscribers', 'lists', 'list_subscribers', 'campaigns', 'queue', 'segments', 'subscriber_fields' );

	/**
	 * Table name with the site prefix.
	 *
	 * @param string $name One of NAMES.
	 * @return string
	 */
	public static function name( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'smarto_email_' . $name;
	}

	/**
	 * Creates or updates the tables.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset     = $wpdb->get_charset_collate();
		$subscribers = self::name( 'subscribers' );
		$lists       = self::name( 'lists' );
		$members     = self::name( 'list_subscribers' );
		$campaigns   = self::name( 'campaigns' );
		$queue       = self::name( 'queue' );
		$segments    = self::name( 'segments' );
		$fields      = self::name( 'subscriber_fields' );

		dbDelta(
			"CREATE TABLE {$subscribers} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL DEFAULT '',
			first_name varchar(100) NOT NULL DEFAULT '',
			last_name varchar(100) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'pending',
			token varchar(32) NOT NULL DEFAULT '',
			source varchar(40) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			confirmed_at datetime DEFAULT NULL,
			unsubscribed_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY token (token),
			KEY status (status)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$lists} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL DEFAULT '',
			description text NOT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$members} (
			list_id bigint(20) unsigned NOT NULL DEFAULT 0,
			subscriber_id bigint(20) unsigned NOT NULL DEFAULT 0,
			added_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (list_id,subscriber_id),
			KEY subscriber_id (subscriber_id)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$campaigns} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL DEFAULT '',
			subject varchar(255) NOT NULL DEFAULT '',
			email_id bigint(20) unsigned NOT NULL DEFAULT 0,
			lists varchar(255) NOT NULL DEFAULT '',
			segment_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'draft',
			unsubscribes int(10) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			scheduled_at datetime DEFAULT NULL,
			started_at datetime DEFAULT NULL,
			finished_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY status (status)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$queue} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			campaign_id bigint(20) unsigned NOT NULL DEFAULT 0,
			subscriber_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'pending',
			sent_at datetime DEFAULT NULL,
			error varchar(255) NOT NULL DEFAULT '',
			token varchar(32) NOT NULL DEFAULT '',
			opens int(10) unsigned NOT NULL DEFAULT 0,
			clicks int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY campaign_subscriber (campaign_id,subscriber_id),
			KEY campaign_status (campaign_id,status),
			KEY token (token)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$segments} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL DEFAULT '',
			match_type varchar(10) NOT NULL DEFAULT 'all',
			rules longtext NOT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$fields} (
			subscriber_id bigint(20) unsigned NOT NULL DEFAULT 0,
			field_key varchar(40) NOT NULL DEFAULT '',
			value varchar(255) NOT NULL DEFAULT '',
			PRIMARY KEY  (subscriber_id,field_key),
			KEY field_value (field_key,value(40))
			) {$charset};"
		);
	}
}
