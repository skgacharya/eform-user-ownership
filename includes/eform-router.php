<?php
if (!defined('ABSPATH')) exit;
/* =========================================
   Add Rewrite Rule
========================================= */
add_action(
    'init',
    'eform_add_public_form_rewrite'
);
function eform_add_public_form_rewrite()
{
    add_rewrite_rule(
        eform_get_public_form_route_pattern(),
        'index.php?eform_form_slug=$matches[1]&eform_form_id=$matches[2]',
        'top'
    );
}
/* =========================================
   Register Query Variable
========================================= */
add_filter(
    'query_vars',
    'eform_register_query_vars'
);
function eform_register_query_vars($vars)
{
    $vars[] = 'eform_form_slug';
    $vars[] = 'eform_form_id';
    return $vars;
}
function eform_get_public_form_url_base()
{
    return apply_filters('eform_public_form_url_base', 'secure-form');
}

function eform_flush_rewrite_rules_on_settings_change($old_value, $value)
{
    flush_rewrite_rules();
}

add_action(
    'update_option_eform_restriction_settings',
    'eform_flush_rewrite_rules_on_settings_change',
    10,
    2
);

add_action(
    'switch_theme',
    'flush_rewrite_rules'
);

function eform_get_public_form_route_pattern()
{
    $base = preg_quote(eform_get_public_form_url_base(), '#');
    return '^' . $base . '/([^/]+)/(\d+)/?$';
}

function eform_build_public_form_route($form_slug, $form_id)
{
    $form_slug = sanitize_title($form_slug);
    $form_id = absint($form_id);
    if (!$form_slug || !$form_id) {
        return '';
    }

    $route = site_url(
        '/' .
            eform_get_public_form_url_base() .
            '/' .
            $form_slug .
            '/' .
            $form_id .
            '/'
    );
    return apply_filters('eform_public_form_route', $route, $form_slug, $form_id);
}
function eform_should_protect_public_form_urls()
{
    if (eform_user_is_admin()) {
        return false;
    }

    $settings = get_option('eform_restriction_settings', array());
    if (isset($settings['protect_public_form_urls'])) {
        $enabled = !empty($settings['protect_public_form_urls']);
        return apply_filters(
            'eform_should_protect_public_form_urls',
            $enabled
        );
    }

    return apply_filters('eform_should_protect_public_form_urls', true);
}

function eform_get_public_form_url($form_id, $form_slug = '')
{
    $form_id = absint($form_id);
    $form_slug = sanitize_title($form_slug);
    if (!$form_id || !$form_slug) {
        return '';
    }

    $url = site_url(
        '/' .
            eform_get_public_form_url_base() .
            '/' .
            $form_slug .
            '/' .
            $form_id .
            '/'
    );

    return apply_filters(
        'eform_public_form_url',
        $url,
        $form_id,
        $form_slug
    );
}

function eform_render_public_form_page($form_id, $form_slug = '')
{
    $form_id = absint($form_id);
    if (!$form_id) {
        wp_die('Form not found');
    }

    global $wpdb;
    status_header(200);
    nocache_headers();

    $shortcode = do_shortcode('[ipt_fsqm_form id="' . $form_id . '"]');
    $css_url = plugin_dir_url(__FILE__) . '../assets/css/eform-public.css';
    $route_label = '/' . eform_get_public_form_url_base() . '/' . sanitize_title($form_slug) . '/' . $form_id . '/';
    ?>
    <!doctype html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo('charset'); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="<?php echo esc_url($css_url); ?>">
        <?php wp_head(); ?>
    </head>
    <body <?php body_class('eform-public-page eform-public-form-page'); ?>>
        <main class="eform-public-shell">
            <div class="eform-public-card">
                <div class="eform-public-badge">Secure Access</div>
                <h1>Form loaded securely</h1>
                <p class="eform-public-subtitle">This form is protected by ownership checks and a custom access route.</p>
                <div class="eform-public-meta">
                    <div class="eform-public-meta-item">
                        <span class="eform-public-meta-label">Route</span>
                        <span class="eform-public-meta-value"><?php echo esc_html($route_label); ?></span>
                    </div>
                    <div class="eform-public-meta-item">
                        <span class="eform-public-meta-label">Visibility</span>
                        <span class="eform-public-meta-value">Slug and form ID</span>
                    </div>
                </div>
                <div class="eform-public-form-wrap">
                    <?php echo $shortcode; ?>
                </div>
            </div>
        </main>
        <?php wp_footer(); ?>
    </body>
    </html>
    <?php
    exit;
}

