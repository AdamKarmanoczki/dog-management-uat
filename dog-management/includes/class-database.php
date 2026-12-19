<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles plugin database tables and schema versions.
 */
final class DMS_Database
{
    /**
     * Create or update plugin database tables.
     */
    public static function create_tables(): void
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();
        $prefix = $wpdb->prefix . 'dms_';

        // Dogs table.
        $sql_dogs = "CREATE TABLE {$prefix}dogs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            owner_user_id BIGINT UNSIGNED NOT NULL,
            name VARCHAR(100) NOT NULL,
            breed VARCHAR(100) DEFAULT NULL,
            sex VARCHAR(20) DEFAULT NULL,
            birth_date DATE DEFAULT NULL,
            emergency_phone VARCHAR(30) DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY owner_user_id (owner_user_id)
        ) $charset_collate;";

        // Services table.
        $sql_services = "CREATE TABLE {$prefix}services (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            service_type VARCHAR(30) NOT NULL,
            pricing_unit VARCHAR(20) NOT NULL,
            base_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY service_type (service_type)
        ) $charset_collate;";

        // Bookings table.
        $sql_bookings = "CREATE TABLE {$prefix}bookings (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            customer_user_id BIGINT UNSIGNED NOT NULL,
            service_id BIGINT UNSIGNED NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'confirmed',
            total_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            customer_note TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY customer_user_id (customer_user_id),
            KEY service_id (service_id),
            KEY booking_dates (start_date, end_date),
            KEY status (status)
        ) $charset_collate;";

        // Booking dogs table.
        $sql_booking_dogs = "CREATE TABLE {$prefix}booking_dogs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            booking_id BIGINT UNSIGNED NOT NULL,
            dog_id BIGINT UNSIGNED NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            quantity INT UNSIGNED NOT NULL DEFAULT 1,
            line_total DECIMAL(10,2) NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'confirmed',
            PRIMARY KEY  (id),
            KEY booking_id (booking_id),
            KEY dog_id (dog_id)
        ) $charset_collate;";

        // Capacity overrides table.
        $sql_capacity_overrides = "CREATE TABLE {$prefix}capacity_overrides (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            start_date DATE NOT NULL,
            end_date DATE DEFAULT NULL,
            capacity INT UNSIGNED NOT NULL,
            reason VARCHAR(255) DEFAULT NULL,
            created_by BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY override_dates (start_date, end_date)
        ) $charset_collate;";

        // Capacity locks table.
        $sql_capacity_locks = "CREATE TABLE {$prefix}capacity_locks (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            lock_date DATE NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY lock_date (lock_date)
        ) $charset_collate;";

        // Create or update all tables.
        dbDelta($sql_dogs);
        dbDelta($sql_services);
        dbDelta($sql_bookings);
        dbDelta($sql_booking_dogs);
        dbDelta($sql_capacity_overrides);
        dbDelta($sql_capacity_locks);

        // Save the current database schema version.
        update_option('dms_db_version', DMS_DB_VERSION);
    }

    /**
     * Check whether the database schema needs an update.
     */
    public static function maybe_update(): void
    {
        $installed_version = get_option('dms_db_version', '0.0.0');

        if (version_compare($installed_version, DMS_DB_VERSION, '<')) {
            self::create_tables();
        }
    }
}
