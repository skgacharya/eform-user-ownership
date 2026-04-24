<?php
if (!defined('ABSPATH')) exit;
/* =========================================
   Add Settings Page
========================================= */
add_action('admin_menu', 'eform_add_settings_menu');
function eform_add_settings_menu()
{
    add_options_page(
        'eForm Ownership Settings',
        'eForm Ownership',
        'manage_options',
        'eform-ownership-settings',
        'eform_settings_page'
    );
}
/* =========================================
   Add Plugin Settings Link
========================================= */
add_filter(
    'plugin_action_links_' .
        plugin_basename(dirname(__DIR__) .
            '/eform-user-ownership.php'),
    'eform_add_settings_link'
);
function eform_add_settings_link($links)
{
    $settings_link =
        '<a href="options-general.php?page=eform-ownership-settings">
    Settings</a>';
    array_unshift($links, $settings_link);
    return $links;
}
/* =========================================
   Register Settings
========================================= */
add_action('admin_init', 'eform_register_settings');
function eform_register_settings()
{
    register_setting(
        'eform_settings_group',
        'eform_restriction_settings',
        array(
            'sanitize_callback' => 'eform_sanitize_settings',
            'default' => array(),
        )
    );
}

function eform_sanitize_settings($input)
{
    $allowed_keys = array(
        'restrict_dashboard',
        'restrict_submissions',
        'restrict_reports',
        'restrict_exports',
        'restrict_payments',
        'restrict_import',
        'editor_mode',
        'allow_manager_full',
        'delete_data_on_uninstall',
        'hide_editor_features',
        'protect_public_form_urls',
    );
    $output = array();
    foreach ($allowed_keys as $key) {
        $output[$key] = !empty($input[$key]) ? 1 : 0;
    }
    if (empty($output['protect_public_form_urls'])) {
        $output['protect_public_form_urls'] = 0;
    }
    return $output;
}

/* =========================================
   Load Admin CSS
========================================= */
add_action('admin_enqueue_scripts', 'eform_enqueue_settings_assets');
function eform_enqueue_settings_assets($hook_suffix)
{
    if ($hook_suffix !== 'settings_page_eform-ownership-settings') {
        return;
    }

    wp_enqueue_style(
        'eform-admin-css',
        plugin_dir_url(__FILE__) . '../assets/css/eform-admin.css',
        array(),
        '2.16'
    );
}

