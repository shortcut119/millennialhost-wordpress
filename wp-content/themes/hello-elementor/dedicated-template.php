    <?php 
/**
 * Template Name: Dedicated Servers (Dynamic Locations)
 * Description: Dedicated server plans with locations from admin. Add/edit in Settings → WHMCS Plans → Location Management.
 *
 * Locations are loaded dynamically from admin settings. Add locations with page type "Dedicated"
 * and click Save Settings to add countries to this page. USA locations are automatically grouped
 * under a single "USA" tab.
 *
 * For Elementor pages: use [whmcs_dedicated_tabs] shortcode or the WHMCS Dedicated Tabs widget
 * instead of this full template.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

if ( function_exists( 'whmcs_render_dedicated_tabs' ) ) {
    echo whmcs_render_dedicated_tabs();
} else {
    echo '<p>WHMCS Plans plugin required. Add locations in <a href="' . esc_url( admin_url( 'options-general.php?page=whmcs-plans-settings' ) ) . '">Settings &rarr; WHMCS Plans</a>.</p>';
}

get_footer();
