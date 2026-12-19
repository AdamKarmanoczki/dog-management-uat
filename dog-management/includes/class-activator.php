<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles plugin activation.
 */
final class DMS_Activator {

    /**
     * Run activation tasks.
     */
    public static function activate(): void {

        // Create plugin database tables.
        DMS_Database::create_tables();

        // Store the installed plugin version.
        add_option( 'dms_version', DMS_VERSION );

    }
}
