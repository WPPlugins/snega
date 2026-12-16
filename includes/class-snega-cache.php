<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Snega_Cache {

    public static function init() {

        add_action(
            'update_option_snega_settings',
            array( __CLASS__, 'settings_updated' ),
            10,
            2
        );

        register_activation_hook(
            SNEGA_PLUGIN_FILE,
            array( __CLASS__, 'purge' )
        );

        register_deactivation_hook(
            SNEGA_PLUGIN_FILE,
            array( __CLASS__, 'purge' )
        );
    }

    private static function normalize( $settings ) {

        if ( ! is_array( $settings ) ) {
            $settings = array();
        }

        return array(
            'enabled' => in_array(
                $settings['enabled'] ?? 0,
                array( 1, '1' ),
                true
            ),
            'consent' => in_array(
                $settings['consent'] ?? 0,
                array( 1, '1' ),
                true
            ),
        );
    }

    public static function settings_updated(
        $old_value,
        $new_value
    ) {

        if (
            self::normalize( $old_value ) ===
            self::normalize( $new_value )
        ) {
            return;
        }

        self::purge();
    }

    public static function purge() {

        if ( function_exists( 'wp_cache_clear_cache' ) ) {

            $blog_id = is_multisite()
                ? get_current_blog_id()
                : 0;

            wp_cache_clear_cache( $blog_id );
        }

        if (
            ! is_multisite() &&
            function_exists( 'wpfc_clear_all_cache' )
        ) {
            wpfc_clear_all_cache();
        }

        if (
            ! is_multisite() &&
            function_exists( 'w3tc_flush_posts' )
        ) {
            w3tc_flush_posts();
        }

    }
}