function eform_render_public_access_denied_page($heading, $message, $status = 403)
{
    $css_url = plugin_dir_url(__FILE__) . '../assets/css/eform-public.css';
    status_header(absint($status));
    nocache_headers();
    ?>
    <!doctype html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo('charset'); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="<?php echo esc_url($css_url); ?>">
        <?php wp_head(); ?>
    </head>
    <body <?php body_class('eform-public-page eform-access-denied-page'); ?>>
        <main class="eform-public-shell">
            <div class="eform-public-card eform-public-card--error">
                <div class="eform-public-badge eform-public-badge--error">Secure Access</div>
                <h1><?php echo esc_html($heading); ?></h1>
                <p class="eform-public-subtitle"><?php echo esc_html($message); ?></p>
                <div class="eform-public-meta">
                    <div class="eform-public-meta-item">
                        <span class="eform-public-meta-label">What happened</span>
                        <span class="eform-public-meta-value">This form is protected</span>
                    </div>
                    <div class="eform-public-meta-item">
                        <span class="eform-public-meta-label">Next step</span>
                        <span class="eform-public-meta-value">Use the original secure link</span>
                    </div>
                </div>
            </div>
        </main>
        <?php wp_footer(); ?>
    </body>
    </html>
    <?php
    exit;
}

add_filter(
    'eform_public_form_url',
    function ($url, $form_id, $form_slug) {
        return $url;
    },
    10,
    3
);
add_action(
    'template_redirect',
    'eform_handle_public_form_route',
    1
);
function eform_handle_public_form_route()
{
    if (is_admin() || eform_user_is_admin()) {
        return;
    }

    $form_id = absint(get_query_var('eform_form_id'));
    $form_slug = sanitize_title(get_query_var('eform_form_slug'));
    if (!$form_id || !$form_slug) {
        return;
    }

    global $wpdb;
    $form_table = $wpdb->prefix . 'fsq_form';
    $form = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT id, name FROM {$form_table} WHERE id = %d",
            $form_id
        )
    );

    if (!$form) {
        eform_render_public_access_denied_page('Form not found', 'The form you requested is not available.', 404);
    }

    $canonical_slug = sanitize_title($form->name);
    if ($form_slug !== $canonical_slug) {
        wp_safe_redirect(
            eform_get_public_form_url($form_id, $canonical_slug),
            302
        );
        exit;
    }

    eform_render_public_form_page($form_id, $canonical_slug);
}

add_action(
    'template_redirect',
    'eform_block_public_form_url_tampering',
    2
);
function eform_block_public_form_url_tampering()
{
    if (is_admin() || eform_user_is_admin()) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI'])
        ? wp_unslash($_SERVER['REQUEST_URI'])
        : '';
    $path = wp_parse_url($request_uri, PHP_URL_PATH);
    if (!$path) {
        return;
    }

    global $wpdb;
    $form_table = $wpdb->prefix . 'fsq_form';
    $base = preg_quote(eform_get_public_form_url_base(), '#');
    if (!preg_match('#/' . $base . '/([^/]+)/(\d+)/?$#', $path, $matches)) {
        return;
    }

    $requested_slug = sanitize_title($matches[1]);
    $form_id = absint($matches[2]);
    if (!$form_id) {
        return;
    }

    $form = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT id, name FROM {$form_table} WHERE id = %d",
            $form_id
        )
    );

    if (!$form) {
        eform_render_public_access_denied_page('Form not found', 'The form you requested is not available.', 404);
    }

    $canonical_slug = sanitize_title($form->name);
    if ($requested_slug !== $canonical_slug) {
        wp_safe_redirect(
            eform_get_public_form_url($form_id, $canonical_slug),
            302
        );
        exit;
    }
}
/* =========================================
   Block Direct Form Edit Access
   (CRITICAL SECURITY FIX)
========================================= */
add_action(
    'admin_init',
    'eform_block_direct_form_access'
);
function eform_block_direct_form_access()
{
    /* Admin always allowed */
    if (eform_user_is_admin())
        return;
    /* Check if eForm page */
    if (!isset($_GET['page']))
        return;
    $page = sanitize_key(wp_unslash($_GET['page']));
    /* Target form edit page */
    if (
        $page !== 'ipt_fsqm_all_forms'
    )
        return;
    /* Check form_id */
    if (!isset($_GET['form_id']))
        return;
    $form_id =
        absint(wp_unslash($_GET['form_id']));
    /* Get allowed forms */
    $allowed =
        eform_get_user_forms();
    if (!is_array($allowed))
        return;
    /* If form not owned → BLOCK */
    if (
        !in_array(
            $form_id,
            $allowed,
            true
        )
    ) {
        wp_safe_redirect(
            admin_url(
                'admin.php?page=ipt_fsqm_all_forms&access=denied'
            )
        );
        exit;
    }
}
/* =========================================
   Show Access Denied Notice
========================================= */
add_action(
    'admin_notices',
    'eform_show_access_denied_notice'
);
function eform_show_access_denied_notice()
{
    if (isset($_GET['access']) && sanitize_key(wp_unslash($_GET['access'])) === 'denied') {
        echo '<div class="notice notice-error is-dismissible">
        <p><strong>Access Denied:</strong> 
        You are not allowed to access this form.</p>
        </div>';
    }
}
