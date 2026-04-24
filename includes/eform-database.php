<?php
if (!defined('ABSPATH')) exit;
/* =========================================
   Ensure Table Exists (Safety Runtime Check)
========================================= */
add_action(
    'admin_init',
    'eform_ensure_owner_table'
);
function eform_ensure_owner_table()
{
    global $wpdb;
    $table =
        $wpdb->prefix .
        'eform_owners';
    /* Safe table check */
    $exists =
        $wpdb->get_var(
            $wpdb->prepare(
                "SHOW TABLES LIKE %s",
                $table
            )
        );
    if ($exists != $table) {
        eform_create_owner_table();
    }
}
/* =========================================
   Create Ownership Table
========================================= */
function eform_create_owner_table()
{
    global $wpdb;
    $table =
        $wpdb->prefix .
        'eform_owners';
    $charset_collate =
        $wpdb->get_charset_collate();
    /* Load upgrade.php safely */
    if (!function_exists('dbDelta')) {
        require_once
            ABSPATH .
            'wp-admin/includes/upgrade.php';
    }
    /* Create Table */
    $sql = "CREATE TABLE $table (
        id BIGINT AUTO_INCREMENT,
        form_id BIGINT NOT NULL,
        user_id BIGINT NOT NULL,
        created DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY form_id (form_id),
        KEY user_id (user_id)
    ) $charset_collate;";
    dbDelta($sql);
    eform_remove_legacy_access_column();
}
/* =========================================
   Remove Legacy Access Column
========================================= */
function eform_remove_legacy_access_column()
{
    global $wpdb;
    $table = $wpdb->prefix . 'eform_owners';
    $column = $wpdb->get_results(
        "SHOW COLUMNS FROM $table LIKE 'form_token'"
    );
    if (!empty($column)) {
        $wpdb->query("ALTER TABLE $table DROP COLUMN form_token");
    }
}
