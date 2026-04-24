<?php
if (!defined("ABSPATH")) {
    exit();
}
/* =========================================
   Hide Update Notices (Editors Only)
========================================= */
add_action('admin_init', function () {
    if (
        eform_user_is_editor()
    ) {
        remove_action(
            'admin_notices',
            'update_nag',
            3
        );
        remove_action(
            'network_admin_notices',
            'update_nag',
            3
        );
        add_filter(
            'pre_site_transient_update_core',
            '__return_null'
        );
    }
});
add_action('admin_head', function () {
    if (
        eform_user_is_editor()
    ) {
        echo '<style>
        .notice.notice-warning.update-nag.inline {
            display:none !important;
        }
        </style>';
    }
});
/* =========================================
   Block Direct Edit URL (Editors Only)
========================================= */
add_action('admin_init', function () {
    if (
        !eform_user_is_editor()
    )
        return;
    if (
        isset($_GET['page'])
        &&
        sanitize_key(wp_unslash($_GET['page'])) === 'ipt_fsqm_view_submission'
        &&
        isset($_GET['edit'])
    ) {
        $redirect =
            admin_url(
                'admin.php?page=ipt_fsqm_view_all_submissions'
            );
        $redirect =
            add_query_arg(
                'eform_forbidden',
                '1',
                $redirect
            );
        wp_safe_redirect($redirect);
        exit;
    }
});
/* =========================================
   Show Permission Notice
========================================= */
add_action('admin_notices', function () {
    if (
        !eform_user_is_editor()
    )
        return;
    if (isset($_GET['eform_forbidden'])) {
        echo '<div class="notice notice-error is-dismissible">
        <p>You do not have permission to edit this submission.</p>
        </div>';
    }
});
/* =========================================
   Remove UI Buttons (Editors Only)
========================================= */
add_action('admin_footer', function () {
    if (
        !eform_user_is_editor()
    )
        return;
?>
    <script>
        document.addEventListener(
            "DOMContentLoaded",
            function() {
                /* Remove Copy/Delete only */
                ['copy', 'delete']
                .forEach(function(type) {
                    document
                        .querySelectorAll(
                            'span.' + type
                        )
                        .forEach(function(el) {
                            let next =
                                el.nextSibling;
                            if (
                                next &&
                                next.nodeType === 3 &&
                                next.textContent.includes('|')
                            ) {
                                next.remove();
                            }
                            el.remove();
                        });
                });
                /* Remove Add New */
                document
                    .querySelectorAll(
                        '.add-new-h2,.page-title-action'
                    )
                    .forEach(function(el) {
                        el.remove();
                    });
            });
    </script>
    <style>
        .add-new-h2,
        .page-title-action {
            display: none !important;
        }
    </style>
<?php
});
/* =========================================
   Editor Workspace Mode (Non-Admin Only)
========================================= */
/*********** Helper: Check if Editor Mode is active **********/
function eform_editor_mode_enabled()
{
    $options = get_option('eform_restriction_settings', array());
    return !empty($options['editor_mode']) &&
        !eform_user_is_admin();
}
/*********** Hide Default WordPress Menus **********/
add_action('admin_menu', function () {
    if (!eform_editor_mode_enabled()) {
        return;
    }
    $menus_to_remove = ['index.php', 'profile.php', 'edit.php', 'upload.php', 'edit.php?post_type=page', 'edit-comments.php', 'tools.php'];
    foreach ($menus_to_remove as $menu) {
        remove_menu_page($menu);
    }
}, 999);
/*********** Redirect Blocked Pages + Dashboard **********/
add_action('admin_init', function () {
    if (!eform_editor_mode_enabled()) {
        return;
    }
    global $pagenow;
    $blocked_pages = ['index.php', 'profile.php', 'edit.php', 'post-new.php', 'upload.php', 'media-new.php', 'edit-comments.php', 'tools.php'];
    if (in_array($pagenow, $blocked_pages, true)) {
        wp_safe_redirect(
            admin_url('admin.php?page=ipt_fsqm_dashboard')
        );
        exit;
    }
    /*********** Screen-level protection **********/
    if (function_exists('get_current_screen')) {
        $screen = get_current_screen();
        if ($screen) {
            $blocked_screens = ['edit-post', 'upload', 'edit-page', 'edit-comments'];
            if (in_array($screen->id, $blocked_screens, true)) {
                wp_safe_redirect(admin_url('admin.php?page=ipt_fsqm_dashboard'));
                exit;
            }
        }
    }
});
/*********** Clean Admin Top Bar **********/
add_action('admin_bar_menu', function ($wp_admin_bar) {
    if (!eform_editor_mode_enabled()) {
        return;
    }
    $nodes_to_remove = ['wp-logo', 'comments', 'new-content', 'updates', 'customize', 'themes'];
    foreach ($nodes_to_remove as $node) {
        $wp_admin_bar->remove_node($node);
    }
}, 999);
/*********** Hide Admin Bar Completely **********/
add_action('after_setup_theme', function () {
    if (!eform_editor_mode_enabled()) {
        return;
    }
    show_admin_bar(false);
});
