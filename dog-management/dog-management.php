<?php
/**
 * Plugin Name: Dog Management System
 * Description: Custom dog boarding and daycare management system.
 * Version: 1.0.0
 * Author: Dog Management System
 * Requires PHP: 8.2
 * Text Domain: dog-management
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants.
define( 'DMS_VERSION', '1.0.0' );
define( 'DMS_DB_VERSION', '1.0.0');
define( 'DMS_PLUGIN_FILE', __FILE__ );
define( 'DMS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DMS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Load core classes.
require_once DMS_PLUGIN_DIR . 'includes/class-database.php';
require_once DMS_PLUGIN_DIR . 'includes/class-dog-repository.php';
require_once DMS_PLUGIN_DIR . 'includes/class-activator.php';
require_once DMS_PLUGIN_DIR . 'includes/class-deactivator.php';
require_once DMS_PLUGIN_DIR . 'includes/class-core.php';

// Load frontend classes.
require_once DMS_PLUGIN_DIR . 'public/class-dog-manager.php';
require_once DMS_PLUGIN_DIR . 'public/class-auth-manager.php';
require_once DMS_PLUGIN_DIR . 'public/class-profile-manager.php';
require_once DMS_PLUGIN_DIR . 'public/class-dashboard.php';

// Register activation and deactivation hooks.
register_activation_hook(
    __FILE__,
    array( 'DMS_Activator', 'activate' )
);

register_deactivation_hook(
    __FILE__,
    array( 'DMS_Deactivator', 'deactivate' )
);

function dms_initialize(): void {
    $core = new DMS_Core();
    $core->run();

    $dog_manager = new DMS_Dog_Manager();
    $dog_manager->run();

    $auth_manager = new DMS_Auth_Manager();
    $auth_manager->run();

    $profile_manager = new DMS_Profile_Manager();
    $profile_manager->run();

    $dashboard = new DMS_Dashboard();
    $dashboard->run();
}

add_action( 'plugins_loaded', 'dms_initialize' );
