<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles customer registration, login and logout.
 */
final class DMS_Auth_Manager
{
    /**
     * Register hooks.
     */
    public function run(): void
    {
        add_shortcode('dms_auth', array($this, 'render_auth_page'));

        add_action('admin_post_nopriv_dms_register', array($this, 'handle_register'));
        add_action('admin_post_dms_register', array($this, 'handle_register'));

        add_action('admin_post_nopriv_dms_login', array($this, 'handle_login'));
        add_action('admin_post_dms_login', array($this, 'handle_login'));

        add_action('admin_post_dms_logout', array($this, 'handle_logout'));
    }

    /**
     * Render authentication page.
     */
    public function render_auth_page(): string
    {
        $status = isset($_GET['dms_auth_status'])
            ? sanitize_key(wp_unslash($_GET['dms_auth_status']))
            : '';

        ob_start();
        ?>

        <div class="dms-dog-manager dms-auth-manager">

            <?php if (is_user_logged_in()) : ?>

                <h2>Szia, <?php echo esc_html(wp_get_current_user()->display_name); ?>! 🐾</h2>

                <p>Már be vagy jelentkezve.</p>

                <p>
                    <a href="<?php echo esc_url(home_url('/kutyaim/')); ?>">
                        Saját kutyáim megtekintése
                    </a>
                </p>

                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="dms_logout">
                    <?php wp_nonce_field('dms_logout', 'dms_nonce'); ?>

                    <button type="submit">Kijelentkezés</button>
                </form>

            <?php else : ?>

                <h2>Üdvözlünk! 🐶</h2>

                <?php if ($status === 'registered') : ?>
                    <p>Sikeres regisztráció! Üdvözlünk a rendszerben!</p>
                <?php elseif ($status === 'logged_out') : ?>
                    <p>Sikeresen kijelentkeztél. Várunk vissza!</p>
                <?php elseif ($status === 'login_error') : ?>
                    <p>Sikeres bejelentkezés!</p>
                <?php elseif ($status === 'logged_out') : ?>
                    <p>Sikeresen kijelentkeztél. Várunk vissza!</p>
                <?php elseif ($status === 'login_error') : ?>
                    <p>A regisztráció nem sikerült. Ellenőrizd a megadott adatokat!</p>
                <?php endif; ?>

                <h3>Bejelentkezés</h3>

                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

                    <input type="hidden" name="action" value="dms_login">

                    <?php wp_nonce_field('dms_login', 'dms_nonce'); ?>

                    <p>
                        <label for="dms-login">Felhasználónév vagy e-mail-cím</label><br>
                        <input
                            type="text"
                            id="dms-login"
                            name="login"
                            autocomplete="username"
                            required
                        >
                    </p>

                    <p>
                        <label for="dms-login-password">Jelszó</label><br>
                        <input
                            type="password"
                            id="dms-login-password"
                            name="password"
                            autocomplete="current-password"
                            required
                        >
                    </p>

                    <button type="submit">Bejelentkezés</button>

                </form>

                <hr>

                <h3>Új fiók létrehozása</h3>

                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

                    <input type="hidden" name="action" value="dms_register">

                    <?php wp_nonce_field('dms_register', 'dms_nonce'); ?>

                    <p>
                        <label for="dms-register-username">Felhasználónév</label><br>
                        <input
                            type="text"
                            id="dms-register-username"
                            name="username"
                            autocomplete="username"
                            maxlength="60"
                            required
                        >
                    </p>

                    <p>
                        <label for="dms-register-email">E-mail-cím</label><br>
                        <input
                            type="email"
                            id="dms-register-email"
                            name="email"
                            autocomplete="email"
                            required
                        >
                    </p>

                    <p>
                        <label for="dms-register-password">Jelszó</label><br>
                        <input
                            type="password"
                            id="dms-register-password"
                            name="password"
                            autocomplete="new-password"
                            minlength="12"
                            required
                        >
                        <small>Legalább 12 karakter.</small>
                    </p>

                    <p>
                        <label for="dms-register-password-confirm">Jelszó megerősítése</label><br>
                        <input
                            type="password"
                            id="dms-register-password-confirm"
                            name="password_confirm"
                            autocomplete="new-password"
                            minlength="12"
                            required
                        >
                    </p>

                    <button type="submit">Regisztráció</button>

                </form>

            <?php endif; ?>

        </div>

        <?php

        return ob_get_clean();
    }

    /**
     * Handle customer registration.
     */
    public function handle_register(): void
    {
        check_admin_referer('dms_register', 'dms_nonce');

        if (is_user_logged_in()) {
            wp_die('Már be vagy jelentkezve.');
        }

        $username = isset($_POST['username'])
            ? sanitize_user(wp_unslash($_POST['username']))
            : '';

        $email = isset($_POST['email'])
            ? sanitize_email(wp_unslash($_POST['email']))
            : '';

        $password = isset($_POST['password']) && is_string($_POST['password'])
            ? wp_unslash($_POST['password'])
            : '';

        $password_confirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm'])
            ? wp_unslash($_POST['password_confirm'])
            : '';

        if (
            $username === ''
            || !validate_username($username)
            || username_exists($username)
            || !is_email($email)
            || email_exists($email)
            || strlen($password) < 12
            || $password !== $password_confirm
        ) {
            $this->redirect_with_status('register_error');
        }

        $user_id = wp_insert_user(array(
            'user_login' => $username,
            'user_email' => $email,
            'user_pass'  => $password,
            'role'       => 'subscriber',
        ));

        if (is_wp_error($user_id)) {
            $this->redirect_with_status('register_error');
        }

        // Automatically log in the newly registered customer.
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true);

        $this->redirect_with_status('registered');
    }

    /**
     * Handle customer login.
     */
    public function handle_login(): void
    {
        check_admin_referer('dms_login', 'dms_nonce');

        if (is_user_logged_in()) {
            $this->redirect_with_status('login_error');
        }

        $login = isset($_POST['login'])
            ? sanitize_text_field(wp_unslash($_POST['login']))
            : '';

        $password = isset($_POST['password']) && is_string($_POST['password'])
            ? wp_unslash($_POST['password'])
            : '';

        $user = wp_signon(array(
            'user_login'    => $login,
            'user_password' => $password,
            'remember'      => true,
        ), is_ssl());

        if (is_wp_error($user)) {
            $this->redirect_with_status('login_error');
        }

        $this->redirect_with_status('logged_in');
    }

    /**
     * Handle logout.
     */
    public function handle_logout(): void
    {
        check_admin_referer('dms_logout', 'dms_nonce');

        wp_logout();

        $this->redirect_with_status('logged_out');
    }

    
    /**
     * Redirect to the customer portal.
     */
    private function redirect_with_status(string $status): void
    {
        // The customer portal is configured as the static homepage.
        $redirect_url = home_url('/');

        $redirect_url = add_query_arg(
            'dms_auth_status',
            $status,
            $redirect_url
        );

        wp_safe_redirect($redirect_url);
        exit;
    }

}
