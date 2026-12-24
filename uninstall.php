<?php
/**
 * Deleting the plugin removes what it stored on this site: its settings, the
 * API key, its copies of the jobs and the jobs written here. Jobs on Jobiba
 * are NOT closed by this: close them first, here or in the Jobiba account.
 *
 * @package Jobiba_Careers
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'jobiba_careers_api_key', 'jobiba_careers_settings', 'jobiba_careers_site_id', 'jobiba_careers_generation' ) as $jobiba_careers_option ) {
	delete_option( $jobiba_careers_option );
}
foreach ( array( 'jobiba_careers_list', 'jobiba_careers_list_keep', 'jobiba_careers_list_wait', 'jobiba_careers_states_read' ) as $jobiba_careers_transient ) {
	delete_transient( $jobiba_careers_transient );
}

// The jobs written here, a slice at a time (bounded: a post that cannot be deleted never loops for ever).
$jobiba_careers_rounds = 0;
do {
	$jobiba_careers_ids = get_posts(
		array(
			'post_type'      => 'jobiba_job',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'auto-draft', 'inherit' ),
			'posts_per_page' => 100,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	foreach ( $jobiba_careers_ids as $jobiba_careers_id ) {
		wp_delete_post( (int) $jobiba_careers_id, true );
	}
	++$jobiba_careers_rounds;
} while ( $jobiba_careers_ids && $jobiba_careers_rounds < 50 );