function eform_settings_page()
{
    $options =
        get_option(
            'eform_restriction_settings',
            []
        );
?>
    <div class="wrap eform-settings-wrap">
        <div class="eform-hero">
            <div class="eform-hero-mark" aria-hidden="true">
                <span>EO</span>
            </div>
            <div class="eform-hero-copy">
                <span class="eform-hero-kicker">eForm User Ownership</span>
                <h1>Settings and access controls</h1>
                <p>Align eForm permissions with form ownership so users only see the forms and data they are meant to manage.</p>
            </div>
            <div class="eform-hero-panel" aria-label="Plugin summary">
                <div class="eform-hero-panel-item">
                    <span class="eform-hero-panel-label">Access model</span>
                    <strong>Ownership-first</strong>
                </div>
                <div class="eform-hero-panel-item">
                    <span class="eform-hero-panel-label">Protection</span>
                    <strong>Server-side</strong>
                </div>
                <div class="eform-hero-panel-item">
                    <span class="eform-hero-panel-label">Workspace</span>
                    <strong>Editor mode</strong>
                </div>
            </div>
        </div>
        <div class="eform-warning-box">
            <strong>Recommended Configuration</strong>
            <p>These settings are designed for <strong>editor-level users</strong> so each person can see only the forms and submission data assigned to them through <code>wp_eform_owners</code>.</p>
            <p><strong>Note:</strong> Administrators always retain full access, even when these settings are enabled.</p>
        </div>
        <div class="eform-summary">
            <div class="eform-summary-item">
                <span class="eform-summary-icon dashicons dashicons-admin-users"></span>
                <span class="eform-summary-label">Access model</span>
                <strong>Ownership-first</strong>
                <p>Users only see the forms assigned to them.</p>
            </div>
            <div class="eform-summary-item">
                <span class="eform-summary-icon dashicons dashicons-shield"></span>
                <span class="eform-summary-label">Protection layer</span>
                <strong>Server-side</strong>
                <p>Checks happen before data is returned.</p>
            </div>
            <div class="eform-summary-item">
                <span class="eform-summary-icon dashicons dashicons-layout"></span>
                <span class="eform-summary-label">Workspace</span>
                <strong>Editor mode</strong>
                <p>Non-admins get a cleaner eForm-focused admin.</p>
            </div>
        </div>
        <form method="post" action="options.php">
            <?php settings_fields('eform_settings_group'); ?>
            <div class="eform-grid">
                <!-- Default WordPress Menus (Editor Experience) -->
                <div class="eform-card eform-card--wide" data-card="defaultmenus">
                    <h2>
                        <span class="dashicons dashicons-admin-users"></span>
                        Editor Login Experience
                    </h2>
                    <div class="eform-option">
                        <label class="eform-toggle">
                            <input type="checkbox" name="eform_restriction_settings[editor_mode]" value="1"
                                <?php checked($options['editor_mode'] ?? 0, 1); ?>>
                            <span class="eform-slider"></span>
                        </label>
                        <strong>Restrict WordPress to eForm Workspace (Non-Admin Users)</strong>
                        <div class="eform-desc">
                            Creates a simplified workspace where non-administrator users
                            can only access eForm features.
                            <ul class="eform-checklist">
                                <li>eForm menu visible</li>
                                <li>Dashboard redirects to eForm Dashboard</li>
                                <li>Profile menu hidden</li>
                                <li>Posts menu hidden</li>
                                <li>Media menu hidden</li>
                                <li>Pages menu hidden</li>
                                <li>Comments menu hidden</li>
                                <li>Tools menu hidden</li>
                                <li>WordPress admin bar hidden</li>
                                <li>WordPress logo removed</li>
                                <li>Quick-create shortcuts removed</li>
                                <li>Direct URL access blocked</li>
                                <li>Unauthorized pages redirect to eForm</li>
                            </ul>
                            <div class="eform-recommend">
                                Recommended for multi-user environments where users
                                should only access eForm functionality.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Dashboard -->
                <div class="eform-card" data-card="dashboard">
                    <h2>
                        <span class="dashicons dashicons-chart-bar"></span>
                        Dashboard & Statistics
                    </h2>
                    <div class="eform-option">
                        <label class="eform-toggle">
                            <input type="checkbox" name="eform_restriction_settings[restrict_dashboard]" value="1"
                                <?php checked($options['restrict_dashboard'] ?? 0, 1); ?>>
                            <span class="eform-slider"></span>
                        </label>
                        <strong>Restrict Dashboard (Editor Role)</strong>
                        <div class="eform-desc">
                            Show only statistics related to forms assigned to the logged-in user.
                            <ul>
                                <li>eForm Dashboard</li>
                                <li>Submission counts</li>
                                <li>Form statistics</li>
                                <li>Summary widgets</li>
                            </ul>
                            <div class="eform-recommend">
                                Recommended for multi-user environments.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Submissions -->
                <div class="eform-card" data-card="submissions">
                    <h2>
                        <span class="dashicons dashicons-feedback"></span>
                        Submission Access
                    </h2>
                    <div class="eform-option">
                        <label class="eform-toggle">
                            <input type="checkbox" name="eform_restriction_settings[restrict_submissions]" value="1"
                                <?php checked($options['restrict_submissions'] ?? 0, 1); ?>>
                            <span class="eform-slider"></span>
                        </label>
                        <strong>Restrict Form Submissions</strong>
                        <div class="eform-desc">
                            Users can view only submissions from forms assigned to them.
                            <ul>
                                <li>View All Submissions</li>
                                <li>View Individual Submission</li>
                                <li>Submission Search</li>
                            </ul>
                            <div class="eform-recommend">
                                Recommended to isolate user data.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Reports -->
                <div class="eform-card" data-card="reports">
                    <h2>
                        <span class="dashicons dashicons-analytics"></span>
                        Reports & Analytics
                    </h2>
                    <div class="eform-option">
                        <label class="eform-toggle">
                            <input type="checkbox" name="eform_restriction_settings[restrict_reports]" value="1"
                                <?php checked($options['restrict_reports'] ?? 0, 1); ?>>
                            <span class="eform-slider"></span>
                        </label>
                        <strong>Restrict Reports Access</strong>
                        <div class="eform-desc">
                            Limit reports and analytics to owned forms only.
                            <ul>
                                <li>Report Builder</li>
                                <li>Charts & Graphs</li>
                                <li>Analytics Reports</li>
                            </ul>
                            <div class="eform-recommend">
                                Recommended to prevent cross-user reporting.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Export -->
                <div class="eform-card" data-card="exports">
                    <h2>
                        <span class="dashicons dashicons-download"></span>
                        Export Controls
                    </h2>
                    <div class="eform-option">
                        <label class="eform-toggle">
                            <input type="checkbox" name="eform_restriction_settings[restrict_exports]" value="1"
                                <?php checked($options['restrict_exports'] ?? 0, 1); ?>>
                            <span class="eform-slider"></span>
                        </label>
                        <strong>Restrict CSV & Report Exports</strong>
                        <div class="eform-desc">
                            Allow exporting data only from user-owned forms.
                            <ul>
                                <li>CSV Export</li>
                                <li>Report Export</li>
                                <li>Bulk Export Tools</li>
                            </ul>
                            <div class="eform-recommend">
                                Recommended for secure data control.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Payments -->
                <div class="eform-card" data-card="payments">
                    <h2>
                        <span class="dashicons dashicons-cart"></span>
                        Payments
                    </h2>
                    <div class="eform-option">
                        <label class="eform-toggle">
                            <input type="checkbox" name="eform_restriction_settings[restrict_payments]" value="1"
                                <?php checked($options['restrict_payments'] ?? 0, 1); ?>>
                            <span class="eform-slider"></span>
                        </label>
                        <strong>Restrict Payment Records</strong>
                        <div class="eform-desc">
                            Display payment records only for owned forms.
                            <ul>
                                <li>Payment Listing</li>
                                <li>Transaction History</li>
                                <li>Payment Reports</li>
                            </ul>
                            <div class="eform-recommend">
                                Recommended when payment forms are used.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Import -->
                <div class="eform-card" data-card="imports">
                    <h2>
                        <span class="dashicons dashicons-upload"></span>
                        Import & Migration
                    </h2>
                    <div class="eform-option">
                        <label class="eform-toggle">
                            <input type="checkbox" name="eform_restriction_settings[restrict_import]" value="1"
                                <?php checked($options['restrict_import'] ?? 0, 1); ?>>
                            <span class="eform-slider"></span>
                        </label>
                        <strong>Restrict Import / Export Tools</strong>
                        <div class="eform-desc">
                            Prevent importing/exporting forms created by other users.
                            <ul>
                                <li>Form Import</li>
                                <li>Form Export</li>
                                <li>Form Migration</li>
                            </ul>
                            <div class="eform-recommend">
                                Recommended in shared environments.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Feature Visibility -->
                <div class="eform-card" data-card="feature-visibility">
                    <h2>
                        <span class="dashicons dashicons-visibility"></span>
                        Feature Visibility
                    </h2>
                    <div class="eform-option">
                        <label class="eform-toggle">
                            <input type="checkbox" name="eform_restriction_settings[hide_editor_features]" value="1"
                                <?php checked($options['hide_editor_features'] ?? 1, 1); ?>>
                            <span class="eform-slider"></span>
                        </label>
                        <strong>Hide eForm feature pages for editor role</strong>
                        <div class="eform-desc">
                            When enabled, editors will not see the <code>About</code>, <code>Settings</code>, or <code>Payments</code> pages, and the <code>Payment Form</code> section in the new form builder will be hidden too.
                            <div class="eform-recommend">
                                Transparency note: on the form edit screen, the <code>Integration</code>, <code>Core Integration</code>, and <code>Payment</code> sections are also hidden for editor users, and direct hash links to those sections are cleared automatically.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Public URL Protection -->
                <div class="eform-card" data-card="public-urls">
                    <h2>
                        <span class="dashicons dashicons-admin-links"></span>
                        Public Form URLs
                    </h2>
                    <div class="eform-option">
                        <label class="eform-toggle">
                            <input type="checkbox" name="eform_restriction_settings[protect_public_form_urls]" value="1"
                                <?php checked($options['protect_public_form_urls'] ?? 1, 1); ?>>
                            <span class="eform-slider"></span>
                        </label>
                        <strong>Protect public form URLs with ownership checks</strong>
                        <div class="eform-desc">
                            Keeps the public <code>/secure-form/{slug}/{id}/</code> URL tied to the owning user, redirects to the canonical slug, and blocks ID swapping attempts.
                            <div class="eform-recommend">
                                Recommended to keep enabled unless you intentionally want public form access.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Plugin Uninstall Cleanup -->
                <div class="eform-card" data-card="uninstall">
                    <h2>
                        <span class="dashicons dashicons-trash"></span>
                        Uninstall Cleanup
                    </h2>
                    <div class="eform-option">
                        <label class="eform-toggle">
                            <input type="checkbox" name="eform_restriction_settings[delete_data_on_uninstall]" value="1"
                                <?php checked($options['delete_data_on_uninstall'] ?? 0, 1); ?>>
                            <span class="eform-slider"></span>
                        </label>
                        <strong>Delete the ownership table when the plugin is uninstalled</strong>
                        <div class="eform-desc">
                            Turn this on only if you want the plugin to remove the plugin table during uninstall.
                            <ul>
                                <li>Enabled: uninstall drops ownership data</li>
                                <li>Disabled: uninstall keeps the table and stored data</li>
                            </ul>
                            <div class="eform-recommend">
                                Recommended to leave off unless you are sure you want a full cleanup.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="eform-form-actions">
                <?php submit_button('Save Settings', 'primary large'); ?>
            </div>
        </form>
    </div>
<?php
}
