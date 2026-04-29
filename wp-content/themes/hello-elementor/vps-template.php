<?php
/**
 * Template Name: VPS Hosting (Dynamic Locations)
 * Description: VPS plans with locations from admin. Add/edit in Settings → WHMCS Plans → Location Management.
 *
 * Locations are loaded dynamically from admin settings. Add locations with page type "VPS"
 * and click Save Settings to add countries to this page.
 *
 * For Elementor pages: use [whmcs_vps_tabs] shortcode instead of this full template.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

if ( function_exists( 'whmcs_render_vps_tabs' ) ) {
    echo whmcs_render_vps_tabs();
} else {
    echo '<p>WHMCS Plans plugin required. Add locations in <a href="' . esc_url( admin_url( 'options-general.php?page=whmcs-plans-settings' ) ) . '">Settings → WHMCS Plans</a>.</p>';
}

get_footer();
