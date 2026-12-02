<?php
/**
 * Uninstall: removes the plugin's settings, cached jobs and scheduled tasks.
 *
 * Job listings imported into WP Job Manager are left in place: they are posts of the site now, and the site owner
 * decides whether to keep them (Job Listings > All Jobs can delete them).
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Cleans one site.
 */
function jehjl_uninstall_site() {
	global $wpdb;

	foreach ( array( 'jehjl_settings', 'jehjl_wpjm', 'jehjl_wpjm_log', 'jehjl_cache_gen', 'widget_jehjl_jobs' ) as $option ) {
		delete_option( $option );
	}

	// Transients cannot be deleted by prefix through the API; these are this plugin's own (jehjl_*).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_jehjl_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_jehjl_' ) . '%'
		)
	);

	wp_clear_scheduled_hook( 'jehjl_wpjm_import' );
	wp_unschedule_hook( 'jehjl_refresh' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $jehjl_site_id ) {
		switch_to_blog( $jehjl_site_id );
		jehjl_uninstall_site();
		restore_current_blog();
	}
} else {
	jehjl_uninstall_site();
}
