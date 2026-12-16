<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Snega_Frontend {

    public static function init() {
        add_action(
            'wp_enqueue_scripts',
            array( __CLASS__, 'enqueue_translation' )
        );
    }

    public static function enqueue_translation() {

        $settings = get_option(
            'snega_settings',
            array()
        );

        // SNEGA WORDPRESS PRIVACY V1.
        if (
            ! is_array( $settings ) ||
            ! in_array(
                $settings['enabled'] ?? 0,
                array( 1, '1' ),
                true
            ) ||
            ! in_array(
                $settings['consent'] ?? 0,
                array( 1, '1' ),
                true
            )
        ) {
            return;
        }

        if (
            is_admin() ||
            wp_doing_ajax() ||
            wp_doing_cron() ||
            ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
            is_embed() ||
            is_customize_preview() ||
            is_user_logged_in() ||
            is_preview() ||
            is_feed() ||
            is_404() ||
            is_search() ||
            post_password_required() ||
            is_privacy_policy()
        ) {
            return;
        }

        if (
            function_exists( 'is_cart' ) &&
            is_cart()
        ) {
            return;
        }

        if (
            function_exists( 'is_checkout' ) &&
            is_checkout()
        ) {
            return;
        }

        if (
            function_exists( 'is_account_page' ) &&
            is_account_page()
        ) {
            return;
        }

        wp_enqueue_script(
            'snega-translation',
            'https://cdn.snega.org/translation.js',
            array(),
            '1.03',
            true
        );
    }
}
