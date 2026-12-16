<?php
/**
 * Plugin Name: SNEGA
 * Description: Connect your WordPress website to the SNEGA AI website translation service.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Author: SNEGA
 * Author URI: https://www.snega.org/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: snega
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SNEGA_VERSION', '1.0.0' );
define( 'SNEGA_PLUGIN_FILE', __FILE__ );
define( 'SNEGA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SNEGA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

function snega_activate() {
    add_option(
        'snega_settings',
        array(
            'enabled' => 0,
            'consent' => 0,
        )
    );
}

register_activation_hook(
    __FILE__,
    'snega_activate'
);

// SNEGA CACHE INVALIDATION V2.
require_once SNEGA_PLUGIN_DIR .
    'includes/class-snega-cache.php';

Snega_Cache::init();

if ( is_admin() ) {

    require_once SNEGA_PLUGIN_DIR .
        'includes/class-snega-admin.php';

    Snega_Admin::init();

} else {

    require_once SNEGA_PLUGIN_DIR .
        'includes/class-snega-frontend.php';

    Snega_Frontend::init();
}
