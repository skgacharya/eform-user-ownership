<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$settings = get_option('eform_restriction_settings', array());
$delete_data = !empty($settings['delete_data_on_uninstall']);

if ($delete_data) {
    $wpdb->query(
        "DROP TABLE IF EXISTS {$wpdb->prefix}eform_owners"
    );

    delete_option('eform_restriction_settings');
}

delete_transient('eform_dependency_error');

flush_rewrite_rules();
