<?php
if (!defined('ABSPATH')) exit;
/* =========================================
   Assign Form Owner
========================================= */
function eform_assign_form_owner($form_id, $user_id = 0)
{
    global $wpdb;

    $form_id = absint($form_id);
    $user_id = absint($user_id);

    if (!$form_id) {
        return false;
    }

    if (!$user_id) {
        $user_id = get_current_user_id();
    }

    if (!$user_id) {
        return false;
    }

    $form_table = $wpdb->prefix . 'fsq_form';
    $owner_table = $wpdb->prefix . 'eform_owners';

    $form_exists = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT id
             FROM {$form_table}
             WHERE id = %d",
            $form_id
        )
    );
    if (!$form_exists) {
        return false;
    }

    $exists = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*)
             FROM {$owner_table}
             WHERE form_id = %d",
            $form_id
        )
    );
    if ($exists) {
        return true;
    }

    $inserted = $wpdb->insert(
        $owner_table,
        array(
            'form_id' => $form_id,
            'user_id' => $user_id,
        ),
        array('%d', '%d')
    );

    return (bool) $inserted;
}

function eform_get_pending_new_form_owner_key($user_id = 0)
{
    $user_id = absint($user_id) ?: get_current_user_id();
    return $user_id ? 'eform_pending_new_form_owner_' . $user_id : '';
}

function eform_mark_pending_new_form_owner($user_id = 0)
{
    $key = eform_get_pending_new_form_owner_key($user_id);
    if (!$key) {
        return false;
    }

    $user_id = absint($user_id) ?: get_current_user_id();
    if (!$user_id) {
        return false;
    }

    return set_transient(
        $key,
        array(
            'user_id' => $user_id,
            'created' => time(),
        ),
        2 * MINUTE_IN_SECONDS
    );
}

function eform_clear_pending_new_form_owner($user_id = 0)
{
    $key = eform_get_pending_new_form_owner_key($user_id);
    if (!$key) {
        return false;
    }

    return delete_transient($key);
}

function eform_has_pending_new_form_owner($user_id = 0)
{
    $user_id = absint($user_id) ?: get_current_user_id();
    $key = eform_get_pending_new_form_owner_key($user_id);
    if (!$key || !$user_id) {
        return false;
    }

    $pending = get_transient($key);
    return !empty($pending) && absint($pending['user_id'] ?? 0) === $user_id;
}

function eform_is_fresh_form_record($form_id, $window_seconds = 600)
{
    global $wpdb;

    $form_id = absint($form_id);
    if (!$form_id) {
        return false;
    }

    $form_table = $wpdb->prefix . 'fsq_form';
    $updated = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT updated FROM {$form_table} WHERE id = %d",
            $form_id
        )
    );

    if (!$updated || $updated === '0000-00-00 00:00:00') {
        return true;
    }

    $updated_ts = strtotime($updated);
    if (!$updated_ts) {
        return true;
    }

    return (time() - $updated_ts) <= absint($window_seconds);
}

function eform_maybe_claim_new_form_owner($form_id, $user_id = 0)
{
    $form_id = absint($form_id);
    $user_id = absint($user_id) ?: get_current_user_id();

    if (!$form_id || !$user_id) {
        return false;
    }

    if (!eform_has_pending_new_form_owner($user_id)) {
        return false;
    }

    if (!eform_is_fresh_form_record($form_id)) {
        return false;
    }

    if (eform_is_owner($form_id)) {
        eform_clear_pending_new_form_owner($user_id);
        return true;
    }

    $claimed = eform_set_form_owner($form_id, $user_id);
    if ($claimed) {
        eform_clear_pending_new_form_owner($user_id);
    }

    return $claimed;
}

function eform_auto_claim_fresh_unowned_form($form_id, $user_id = 0)
{
    $form_id = absint($form_id);
    $user_id = absint($user_id) ?: get_current_user_id();

    if (!$form_id || !$user_id) {
        return false;
    }

    if (eform_is_owner($form_id)) {
        return true;
    }

    if (!eform_is_fresh_form_record($form_id)) {
        return false;
    }

    $claimed = eform_set_form_owner($form_id, $user_id);
    if ($claimed) {
        eform_clear_pending_new_form_owner($user_id);
    }

    return $claimed;
}

function eform_set_form_owner($form_id, $user_id = 0)
{
    global $wpdb;

    $form_id = absint($form_id);
    $user_id = absint($user_id);

    if (!$form_id || !$user_id) {
        return false;
    }

    $owner_table = $wpdb->prefix . 'eform_owners';
    $existing_id = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT id FROM {$owner_table} WHERE form_id = %d",
            $form_id
        )
    );

    if ($existing_id) {
        $updated = $wpdb->update(
            $owner_table,
            array('user_id' => $user_id),
            array('form_id' => $form_id),
            array('%d'),
            array('%d')
        );

        return $updated !== false;
    }

    return (bool) $wpdb->insert(
        $owner_table,
        array(
            'form_id' => $form_id,
            'user_id' => $user_id,
        ),
        array('%d', '%d')
    );
}

function eform_handle_form_created($form_id, $form)
{
    if (eform_user_is_admin()) {
        return;
    }

    if (eform_maybe_claim_new_form_owner($form_id, get_current_user_id())) {
        return;
    }

    eform_assign_form_owner($form_id, get_current_user_id());
}
add_action('ipt_fsqm_form_created', 'eform_handle_form_created', 10, 2);
add_action('ipt_fsqm_form_updated', 'eform_handle_form_created', 10, 2);

