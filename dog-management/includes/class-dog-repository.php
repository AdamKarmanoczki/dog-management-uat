<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles database operations for dog profiles.
 */
final class DMS_Dog_Repository
{
    /**
     * Get all dogs belonging to a specific WordPress user.
     */
    public static function get_all_for_owner(int $owner_user_id): array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'dms_dogs';

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE owner_user_id = %d ORDER BY name ASC",
                $owner_user_id
            ),
            ARRAY_A
        ) ?: array();
    }

    /**
     * Get one dog, but only if it belongs to the specified user.
     */
    public static function get_for_owner(int $dog_id, int $owner_user_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'dms_dogs';

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table}
                WHERE id = %d AND owner_user_id = %d",
                $dog_id,
                $owner_user_id
            ),
            ARRAY_A
        );
    }

    /**
     * Create a dog profile.
     */
    public static function create_for_owner(int $owner_user_id, array $data)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'dms_dogs';

        $name = sanitize_text_field($data['name'] ?? '');

        if ($name === '') {
            return new WP_Error(
                'dms_missing_dog_name',
                'A kutya neve kötelező.'
            );
        }

        $sex = sanitize_text_field($data['sex'] ?? '');

        if (!in_array($sex, array('', 'male', 'female', 'unknown'), true)) {
            return new WP_Error(
                'dms_invalid_dog_sex',
                'Érvénytelen nem érték.'
            );
        }

        $birth_date = self::validate_birth_date($data['birth_date'] ?? '');

        if (is_wp_error($birth_date)) {
            return $birth_date;
        }

        $now = current_time('mysql');

        $result = $wpdb->insert(
            $table,
            array(
                'owner_user_id' => $owner_user_id,
                'name'           => $name,
                'breed'          => sanitize_text_field($data['breed'] ?? ''),
                'sex'            => $sex,
                'birth_date'     => $birth_date,
                'emergency_phone'=> sanitize_text_field($data['emergency_phone'] ?? ''),
                'notes'          => sanitize_textarea_field($data['notes'] ?? ''),
                'created_at'     => $now,
            ),
            array(
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
            )
        );

        if ($result === false) {
            return new WP_Error(
                'dms_dog_create_failed',
                'A kutya mentése nem sikerült.'
            );
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * Update a dog profile belonging to the specified user.
     */
    public static function update_for_owner(
        int $dog_id,
        int $owner_user_id,
        array $data
    ) {
        global $wpdb;

        $table = $wpdb->prefix . 'dms_dogs';

        // Verify ownership before updating.
        $existing_dog = self::get_for_owner($dog_id, $owner_user_id);

        if (!$existing_dog) {
            return new WP_Error(
                'dms_dog_not_found',
                'A kutya nem található, vagy nincs jogosultságod hozzá.'
            );
        }

        $name = sanitize_text_field($data['name'] ?? '');

        if ($name === '') {
            return new WP_Error(
                'dms_missing_dog_name',
                'A kutya neve kötelező.'
            );
        }

        $sex = sanitize_text_field($data['sex'] ?? '');

        if (!in_array($sex, array('', 'male', 'female', 'unknown'), true)) {
            return new WP_Error(
                'dms_invalid_dog_sex',
                'Érvénytelen nem érték.'
            );
        }

        $birth_date = self::validate_birth_date($data['birth_date'] ?? '');

        if (is_wp_error($birth_date)) {
            return $birth_date;
        }

        $result = $wpdb->update(
            $table,
            array(
                'name'            => $name,
                'breed'           => sanitize_text_field($data['breed'] ?? ''),
                'sex'             => $sex,
                'birth_date'      => $birth_date,
                'emergency_phone' => sanitize_text_field($data['emergency_phone'] ?? ''),
                'notes'           => sanitize_textarea_field($data['notes'] ?? ''),
                'updated_at'      => current_time('mysql'),
            ),
            array(
                'id'             => $dog_id,
                'owner_user_id'  => $owner_user_id,
            ),
            array(
                '%s', '%s', '%s', '%s', '%s', '%s', '%s',
            ),
            array('%d', '%d')
        );

        if ($result === false) {
            return new WP_Error(
                'dms_dog_update_failed',
                'A kutya adatainak módosítása nem sikerült.'
            );
        }

        return true;
    }

    /**
     * Delete a dog only if it has no booking history.
     */
    public static function delete_for_owner(int $dog_id, int $owner_user_id)
    {
        global $wpdb;

        $dogs_table = $wpdb->prefix . 'dms_dogs';
        $booking_dogs_table = $wpdb->prefix . 'dms_booking_dogs';

        // Verify ownership.
        $existing_dog = self::get_for_owner($dog_id, $owner_user_id);

        if (!$existing_dog) {
            return new WP_Error(
                'dms_dog_not_found',
                'A kutya nem található, vagy nincs jogosultságod hozzá.'
            );
        }

        // Preserve dogs that have booking history.
        $has_bookings = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$booking_dogs_table}
                WHERE dog_id = %d LIMIT 1",
                $dog_id
            )
        );

        if ($has_bookings) {
            return new WP_Error(
                'dms_dog_has_bookings',
                'A kutya korábbi foglalásokhoz kapcsolódik, ezért nem törölhető.'
            );
        }

        $result = $wpdb->delete(
            $dogs_table,
            array(
                'id'            => $dog_id,
                'owner_user_id' => $owner_user_id,
            ),
            array('%d', '%d')
        );

        if ($result !== 1) {
            return new WP_Error(
                'dms_dog_delete_failed',
                'A kutya törlése nem sikerült.'
            );
        }

        return true;
    }

    /**
     * Validate an optional birth date.
     */
    private static function validate_birth_date($date)
    {
        $date = sanitize_text_field($date);

        if ($date === '') {
            return null;
        }

        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
            return new WP_Error(
                'dms_invalid_birth_date',
                'Érvénytelen születési dátum.'
            );
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];

        if (!checkdate($month, $day, $year)) {
            return new WP_Error(
                'dms_invalid_birth_date',
                'Érvénytelen születési dátum.'
            );
        }

        if ($date > current_time('Y-m-d')) {
            return new WP_Error(
                'dms_future_birth_date',
                'A születési dátum nem lehet jövőbeli.'
            );
        }

        return $date;
    }
}
