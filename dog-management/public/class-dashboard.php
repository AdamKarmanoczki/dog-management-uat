<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles the customer dashboard.
 */
final class DMS_Dashboard
{
    /**
     * Register dashboard shortcode.
     */
    public function run(): void
    {
        add_shortcode('dms_dashboard', array($this, 'render_dashboard'));
    }

    /**
     * Render customer dashboard.
     */
    public function render_dashboard(): string
    {
        if (!is_user_logged_in()) {
        return do_shortcode('[dms_auth]');
    }

        $user = wp_get_current_user();

        $last_name = $user->last_name ?: $user->display_name;

        $section = isset($_GET['dms_section'])
            ? sanitize_key(wp_unslash($_GET['dms_section']))
            : 'home';

        $allowed_sections = array(
            'home',
            'dogs',
            'profile',
            'bookings',
            'new-booking',
        );

        if (!in_array($section, $allowed_sections, true)) {
            $section = 'home';
        }

        $dashboard_url = get_permalink();

        if (!$dashboard_url) {
            $dashboard_url = home_url('/');
        }

        $sections = array(
            'home' => 'Áttekintés',
            'dogs' => 'Kutyáim',
            'profile' => 'Profilom',
            'bookings' => 'Foglalásaim',
            'new-booking' => 'Új foglalás',
        );

        ob_start();
        ?>

        <div class="dms-dog-manager dms-dashboard">

            <header class="dms-dashboard-header">
                <p>🐾 DOG MANAGEMENT SYSTEM</p>
                <h2>Szia, <?php echo esc_html($last_name); ?>!</h2>
                <p>Örülünk, hogy újra itt vagy!</p>
            </header>

            <nav class="dms-dashboard-nav" aria-label="Ügyfélportál navigáció">

                <?php foreach ($sections as $key => $label) : ?>

                    <a
                        href="<?php echo esc_url(
                            add_query_arg('dms_section', $key, $dashboard_url)
                        ); ?>"
                        class="<?php echo $section === $key ? 'active' : ''; ?>"
                    >
                        <?php echo esc_html($label); ?>
                    </a>

                <?php endforeach; ?>

            </nav>

            <main class="dms-dashboard-content">

                <?php if ($section === 'home') : ?>

                    <h3>Ügyfélportálod</h3>

                    <p>
                        Itt kezelheted a kutyáid adatait és a saját
                        ügyfélprofilodat.
                    </p>

                    <div class="dms-dashboard-cards">

                        <a href="<?php echo esc_url(
                            add_query_arg('dms_section', 'dogs', $dashboard_url)
                        ); ?>" class="dms-dashboard-card">

                            <span>🐶</span>
                            <strong>Kutyáim</strong>
                            <small>Kutyaprofilok megtekintése és kezelése</small>

                        </a>

                        <a href="<?php echo esc_url(
                            add_query_arg('dms_section', 'profile', $dashboard_url)
                        ); ?>" class="dms-dashboard-card">

                            <span>👤</span>
                            <strong>Profilom</strong>
                            <small>Személyes adatok módosítása</small>

                        </a>

                        <a href="<?php echo esc_url(
                            add_query_arg('dms_section', 'bookings', $dashboard_url)
                        ); ?>" class="dms-dashboard-card">

                            <span>📅</span>
                            <strong>Foglalásaim</strong>
                            <small>Korábbi és aktív foglalások</small>

                        </a>

                        <a href="<?php echo esc_url(
                            add_query_arg('dms_section', 'new-booking', $dashboard_url)
                        ); ?>" class="dms-dashboard-card">

                            <span>🐾</span>
                            <strong>Új foglalás</strong>
                            <small>Napközi vagy panzió foglalása</small>

                        </a>

                    </div>

                <?php elseif ($section === 'dogs') : ?>

                    <?php echo do_shortcode('[dms_dogs]'); ?>

                <?php elseif ($section === 'profile') : ?>

                    <?php echo do_shortcode('[dms_profile]'); ?>

                <?php elseif ($section === 'bookings') : ?>

                    <h3>Foglalásaim 📅</h3>
                    <p>A foglalási rendszer fejlesztés alatt áll.</p>

                <?php elseif ($section === 'new-booking') : ?>

                    <h3>Új foglalás 🐾</h3>
                    <p>Hamarosan itt tudsz napközi- vagy panziófoglalást leadni.</p>

                <?php endif; ?>

            </main>

        </div>

        <?php

        return ob_get_clean();
    }
}
