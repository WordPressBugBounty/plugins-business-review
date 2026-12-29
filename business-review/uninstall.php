<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Runs when Business Reviews is deleted from the Plugins screen.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Nothing is deleted unless an administrator turned on "Delete data on uninstall"
// (Business Reviews → Help & Demos → Settings).
$business_review_options = get_option( 'business_review_options', [] );
if ( ! is_array( $business_review_options ) || empty( $business_review_options['delete_data_on_uninstall'] ) ) {
	return;
}

// Business Reviews Pro uses the same reviews and settings. While it is installed, active or not,
// everything stays. Pro shares this plugin's text domain, so a renamed Pro folder is found too.
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
foreach ( get_plugins() as $business_review_file => $business_review_data ) {
	if ( WP_UNINSTALL_PLUGIN !== $business_review_file && 'business-review' === ( $business_review_data['TextDomain'] ?? '' ) ) {
		return;
	}
}

// The saved reviews (the `grbb` post type), in every status, with their meta and revisions.
$business_review_ids = get_posts( [
	'post_type'        => 'grbb',
	'posts_per_page'   => -1,
	'fields'           => 'ids',
	'post_status'      => array_keys( get_post_stati() ),
	'suppress_filters' => false,
] );
foreach ( $business_review_ids as $business_review_id ) {
	wp_delete_post( $business_review_id, true );
}

// The API keys and Facebook connection, error messages, and this setting.
delete_option( 'grbb_apis' );
delete_option( 'business_review_api_errors' );
delete_option( 'business_review_options' );

// Cached reviews, under the current names and the ones 1.0.23 used.
foreach ( [ 'business_review_yelp_reviews', 'business_review_google_reviews', 'business_review_fb_reviews', 'grbb_yelp_reviews', 'grbb_google_reviews', 'grbb_fb_reviews', 'business_review_facebook_failed', 'business_review_google_failed', 'business_review_yelp_failed' ] as $business_review_transient ) {
	delete_transient( $business_review_transient );
}

// Left by earlier versions: their error list, flags, the usage-data opt-in and the Black Friday banner.
foreach ( [ 'grbb_api_errors', 'grbb_is_premium', 'grbb_delete_data_on_uninstall', 'business-review-opt_in', 'business-review-marketing-allowed', 'business-review-redirect' ] as $business_review_option ) {
	delete_option( $business_review_option );
}
delete_metadata( 'user', 0, 'grbb_bfcm_2026_dismissed', '', true );

// The opt-in list is shared with other plugins: only this plugin's entries are removed from it.
$business_review_accounts = get_option( 'fs_lite_accounts' );
if ( is_array( $business_review_accounts ) ) {
	foreach ( $business_review_accounts as $business_review_type => $business_review_entries ) {
		if ( is_array( $business_review_entries ) ) {
			unset( $business_review_accounts[ $business_review_type ]['business-review'] );
		}
	}
	update_option( 'fs_lite_accounts', $business_review_accounts, false );
}
