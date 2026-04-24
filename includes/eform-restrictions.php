<?php
if (!defined("ABSPATH")) {
    exit();
}
/* =========================================
   Get Settings Helper
========================================= */
function eform_get_settings()
{
    return get_option(
        "eform_restriction_settings",
        []
    );
}
function eform_get_current_admin_page()
{
    if (isset($_GET["page"])) {
        return sanitize_key(wp_unslash($_GET["page"]));
    }

    if (isset($_POST["page"])) {
        return sanitize_key(wp_unslash($_POST["page"]));
    }

    if (isset($_REQUEST["page"])) {
        return sanitize_key(wp_unslash($_REQUEST["page"]));
    }

    $referer = wp_get_referer();
    if (!$referer) {
        return "";
    }

    $parts = wp_parse_url($referer);
    if (empty($parts["query"])) {
        return "";
    }

    $args = array();
    parse_str($parts["query"], $args);
    return isset($args["page"]) ? sanitize_key($args["page"]) : "";
}
add_action(
    "admin_init",
    "eform_hard_block_unused_feature_pages",
    1
);
function eform_hard_block_unused_feature_pages()
{
    if (eform_user_is_admin()) {
        return;
    }

    $page = eform_get_current_admin_page();
    if (!$page) {
        return;
    }

    $settings = eform_get_settings();

    if (
        $page === "ipt_fsqm_payments" &&
        !empty($settings["restrict_payments"])
    ) {
        wp_safe_redirect(
            admin_url("admin.php?page=ipt_fsqm_dashboard")
        );
        exit;
    }
}
function eform_get_page_restriction_map()
{
    return array(
        'ipt_fsqm_all_forms' => 'restrict_dashboard',
        'ipt_fsqm_dashboard' => 'restrict_dashboard',
        'ipt_fsqm_view_all_submissions' => 'restrict_submissions',
        'ipt_fsqm_view_submission' => 'restrict_submissions',
        'ipt_fsqm_report' => 'restrict_reports',
        'ipt_fsqm_payments' => 'restrict_payments',
        'ipt_fsqm_exp_export_csv' => 'restrict_exports',
        'ipt_fsqm_exp_view_all_csv' => 'restrict_exports',
        'ipt_fsqm_exp_export_report' => 'restrict_exports',
        'ipt_fsqm_exp_view_all_reports' => 'restrict_exports',
        'ipt_fsqm_generate_shortcode' => 'restrict_dashboard',
        'ipt_fsqm_import_export' => 'restrict_import',
    );
}

function eform_is_page_restriction_enabled($page, $settings = null)
{
    if ($settings === null) {
        $settings = eform_get_settings();
    }

    $map = eform_get_page_restriction_map();
    if (!isset($map[$page])) {
        return false;
    }

    return !empty($settings[$map[$page]]);
}
function eform_should_apply_loading_gate()
{
    if (eform_user_is_admin()) {
        return false;
    }

    $page = eform_get_current_admin_page();
    if (!$page) {
        return false;
    }

    $settings = eform_get_settings();
    return eform_is_page_restriction_enabled($page, $settings);
}

add_action(
    "admin_enqueue_scripts",
    "eform_enqueue_restriction_admin_styles"
);
function eform_enqueue_restriction_admin_styles()
{
    if (eform_user_is_admin()) {
        return;
    }

    wp_enqueue_style(
        'eform-admin-css',
        plugin_dir_url(__FILE__) . '../assets/css/eform-admin.css',
        array(),
        '2.16'
    );
}

add_action('admin_footer', 'eform_print_inline_admin_runtime_script', 20);