add_action('admin_init', 'eform_mark_new_form_owner_on_new_form_submit', 1);
function eform_mark_new_form_owner_on_new_form_submit()
{
    if (eform_user_is_admin()) {
        return;
    }

    if (!function_exists('eform_get_current_admin_page')) {
        return;
    }

    if (eform_get_current_admin_page() !== 'ipt_fsqm_new_form') {
        return;
    }

    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    if (empty($_POST['eform']) || !is_array($_POST['eform'])) {
        return;
    }

    eform_mark_pending_new_form_owner(get_current_user_id());
}

add_action('admin_init', 'eform_claim_new_form_owner_after_redirect', 1);
function eform_claim_new_form_owner_after_redirect()
{
    if (eform_user_is_admin()) {
        return;
    }

    if (!function_exists('eform_get_current_admin_page')) {
        return;
    }

    if (eform_get_current_admin_page() !== 'ipt_fsqm_all_forms') {
        return;
    }

    $action = isset($_GET['action'])
        ? sanitize_key(wp_unslash($_GET['action']))
        : '';
    if ($action !== 'edit') {
        return;
    }

    $form_id = isset($_GET['form_id'])
        ? absint(wp_unslash($_GET['form_id']))
        : 0;
    if (!$form_id) {
        return;
    }

    if (eform_maybe_claim_new_form_owner($form_id, get_current_user_id())) {
        return;
    }

    eform_auto_claim_fresh_unowned_form($form_id, get_current_user_id());
}
/* =========================================
   Get Allowed Forms
========================================= */
function eform_get_user_forms()
{
    if (eform_user_is_admin())
        return null;
    global $wpdb;
    $table =
        $wpdb->prefix . 'eform_owners';
    $user_id =
        get_current_user_id();
    $forms = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT form_id
 FROM {$table}
 WHERE user_id = %d",
            $user_id
        )
    );
    return array_map('absint', (array) $forms);
}

function eform_get_user_form_map()
{
    if (eform_user_is_admin()) {
        return null;
    }

    global $wpdb;
    $user_id = get_current_user_id();
    if (!$user_id) {
        return array();
    }

    $owner_table = $wpdb->prefix . 'eform_owners';
    $form_table = $wpdb->prefix . 'fsq_form';
    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT o.form_id, f.name
             FROM {$owner_table} o
             INNER JOIN {$form_table} f ON f.id = o.form_id
             WHERE o.user_id = %d
             ORDER BY f.name ASC",
            $user_id
        )
    );

    $map = array();
    foreach ((array) $rows as $row) {
        $form_id = absint($row->form_id ?? 0);
        if ($form_id) {
            $map[$form_id] = sanitize_text_field((string) ($row->name ?? ''));
        }
    }

    return $map;
}

function eform_get_user_owned_form_id_condition($field = 'form_id', $user_id = 0)
{
    global $wpdb;

    $field = preg_replace('/[^a-zA-Z0-9_.]/', '', (string) $field);
    if (!$field) {
        $field = 'form_id';
    }

    $user_id = absint($user_id) ?: get_current_user_id();
    if (!$user_id) {
        return '1 = 0';
    }

    $owner_table = $wpdb->prefix . 'eform_owners';

    return 'EXISTS (
        SELECT 1
        FROM ' . $owner_table . ' owner_scope
        WHERE owner_scope.form_id = ' . $field . '
          AND owner_scope.user_id = ' . absint($user_id) . '
    ) /* eform-user-ownership */';
}

function eform_get_sql_table_field_reference($query, $table_name, $field_name)
{
    $query = (string) $query;
    $table_name = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $table_name);
    $field_name = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $field_name);

    if (!$field_name) {
        $field_name = 'id';
    }

    if (!$table_name) {
        return $field_name;
    }

    $pattern = '/\b(?:FROM|JOIN)\s+`?' . preg_quote($table_name, '/') . '`?(?:\s+(?:AS\s+)?([a-z_][a-z0-9_]*))?/i';
    if (preg_match($pattern, $query, $matches) && !empty($matches[1])) {
        $alias = strtolower($matches[1]);
        $reserved = array(
            'as',
            'and',
            'cross',
            'delete',
            'distinct',
            'full',
            'group',
            'having',
            'inner',
            'insert',
            'join',
            'left',
            'limit',
            'natural',
            'offset',
            'on',
            'order',
            'outer',
            'right',
            'select',
            'set',
            'union',
            'update',
            'values',
            'where',
        );

        if (!in_array($alias, $reserved, true)) {
            return $matches[1] . '.' . $field_name;
        }
    }

    return $table_name . '.' . $field_name;
}
/* =========================================
   Check Ownership
========================================= */
function eform_is_owner($form_id)
{
    if (eform_user_is_admin())
        return true;
    $form_id = absint($form_id);
    if (!$form_id) {
        return false;
    }
    global $wpdb;
    $table =
        $wpdb->prefix . 'eform_owners';
    $owner =
        $wpdb->get_var(
            $wpdb->prepare(
                "SELECT user_id
 FROM {$table}
 WHERE form_id = %d",
                $form_id
            )
        );
    return absint($owner) === absint(get_current_user_id());
}
/* =========================================
   Check Manager Access
========================================= */
function eform_user_can_manage_all()
{
    $settings =
        get_option(
            'eform_restriction_settings',
            []
        );
    /* Admin always allowed */
    if (eform_user_is_admin())
        return true;
    /* Manager allowed if enabled */
    if (
        !empty($settings['allow_manager_full']) &&
        current_user_can('manage_eform_all')
    )
        return true;
    return false;
}
