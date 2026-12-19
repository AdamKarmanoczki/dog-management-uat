<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles customer profile management.
 */
final class DMS_Profile_Manager
{
    /**
     * Register hooks.
     */
    public function run(): void
    {
        add_shortcode('dms_profile', array($this, 'render_profile'));

        add_action(
            'admin_post_dms_update_profile',
            array($this, 'handle_update_profile')
        );
    }

    /**
     * Render customer profile page.
     */
    public function render_profile(): string
    {
        if (!is_user_logged_in()) {
            return do_shortcode('[dms_auth]');
        }

        $user = wp_get_current_user();

        $phone = get_user_meta($user->ID, 'dms_phone', true);

        $status = isset($_GET['dms_profile_status'])
            ? sanitize_key(wp_unslash($_GET['dms_profile_status']))
            : '';

        ob_start();
        ?>

        <div class="dms-dog-manager dms-profile-manager">

            <h2>Ügyfélprofilom 🐾</h2>

            <?php if ($status === 'updated') : ?>
                <p>A profilod sikeresen frissült!</p>
            <?php elseif ($status === 'error') : ?>
                <p>Hiba történt a mentés során. Ellenőrizd az adatokat!</p>
            <?php endif; ?>

            <form
                method="post"
                action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
            >

                <input type="hidden" name="action" value="dms_update_profile">

                <?php wp_nonce_field('dms_update_profile', 'dms_nonce'); ?>

                <p>
                    <label for="dms-last-name">Vezetéknév *</label><br>
                    <input
                        type="text"
                        id="dms-last-name"
                        name="last_name"
                        maxlength="100"
                        value="<?php echo esc_attr($user->last_name); ?>"
                        required
                    >
                </p>

                <p>
                    <label for="dms-first-name">Keresztnév *</label><br>
                    <input
                        type="text"
                        id="dms-first-name"
                        name="first_name"
                        maxlength="100"
                        value="<?php echo esc_attr($user->first_name); ?>"
                        required
                    >
                </p>

                <p>
                    <label for="dms-profile-email">E-mail-cím *</label><br>
                    <input
                        type="email"
                        id="dms-profile-email"
                        name="email"
                        value="<?php echo esc_attr($user->user_email); ?>"
                        required
                    >
                </p>

                <p>
                    <label for="dms-profile-phone">Telefonszám *</label><br>
                    <input
                        type="tel"
                        id="dms-profile-phone"
                        name="phone"
                        maxlength="30"
                        value="<?php echo esc_attr($phone); ?>"
                        required
                    >
                </p>

                <p>
                    <label>Felhasználónév</label><br>
                    <input
                        type="text"
                        value="<?php echo esc_attr($user->user_login); ?>"
                        disabled
                    >
                    <small>A felhasználónév nem módosítható.</small>
                </p>

                <p>
                    <button type="submit">Profil mentése</button>
                </p>

            </form>

        </div>

        <?php

        return ob_get_clean();
    }

    /**
     * Handle profile update.
     */
    public function handle_update_profile(): void
    {
        if (!is_user_logged_in()) {
            wp_die('A művelethez be kell jelentkezned.');
        }

        check_admin_referer('dms_update_profile', 'dms_nonce');

        $user_id = get_current_user_id();

        $first_name = isset($_POST['first_name'])
            ? sanitize_text_field(wp_unslash($_POST['first_name']))
            : '';

        $last_name = isset($_POST['last_name'])
            ? sanitize_text_field(wp_unslash($_POST['last_name']))
            : '';

        $email = isset($_POST['email'])
            ? sanitize_email(wp_unslash($_POST['email']))
            : '';

        $phone = isset($_POST['phone'])
            ? sanitize_text_field(wp_unslash($_POST['phone']))
            : '';

        if (
            $first_name === ''
            || $last_name === ''
            || !is_email($email)
            || $phone === ''
        ) {
            $this->redirect_with_status('error');
        }

        // Check whether another user already uses this email.
        $existing_email_user = get_user_by('email', $email);

        if (
            $existing_email_user
            && (int) $existing_email_user->ID !== $user_id
        ) {
            $this->redirect_with_status('error');
        }

        $display_name = $first_name . ' ' . $last_name;

        $result = wp_update_user(array(
            'ID'           => $user_id,
            'first_name'   => $first_name,
            'last_name'    => $last_name,
            'display_name' => $display_name,
            'user_email'   => $email,
        ));

        if (is_wp_error($result)) {
            $this->redirect_with_status('error');
        }

        update_user_meta($user_id, 'dms_phone', $phone);

        $this->redirect_with_status('updated');
    }

    /**
     * Redirect back to profile page.
     */
    private function redirect_with_status(string $status): void
    {
        $redirect_url = wp_get_referer();

        if (!$redirect_url) {
            $redirect_url = home_url('/');
        }

        $redirect_url = remove_query_arg(
            'dms_profile_status',
            $redirect_url
        );

        $redirect_url = add_query_arg(
            'dms_profile_status',
            $status,
            $redirect_url
        );

        wp_safe_redirect($redirect_url);
        exit;
    }
}