function eform_print_inline_admin_runtime_script()
{
    if (eform_user_is_admin()) {
        return;
    }

    ?>
    <script type="text/javascript">
    (function () {
        'use strict';

        var allowedIdsCache = null;
        var allowedMapCache = null;
        var previewMapCache = null;

        function getPageName() {
            try {
                var params = new URLSearchParams(window.location.search);
                return params.get('page') || '';
            } catch (error) {
                return '';
            }
        }

        function getPageAction() {
            try {
                var params = new URLSearchParams(window.location.search);
                return params.get('action') || '';
            } catch (error) {
                return '';
            }
        }

        function parseJsonScript(id) {
            var node = document.getElementById(id);
            if (!node) {
                return null;
            }

            try {
                return JSON.parse(node.textContent || node.innerText || 'null');
            } catch (error) {
                return null;
            }
        }

        function getAllowedIds() {
            if (allowedIdsCache !== null) {
                return allowedIdsCache;
            }

            var ids = parseJsonScript('eform-allowed-form-ids');
            allowedIdsCache = Array.isArray(ids) ? ids.map(function (value) {
                return parseInt(value, 10);
            }).filter(function (value) {
                return Number.isFinite(value) && value > 0;
            }) : [];
            return allowedIdsCache;
        }

        function getAllowedMap() {
            if (allowedMapCache !== null) {
                return allowedMapCache;
            }

            var map = parseJsonScript('eform-allowed-form-map');
            allowedMapCache = map && typeof map === 'object' ? map : {};
            return allowedMapCache;
        }

        function getPreviewMap() {
            if (previewMapCache !== null) {
                return previewMapCache;
            }

            var map = parseJsonScript('eform-preview-form-map');
            previewMapCache = map && typeof map === 'object' ? map : {};
            return previewMapCache;
        }

        function getAllowedSet() {
            return new Set(getAllowedIds());
        }

        function getAllowedNameSet() {
            var map = getAllowedMap();
            var names = Object.keys(map).map(function (key) {
                return String(map[key] || '').trim().toLowerCase();
            }).filter(function (value) {
                return value.length > 0;
            });
            return new Set(names);
        }

        function normalizeText(value) {
            return String(value || '').replace(/\s+/g, ' ').trim().toLowerCase();
        }

        function rowMatchesOwnedForm(row, allowedIds, allowedNames) {
            if (!row) {
                return false;
            }

            var text = normalizeText(row.textContent);
            if (!text) {
                return false;
            }

            if (allowedIds.size) {
                var idMatch = text.match(/\b(?:form\s*id[:\s-]*|id[:\s-]*)(\d+)\b/i);
                if (idMatch && allowedIds.has(parseInt(idMatch[1], 10))) {
                    return true;
                }
            }

            if (allowedNames.size) {
                var cells = row.querySelectorAll('td,th');
                var candidateText = '';
                if (cells.length) {
                    candidateText = normalizeText(cells[cells.length - 1].textContent);
                }
                if (!candidateText) {
                    candidateText = text;
                }

                for (var name of allowedNames) {
                    if (candidateText === name || candidateText.indexOf(name) !== -1) {
                        return true;
                    }
                }
            }

            return false;
        }

        function releaseLoadingGate() {
            if (document.body) {
                document.body.classList.remove('eform-loading-gate');
            }

            if (document.documentElement) {
                document.documentElement.classList.remove('eform-loading-gate');
            }
        }

        function initLoadingGate() {
            if (!document.documentElement && !document.body) {
                return;
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', releaseLoadingGate, { once: true });
                window.addEventListener('load', releaseLoadingGate, { once: true });
            } else {
                releaseLoadingGate();
            }
        }

        function showToast(message) {
            var toast = document.createElement('div');
            toast.className = 'eform-toast';
            toast.textContent = message;
            document.body.appendChild(toast);

            window.requestAnimationFrame(function () {
                toast.classList.add('show');
            });

            window.setTimeout(function () {
                toast.classList.remove('show');
                window.setTimeout(function () {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 200);
            }, 2400);
        }

        function initSettingsToast() {
            if (!document.body.classList.contains('settings_page_eform-ownership-settings')) {
                return;
            }

            var form = document.querySelector('.wrap.eform-settings-wrap form');
            if (!form) {
                return;
            }

            form.addEventListener('submit', function () {
                showToast('Settings saved successfully');
            });
        }

        function removeMenuItems() {
            if (!document.body.classList.contains('eform-hide-feature-menu-items')) {
                return;
            }

            var pages = ['ipt_fsqm_about', 'ipt_fsqm_settings', 'ipt_fsqm_payments'];
            pages.forEach(function (page) {
                var selectors = [
                    '#adminmenu a[href*="page=' + page + '"]',
                    '.wp-submenu a[href*="page=' + page + '"]'
                ];

                selectors.forEach(function (selector) {
                    document.querySelectorAll(selector).forEach(function (link) {
                        var item = link.closest('li');
                        if (item) {
                            item.remove();
                        } else {
                            link.remove();
                        }
                    });
                });
            });
        }

        function hideNodes(selectors) {
            selectors.forEach(function (selector) {
                document.querySelectorAll(selector).forEach(function (node) {
                    var target = node.closest('.nav-tab, .nav-tab-wrapper, .tab, .tablenav, .inside, .postbox, .form-table, .wrap, li, section, div') || node;
                    target.style.display = 'none';
                });
            });
        }

        function clearHash(pattern) {
            if (!window.location.hash) {
                return;
            }

            if (pattern.test(window.location.hash)) {
                window.location.hash = '';
            }
        }

        function hidePaymentBuilderSection() {
            if (getPageName() !== 'ipt_fsqm_new_form') {
                return;
            }

            if (!document.body.classList.contains('eform-hide-payment-builder')) {
                return;
            }

            hideNodes([
                '#ipt-eform-new-form-01-Payment-Form',
                '[href="#ipt-eform-new-form-01-Payment-Form"]',
                '[data-tab="Payment-Form"]',
                '[data-tab*="Payment"]',
                '[id*="Payment-Form"]'
            ]);
            clearHash(/Payment-Form/);
        }

        function hideEditorSections() {
            if (getPageName() !== 'ipt_fsqm_all_forms' || getPageAction() !== 'edit') {
                return;
            }

            if (!document.body.classList.contains('eform-hide-editor-sections')) {
                return;
            }

            hideNodes([
                '#ipt_fsqm_form_integration',
                '#ipt_fsqm_core_intg',
                '#ipt_fsqm_form_payment',
                'a[href="#ipt_fsqm_form_integration"]',
                'a[href="#ipt_fsqm_core_intg"]',
                'a[href="#ipt_fsqm_form_payment"]'
            ]);
            clearHash(/ipt_fsqm_form_(integration|core_intg|payment)/);
        }

        function hideUnownedFormsList() {
            if (getPageName() !== 'ipt_fsqm_all_forms') {
                return;
            }

            var allowedIds = getAllowedSet();
            var allowedNames = getAllowedNameSet();

            document.querySelectorAll('table tbody tr').forEach(function (row) {
                if (rowMatchesOwnedForm(row, allowedIds, allowedNames)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function filterDropdownOptions() {
            var page = getPageName();
            var allowed = getAllowedSet();
            var allowedNames = getAllowedNameSet();

            var pages = [
                'ipt_fsqm_dashboard',
                'ipt_fsqm_view_all_submissions',
                'ipt_fsqm_view_submission',
                'ipt_fsqm_report',
                'ipt_fsqm_payments',
                'ipt_fsqm_exp_export_csv',
                'ipt_fsqm_exp_view_all_csv',
                'ipt_fsqm_exp_export_report',
                'ipt_fsqm_exp_view_all_reports',
                'ipt_fsqm_generate_shortcode',
                'ipt_fsqm_import_export',
                'ipt_fsqm_all_forms'
            ];

            if (pages.indexOf(page) === -1) {
                return;
            }

            document.querySelectorAll('select option').forEach(function (opt) {
                var value = parseInt(opt.value, 10);
                var label = normalizeText(opt.textContent || opt.label || '');
                if (value) {
                    if (!allowed.has(value)) {
                        opt.remove();
                    }
                    return;
                }

                if (label && allowedNames.size) {
                    var keep = false;
                    for (var name of allowedNames) {
                        if (label === name || label.indexOf(name) !== -1 || name.indexOf(label) !== -1) {
                            keep = true;
                            break;
                        }
                    }
                    if (!keep) {
                        opt.remove();
                    }
                }
            });
        }

        function filterSubmissionRows() {
            var page = getPageName();
            var allowed = getAllowedSet();

            var selectors = {
                ipt_fsqm_dashboard: '.widefat tbody tr',
                ipt_fsqm_view_all_submissions: 'table tbody tr',
                ipt_fsqm_all_forms: 'table tbody tr'
            };

            var selector = selectors[page];
            if (!selector) {
                return;
            }

            var allowedNames = getAllowedNameSet();
            document.querySelectorAll(selector).forEach(function (row) {
                if (rowMatchesOwnedForm(row, allowed, allowedNames)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function filterImportExportForms() {
            if (getPageName() !== 'ipt_fsqm_import_export') {
                return;
            }

            var allowed = getAllowedSet();

            document.querySelectorAll("input[type='checkbox']").forEach(function (cb) {
                var formId = parseInt(cb.value, 10);
                if (formId && !allowed.has(formId)) {
                    var container = cb.closest('tr') || cb.closest('label') || cb.closest('div');
                    if (container) {
                        container.style.display = 'none';
                    }
                }
            });
        }

        function replacePreviewLinks() {
            if (getPageName() !== 'ipt_fsqm_all_forms') {
                return;
            }

            var map = getPreviewMap();
            var keys = Object.keys(map);
            if (!keys.length) {
                return;
            }

            document.querySelectorAll('a').forEach(function (link) {
                var href = link.getAttribute('href');
                if (!href || link.textContent.trim() !== 'Preview') {
                    return;
                }

                var match = href.match(/form_id=(\d+)/);
                if (!match) {
                    return;
                }

                var id = parseInt(match[1], 10);
                if (id && map[id]) {
                    link.setAttribute('href', map[id]);
                    link.setAttribute('target', '_blank');
                }
            });
        }

        function runFilters() {
            removeMenuItems();
            hidePaymentBuilderSection();
            hideEditorSections();
            hideUnownedFormsList();
            filterDropdownOptions();
            filterSubmissionRows();
            filterImportExportForms();
            replacePreviewLinks();
        }

        function observeBody() {
            if (!window.MutationObserver || !document.body) {
                return;
            }

            var scheduled = false;
            var observer = new MutationObserver(function () {
                if (scheduled) {
                    return;
                }

                scheduled = true;
                window.requestAnimationFrame(function () {
                    scheduled = false;
                    runFilters();
                });
            });

            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        }

        function bootstrap() {
            runFilters();
            releaseLoadingGate();
            observeBody();
        }

        initLoadingGate();

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () {
                initSettingsToast();
                bootstrap();
            }, { once: true });
        } else {
            initSettingsToast();
            bootstrap();
        }
    })();
    </script>
    <?php
}

function eform_should_hide_feature_entry($setting_key)
{
    if (eform_user_is_admin()) {
        return false;
    }

    $settings = eform_get_settings();
    return !empty($settings[$setting_key]);
}

add_filter('admin_body_class', 'eform_add_admin_body_classes');
function eform_add_admin_body_classes($classes)
{
    if (eform_user_is_admin()) {
        return $classes;
    }

    $settings = eform_get_settings();
    $extra_classes = array();

    if (eform_should_apply_loading_gate()) {
        $extra_classes[] = 'eform-loading-gate';
    }

    if (!empty($settings['hide_editor_features'])) {
        $extra_classes[] = 'eform-hide-feature-menu-items';
    }

    $page = eform_get_current_admin_page();
    $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
    if ($page === 'ipt_fsqm_all_forms' && $action === 'edit' && !empty($settings['hide_editor_features'])) {
        $extra_classes[] = 'eform-hide-editor-sections';
    }

    if ($page === 'ipt_fsqm_all_forms') {
        $extra_classes[] = 'eform-hide-unowned-forms';
    }

    if ($page === 'ipt_fsqm_new_form' && eform_should_hide_new_form_payment_section()) {
        $extra_classes[] = 'eform-hide-payment-builder';
    }

    if (!$extra_classes) {
        return $classes;
    }

    return trim($classes . ' ' . implode(' ', $extra_classes));
}

function eform_get_hidden_feature_pages()
{
    return array(
        'ipt_fsqm_about' => 'hide_editor_features',
        'ipt_fsqm_settings' => 'hide_editor_features',
        'ipt_fsqm_payments' => 'hide_editor_features',
    );
}

function eform_should_hide_new_form_payment_section()
{
    return eform_should_hide_feature_entry('hide_editor_features');
}

function eform_should_hide_form_editor_sections()
{
    return eform_should_hide_feature_entry('hide_editor_features');
}

add_action(
    'admin_init',
    'eform_block_hidden_feature_pages',
    2
);
function eform_block_hidden_feature_pages()
{
    if (eform_user_is_admin()) {
        return;
    }

    $page = eform_get_current_admin_page();
    if (!$page) {
        return;
    }

    $hidden_pages = eform_get_hidden_feature_pages();
    if (!isset($hidden_pages[$page])) {
        return;
    }

    $setting_key = $hidden_pages[$page];
    if (eform_should_hide_feature_entry($setting_key)) {
        wp_safe_redirect(
            admin_url('admin.php?page=ipt_fsqm_dashboard')
        );
        exit;
    }
}

function eform_get_allowed_forms_json()
{
    $allowed = eform_get_user_forms();
    if (!$allowed) {
        return "[]";
    }

    return wp_json_encode(
        array_map(
            "absint",
            $allowed
        )
    );
}
/* =========================================
   STEP 1 — Block Unauthorized Access
========================================= */
add_action(
    "admin_init",
    "eform_block_invalid_form_access"
);
function eform_block_invalid_form_access()
{
    if (eform_user_is_admin()) {
        return;
    }

    $page = eform_get_current_admin_page();
    if ($page === 'ipt_fsqm_new_form') {
        return;
    }
    if (!$page) {
        return;
    }
    if (!isset($_GET["form_id"])) {
        return;
    }
    $form_id =
        absint(wp_unslash($_GET["form_id"]));
    if (!$form_id) {
        return;
    }
    if (!eform_is_owner($form_id)) {
        wp_die(
            "<h2>Access Denied</h2>
            <p>You cannot access this form.</p>"
        );
    }
}
/* =========================================
   STEP 2 — Hide Forms List
========================================= */
add_action(
    "admin_footer",
    "eform_print_allowed_forms_data"
);
function eform_print_allowed_forms_data()
{
    if (eform_user_is_admin()) {
        return;
    }

    $allowed = eform_get_user_forms();
    $allowed_map = function_exists('eform_get_user_form_map')
        ? eform_get_user_form_map()
        : array();

    echo '<script type="application/json" id="eform-allowed-form-ids">' . esc_html(wp_json_encode(array_map('absint', (array) $allowed))) . '</script>';
    echo '<script type="application/json" id="eform-allowed-form-map">' . esc_html(wp_json_encode((object) $allowed_map)) . '</script>';
}
/* ========================================= 
   STEP 3 — Restrict Dropdown Pages (FINAL FIX)
========================================= */
add_action(
    "admin_footer",
    "eform_restrict_form_dropdown"
);
function eform_restrict_form_dropdown()
{
    return;
}
/* =========================================
   STEP 4 — Import Export Filtering
========================================= */
add_action(
    "admin_footer",
    "eform_filter_import_export_forms"
);
function eform_filter_import_export_forms()
{
    return;
}
/* =========================================
   STEP 5 — Filter Latest 10 Submissions
========================================= */
add_action(
    "admin_footer",
    "eform_filter_latest_submissions"
);
function eform_filter_latest_submissions()
{
    return;
}
/* =========================================
   STEP 6 — Filter View All Submissions
========================================= */
add_action(
    "admin_footer",
    "eform_filter_submission_table"
);
function eform_filter_submission_table()
{
    return;
}
/* =========================================
   STEP 7 — Replace Preview Link
========================================= */
add_action(
    "admin_footer",
    "eform_print_preview_form_map"
);
function eform_print_preview_form_map()
{
    if (eform_user_is_admin()) {
        return;
    }

    $page = eform_get_current_admin_page();
    if ($page !== "ipt_fsqm_all_forms") {
        return;
    }

    $allowed = eform_get_user_forms();
    if (!$allowed) {
        return;
    }

    global $wpdb;
    $map = array();
    foreach ((array) $allowed as $form_id) {
        $form_slug = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT name FROM {$wpdb->prefix}fsq_form WHERE id = %d",
                absint($form_id)
            )
        );
        if ($form_slug) {
            $map[$form_id] = eform_get_public_form_url($form_id, $form_slug);
        }
    }

    echo '<script type="application/json" id="eform-preview-form-map">' . esc_html(wp_json_encode($map)) . '</script>';
}
/* =========================================
   STEP 8 — Final Dashboard Safe Filter
========================================= */
function eform_get_submission_query_settings()
{
    return array_intersect_key(
        eform_get_page_restriction_map(),
        array(
            'ipt_fsqm_all_forms' => true,
            'ipt_fsqm_dashboard' => true,
            'ipt_fsqm_view_all_submissions' => true,
            'ipt_fsqm_view_submission' => true,
            'ipt_fsqm_report' => true,
            'ipt_fsqm_payments' => true,
            'ipt_fsqm_exp_export_csv' => true,
            'ipt_fsqm_exp_view_all_csv' => true,
            'ipt_fsqm_exp_export_report' => true,
            'ipt_fsqm_exp_view_all_reports' => true,
            'ipt_fsqm_generate_shortcode' => true,
        )
    );
}

function eform_should_filter_submission_queries()
{
    if (eform_user_is_admin()) {
        return false;
    }

    if (!is_admin() && !wp_doing_ajax()) {
        return false;
    }

    return true;
}

add_action(
    "init",
    "eform_filter_submission_queries"
);
function eform_filter_submission_queries()
{
    if (!eform_should_filter_submission_queries()) {
        return;
    }

    add_filter(
        "query",
        "eform_modify_submission_query"
    );
}

function eform_modify_submission_query($query)
{
    global $wpdb;
    if (!eform_should_filter_submission_queries()) {
        return $query;
    }

    $query = trim($query);

    /* Only modify SELECT queries against eForm tables */
    if (!preg_match('/^\s*SELECT\b/i', $query)) {
        return $query;
    }

    $data_table = $wpdb->prefix . "fsq_data";
    $form_table = $wpdb->prefix . "fsq_form";
    $table_type = "";

    /* Prefer the form table so ownership stays tied to forms, not rows */
    if (stripos($query, $form_table) !== false) {
        $table_type = "form";
    } elseif (stripos($query, $data_table) !== false) {
        $table_type = "data";
    } else {
        return $query;
    }

    /* Skip queries that already carry our ownership marker */
    if (stripos($query, 'eform-user-ownership') !== false) {
        return $query;
    }

    $user_id = get_current_user_id();
    if (!$user_id) {
        return $query;
    }

    $field = $table_type === "form" ? "id" : "form_id";
    $table_name = $table_type === "form" ? $form_table : $data_table;
    if (function_exists('eform_get_sql_table_field_reference')) {
        $field = eform_get_sql_table_field_reference($query, $table_name, $field);
    }

    $condition = function_exists('eform_get_user_owned_form_id_condition')
        ? eform_get_user_owned_form_id_condition($field, $user_id)
        : ($field . ' IN (SELECT form_id FROM ' . $wpdb->prefix . 'eform_owners WHERE user_id = ' . absint($user_id) . ')');

    $query = eform_inject_owned_form_condition($query, $condition);

    return $query;
}

function eform_inject_owned_form_condition($query, $condition)
{
    $query = trim((string) $query);
    $condition = trim((string) $condition);

    if ($query === '' || $condition === '') {
        return $query;
    }

    /*
        Insert the ownership clause before the first trailing clause.
        This keeps queries valid for patterns such as:
        SELECT ... FROM ... ORDER BY ...
        SELECT ... FROM ... GROUP BY ... HAVING ...
        SELECT ... FROM ... LIMIT ...
    */
    if (preg_match('/\b(GROUP BY|HAVING|ORDER BY|LIMIT)\b/i', $query, $matches, PREG_OFFSET_CAPTURE)) {
        $pos = (int) $matches[0][1];
        $before = rtrim(substr($query, 0, $pos));
        $after = ltrim(substr($query, $pos));
        $has_where = (bool) preg_match('/\bWHERE\b/i', $before);

        return $before . ($has_where ? ' AND ' : ' WHERE ') . $condition . ' ' . $after;
    }

    if (preg_match('/\bWHERE\b/i', $query)) {
        return $query . ' AND ' . $condition;
    }

    return $query . ' WHERE ' . $condition;
}
