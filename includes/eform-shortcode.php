<?php
if (!defined('ABSPATH')) exit;
/* =========================================
   Secure Shortcode
========================================= */
add_shortcode(
   'eform_secure',
   'eform_secure_shortcode'
);
function eform_secure_shortcode($atts)
{
   $form_id =
      absint(
         $atts['form_id'] ?? 0
      );
   if (!$form_id)
      return 'Invalid form';
   if (!eform_is_owner($form_id) && !eform_user_is_admin())
      return 'Form not found';
   /* Load original form */
   return do_shortcode(
      '[ipt_fsqm_form id="' .
         $form_id .
         '"]'
   );
}
