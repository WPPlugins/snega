<?php
/**
 * Remove local SNEGA plugin data on uninstall.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

if ( is_multisite() ) {

    $snega_offset = 0;
    $snega_limit  = 100;

    do {

        $snega_site_ids = get_sites(
            array(
                'fields' => 'ids',
                'number' => $snega_limit,
                'offset' => $snega_offset,
                'orderby' => 'id',
                'order' => 'ASC',
            )
        );

        foreach ( $snega_site_ids as $snega_site_id ) {

            switch_to_blog( (int) $snega_site_id );

            try {

                delete_option( 'snega_settings' );
                delete_option( 'snega_domain_status' );

            } finally {

                restore_current_blog();

            }
        }

        $snega_offset += $snega_limit;

    } while ( count( $snega_site_ids ) === $snega_limit );

} else {

    delete_option( 'snega_settings' );
    delete_option( 'snega_domain_status' );

}
