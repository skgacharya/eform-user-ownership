<?php
/*
Plugin Name: eForm User Ownership
Description: Restrict eForm access by form ownership, so users see only their own forms. Tested with eForm - WordPress Form Builder version 4.17.0.
Version: 2.16
Author: Sunil Acharya
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/
if (!defined('ABSPATH')) exit;
/* =========================================
   User Role Helpers
========================================= */
function eform_user_is_admin()
{
    $user = wp_get_current_user();
    if (!$user || !$user->exists()) {
        return false;
    }

    return user_can($user, 'manage_options');
}

function eform_user_is_editor()
{
    $user = wp_get_current_user();
    if (!$user || !$user->exists()) {
        return false;
    }

    return in_array('editor', (array) $user->roles, true) &&
        !eform_user_is_admin();
}
/* =========================================
   Dependency Check
========================================= */
function eform_is_eform_active()
{
    include_once ABSPATH . 'wp-admin/includes/plugin.php';
    /* Detect wp-fsqm-pro */
    if (is_plugin_active('wp-fsqm-pro/wp-fsqm-pro.php')) {
        return true;
    }
    /* Fallback detection */
    if (
        class_exists('IPT_FSQM_Loader') ||
        function_exists('ipt_fsqm_fs')
    ) {
        return true;
    }
    return false;
}
/* =========================================
   Activation Handler
========================================= */
register_activation_hook(
    __FILE__,
    'eform_on_activation'
);
function eform_on_activation()
{
    if (!eform_is_eform_active()) {
        deactivate_plugins(
            plugin_basename(__FILE__)
        );
        set_transient(
            'eform_dependency_error',
            true,
            10
        );
        return;
    }
    /* Load database functions */
    require_once plugin_dir_path(__FILE__) .
        'includes/eform-database.php';
    /* Create table */
    eform_create_owner_table();
    flush_rewrite_rules();
}
/* =========================================
   Dependency Notice
========================================= */
add_action(
    'admin_notices',
    'eform_show_dependency_notice'
);
function eform_show_dependency_notice()
{
    if (!get_transient('eform_dependency_error'))
        return;
    delete_transient(
        'eform_dependency_error'
    );
    $screen = get_current_screen();
    if ($screen && $screen->id !== 'plugins')
        return;
    echo '<div class="notice notice-error">
        <p>
        <strong>eForm User Ownership</strong> requires
        <strong>eForm (wp-fsqm-pro)</strong>
        plugin to be installed and activated.
        </p>
    </div>';
}
/* =========================================
   Load Modules
========================================= */
add_action(
    'plugins_loaded',
    'eform_load_modules'
);
function eform_load_modules()
{
    if (!eform_is_eform_active())
        return;
    require_once plugin_dir_path(__FILE__) .
        'includes/eform-database.php';
    require_once plugin_dir_path(__FILE__) .
        'includes/eform-ownership.php';
    require_once plugin_dir_path(__FILE__) .
        'includes/eform-restrictions.php';
    require_once plugin_dir_path(__FILE__) .
        'includes/eform-settings.php';
    require_once plugin_dir_path(__FILE__) .
        'includes/eform-shortcode.php';
    require_once plugin_dir_path(__FILE__) .
        'includes/eform-router.php';
    require_once plugin_dir_path(__FILE__) .
        'includes/eform-editor-lockdown.php';
}
