<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles the frontend dog management interface.
 */
final class DMS_Dog_Manager
{
    /**
     * Register hooks.
     */
    public function run(): void
    {
        add_shortcode('dms_dogs', array($this, 'render_dog_page'));

        add_action('admin_post_dms_create_dog', array($this, 'handle_create_dog'));
        add_action('admin_post_dms_update_dog', array($this, 'handle_update_dog'));
        add_action('admin_post_dms_delete_dog', array($this, 'handle_delete_dog'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    /**
 * Load frontend styles only on the dog management page.
 */
    public function enqueue_assets(): void
    {
        if (!is_singular()) {
        return;
    }

        $content = get_post_field(
        'post_content',
        get_queried_object_id()
    );

    $has_dms_shortcode =
        has_shortcode($content, 'dms_dogs')
        || has_shortcode($content, 'dms_dashboard');

    if (!$has_dms_shortcode) {
        return;
    }

        wp_enqueue_style(
            'dms-dogs',
            DMS_PLUGIN_URL . 'public/css/dms-dogs.css',
            array(),
            DMS_VERSION
    );
}

    /**
     * Render the dog management page.
     */
    public function render_dog_page(): string
    {
        if (!is_user_logged_in()) {
            return '<p>Kutyaprofilok kezeléséhez be kell jelentkezned.</p>';
        }

        $user_id = get_current_user_id();
        $dogs = DMS_Dog_Repository::get_all_for_owner($user_id);

        $status = isset($_GET['dms_status'])
            ? sanitize_key(wp_unslash($_GET['dms_status']))
            : '';

        ob_start();
        ?>

        <div class="dms-dog-manager">

            <h2>Saját kutyáim</h2>

            <?php if ($status === 'created') : ?>
                <p>A kutyaprofil sikeresen létrejött!</p>
            <?php elseif ($status === 'updated') : ?>
                <p>A kutyaprofil sikeresen módosult!</p>
            <?php elseif ($status === 'deleted') : ?>
                <p>A kutyaprofil sikeresen törölve lett!</p>
            <?php elseif ($status === 'error') : ?>
                <p>Hiba történt a művelet során. Ellenőrizd az adatokat!</p>
            <?php endif; ?>

            <?php if (empty($dogs)) : ?>

                <p>Még nem adtál hozzá kutyát.</p>

            <?php else : ?>

                <?php foreach ($dogs as $dog) : ?>

                    <div class="dms-dog-item">

                        <h3><?php echo esc_html($dog['name']); ?></h3>

                        <p>
                            <strong>Fajta:</strong>
                            <?php echo esc_html($dog['breed'] ?: 'Nincs megadva'); ?>
                        </p>

                        <p>
                            <strong>Nem:</strong>
                            <?php
                            $sex_labels = array(
                                'male' => 'Kan',
                                'female' => 'Szuka',
                                'unknown' => 'Nem ismert',
                            );

                            echo esc_html(
                                $sex_labels[$dog['sex']] ?? 'Nincs megadva'
                            );
                            ?>
                        </p>

                        <p>
                            <strong>Születési dátum:</strong>
                            <?php echo esc_html($dog['birth_date'] ?: 'Nincs megadva'); ?>
                        </p>

                        <p>
                            <strong>Vészhelyzeti telefonszám:</strong>
                            <?php echo esc_html($dog['emergency_phone'] ?: 'Nincs megadva'); ?>
                        </p>

                        <p>
                            <strong>Megjegyzések:</strong>
                            <?php echo esc_html($dog['notes'] ?: 'Nincs megadva'); ?>
                        </p>

                        <details>
                            <summary>Kutyaprofil szerkesztése</summary>

                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

                                <input type="hidden" name="action" value="dms_update_dog">

                                <input
                                    type="hidden"
                                    name="dog_id"
                                    value="<?php echo esc_attr($dog['id']); ?>"
                                >

                                <?php wp_nonce_field('dms_update_dog_' . $dog['id'], 'dms_nonce'); ?>

                                <p>
                                    <label>Név *</label><br>
                                    <input
                                        type="text"
                                        name="name"
                                        maxlength="100"
                                        value="<?php echo esc_attr($dog['name']); ?>"
                                        required
                                    >
                                </p>

                                <p>
                                    <label>Fajta</label><br>
                                    <input
                                        type="text"
                                        name="breed"
                                        maxlength="100"
                                        value="<?php echo esc_attr($dog['breed']); ?>"
                                    >
                                </p>

                                <p>
                                    <label>Nem</label><br>
                                    <select name="sex">
                                        <option value="" <?php selected($dog['sex'], ''); ?>>
                                            Nincs megadva
                                        </option>
                                        <option value="male" <?php selected($dog['sex'], 'male'); ?>>
                                            Kan
                                        </option>
                                        <option value="female" <?php selected($dog['sex'], 'female'); ?>>
                                            Szuka
                                        </option>
                                        <option value="unknown" <?php selected($dog['sex'], 'unknown'); ?>>
                                            Nem ismert
                                        </option>
                                    </select>
                                </p>

                                <p>
                                    <label>Születési dátum</label><br>
                                    <input
                                        type="date"
                                        name="birth_date"
                                        max="<?php echo esc_attr(current_time('Y-m-d')); ?>"
                                        value="<?php echo esc_attr($dog['birth_date']); ?>"
                                    >
                                </p>

                                <p>
                                    <label>Vészhelyzeti telefonszám</label><br>
                                    <input
                                        type="tel"
                                        name="emergency_phone"
                                        maxlength="30"
                                        value="<?php echo esc_attr($dog['emergency_phone']); ?>"
                                    >
                                </p>

                                <p>
                                    <label>Megjegyzések</label><br>
                                    <textarea name="notes" rows="4"><?php
                                        echo esc_textarea($dog['notes']);
                                    ?></textarea>
                                </p>

                                <button type="submit">Módosítás mentése</button>

                            </form>
                        </details>

                        <form
                            method="post"
                            action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                            onsubmit="return confirm('Biztosan törölni szeretnéd ezt a kutyaprofilt?');"
                        >

                            <input type="hidden" name="action" value="dms_delete_dog">

                            <input
                                type="hidden"
                                name="dog_id"
                                value="<?php echo esc_attr($dog['id']); ?>"
                            >

                            <?php wp_nonce_field('dms_delete_dog_' . $dog['id'], 'dms_nonce'); ?>

                            <button type="submit">Kutyaprofil törlése</button>

                        </form>

                        <hr>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

            <h3>Új kutya hozzáadása</h3>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

                <input type="hidden" name="action" value="dms_create_dog">

                <?php wp_nonce_field('dms_create_dog', 'dms_nonce'); ?>

                <p>
                    <label for="dms-dog-name">Kutya neve *</label><br>
                    <input type="text" id="dms-dog-name" name="name" maxlength="100" required>
                </p>

                <p>
                    <label for="dms-dog-breed">Fajta</label><br>
                    <input type="text" id="dms-dog-breed" name="breed" maxlength="100">
                </p>

                <p>
                    <label for="dms-dog-sex">Neme</label><br>
                    <select id="dms-dog-sex" name="sex">
                        <option value="">Nincs megadva</option>
                        <option value="male">Kan</option>
                        <option value="female">Szuka</option>
                        <option value="unknown">Nem ismert</option>
                    </select>
                </p>

                <p>
                    <label for="dms-dog-birth-date">Születési dátum</label><br>
                    <input
                        type="date"
                        id="dms-dog-birth-date"
                        name="birth_date"
                        max="<?php echo esc_attr(current_time('Y-m-d')); ?>"
                    >
                </p>

                <p>
                    <label for="dms-dog-phone">Vészhelyzeti telefonszám</label><br>
                    <input type="tel" id="dms-dog-phone" name="emergency_phone" maxlength="30">
                </p>

                <p>
                    <label for="dms-dog-notes">Megjegyzések</label><br>
                    <textarea id="dms-dog-notes" name="notes" rows="4"></textarea>
                </p>

                <p>
                    <button type="submit">Kutya hozzáadása</button>
                </p>

            </form>

        </div>

        <?php

        return ob_get_clean();
    }

    /**
     * Create a dog profile.
     */
    public function handle_create_dog(): void
    {
        if (!is_user_logged_in()) {
            wp_die('A művelethez be kell jelentkezned.');
        }

        check_admin_referer('dms_create_dog', 'dms_nonce');

        $result = DMS_Dog_Repository::create_for_owner(
            get_current_user_id(),
            wp_unslash($_POST)
        );

        $this->redirect_with_status(
            is_wp_error($result) ? 'error' : 'created'
        );
    }

    /**
     * Update a dog profile.
     */
    public function handle_update_dog(): void
    {
        if (!is_user_logged_in()) {
            wp_die('A művelethez be kell jelentkezned.');
        }

        $dog_id = isset($_POST['dog_id'])
            ? absint($_POST['dog_id'])
            : 0;

        if (!$dog_id) {
            $this->redirect_with_status('error');
        }

        check_admin_referer('dms_update_dog_' . $dog_id, 'dms_nonce');

        $result = DMS_Dog_Repository::update_for_owner(
            $dog_id,
            get_current_user_id(),
            wp_unslash($_POST)
        );

        $this->redirect_with_status(
            is_wp_error($result) ? 'error' : 'updated'
        );
    }

    /**
     * Delete a dog profile.
     */
    public function handle_delete_dog(): void
    {
        if (!is_user_logged_in()) {
            wp_die('A művelethez be kell jelentkezned.');
        }

        $dog_id = isset($_POST['dog_id'])
            ? absint($_POST['dog_id'])
            : 0;

        if (!$dog_id) {
            $this->redirect_with_status('error');
        }

        check_admin_referer('dms_delete_dog_' . $dog_id, 'dms_nonce');

        $result = DMS_Dog_Repository::delete_for_owner(
            $dog_id,
            get_current_user_id()
        );

        $this->redirect_with_status(
            is_wp_error($result) ? 'error' : 'deleted'
        );
    }

    /**
     * Redirect back to the dog management page.
     */
    private function redirect_with_status(string $status): void
    {
        $redirect_url = wp_get_referer();

        if (!$redirect_url) {
            $redirect_url = home_url('/');
        }

        $redirect_url = remove_query_arg('dms_status', $redirect_url);

        $redirect_url = add_query_arg(
            'dms_status',
            $status,
            $redirect_url
        );

        wp_safe_redirect($redirect_url);
        exit;
    }
}
