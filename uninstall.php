<?php
/**
 * Runs when the plugin is deleted.
 *
 * Emails and settings are kept unless "Delete all data on uninstall" is switched on in Settings.
 *
 * @package WPSmarto\Email
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$smarto_email_settings = get_option( 'smarto_email_settings', array() );
if ( ! is_array( $smarto_email_settings ) || empty( $smarto_email_settings['delete_on_uninstall'] ) ) {
	return;
}

$smarto_email_ids = get_posts(
	array(
		'post_type'      => 'smarto_email',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $smarto_email_ids as $smarto_email_id ) {
	wp_delete_post( $smarto_email_id, true );
}

delete_option( 'smarto_email_settings' );
delete_option( 'smarto_email_db_version' );
delete_option( 'smarto_email_brand' );
delete_option( 'smarto_email_site_emails' );
delete_option( 'smarto_email_saved' );
delete_option( 'smarto_email_wc_emails' );
delete_option( 'smarto_email_fields' );
delete_transient( 'smarto_email_failure_alert' );
delete_transient( 'smarto_email_campaign_lock' );
wp_clear_scheduled_hook( 'smarto_email_prune_log' );
wp_clear_scheduled_hook( 'smarto_email_campaign_tick' );

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removing the plugin's own table on uninstall.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'smarto_email_log' ) );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removing the plugin's own table on uninstall.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'smarto_email_links' ) );
foreach ( array( 'subscribers', 'lists', 'list_subscribers', 'campaigns', 'queue', 'segments', 'subscriber_fields', 'totals', 'untracked' ) as $smarto_email_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removing the plugin's own tables on uninstall.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'smarto_email_' . $smarto_email_table ) );
}

foreach ( wp_roles()->role_objects as $smarto_email_role ) {
	$smarto_email_role->remove_cap( 'smarto_email_manage' );
}
