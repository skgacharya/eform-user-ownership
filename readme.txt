=== eForm User Ownership ===
Contributors: Sunil Acharya
Tags: eform, ownership, access control, admin, forms
Requires at least: 5.8
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 2.16
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Restrict eForm access by form ownership so users can only see and manage the forms assigned to them.

== Description ==

eForm User Ownership adds a lightweight ownership layer on top of eForm - WordPress Form Builder.

Features:

* Assign form ownership when a form is created.
* Restrict eForm admin pages to the owning user.
* Hide unowned forms from lists and dropdowns.
* Support editor lockdown mode for cleaner admin access.
* Keep access checks on the server side where possible.

This plugin is designed to work with eForm - WordPress Form Builder (wp-fsqm-pro).

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin through the WordPress Plugins screen.
3. Make sure eForm - WordPress Form Builder is installed and active.
4. Configure the settings under the eForm User Ownership menu in wp-admin.

== Screenshots ==

1. Dashboard and form restriction controls.
2. Editor lockdown mode for eForm-only access.
3. Ownership-based access rules in wp-admin.

== Frequently Asked Questions ==

= Does this plugin work without eForm? =

No. This plugin depends on eForm - WordPress Form Builder.

= What license is this plugin released under? =

This plugin is released under GPL-2.0-or-later.

== Changelog ==

= 2.8 =

* Added menu hiding and direct-access blocking for selected eForm pages on non-admin accounts.
* Added a setting to hide the Payment Form section in the new form builder.
* Removed the visible payments-disabled notice so blocked features fail quietly.

= 2.9 =

* Added configurable public form URL protection to prevent slug and ID tampering.
* Added hooks for overriding public form URLs.
* Kept the preview replacement aligned with the secure public URL helper.

= 2.16 =
* Removed the manual Ownership Recovery section and kept automatic ownership syncing as the primary flow.

= 2.15 =
* Removed the custom secure path setting and kept the secure public route fixed.

= 2.14 =
* Fix ownership syncing for forms created through the New Form wizard.

= 2.13 =

* Switched protected public form access to the custom secure URL base while keeping ownership checks in place.
* Added direct rendering for protected public forms.

= 2.7 =

* Added an uninstall setting so administrators can choose whether the ownership table is removed during uninstall.
* Kept stored data when uninstall cleanup is disabled.

= 2.6 =

* Added ownership enforcement and safer admin access controls.
* Added GPL license metadata and package license file.
* Improved sanitization, redirect handling, and query filtering safeguards.

== Upgrade Notice ==

= 2.13 =

This release switches protected form access to the custom secure URL base and direct rendering.
