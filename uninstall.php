<?php
/**
 * Removes the plugin's data when it is deleted.
 *
 * @package Clean_BO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	$clean_bo_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $clean_bo_site_ids as $clean_bo_site_id ) {
		delete_blog_option( $clean_bo_site_id, 'clean_bo_hidden_menus' );
	}
} else {
	delete_option( 'clean_bo_hidden_menus' );
}
