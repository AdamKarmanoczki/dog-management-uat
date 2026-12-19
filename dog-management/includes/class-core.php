<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main plugin core.
 */
final class DMS_Core
{
    /**
     * Register plugin functionality.
     */
    public function run(): void
    {
        // Check and update database schema if necessary.
        add_action('init', array($this, 'check_database_version'));

        // Load translations.
        add_action('init', array($this, 'load_textdomain'));
    }

    /**
     * Check the installed database schema version.
     */
    public function check_database_version(): void
    {
        DMS_Database::maybe_update();
    }

    /**
     * Load plugin translations.
     */
    public function load_textdomain(): void
    {
        load_plugin_textdomain(
            'dog-management',
            false,
            dirname(plugin_basename(DMS_PLUGIN_FILE)) . '/languages'
        );
    }
}
