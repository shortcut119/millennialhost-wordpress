<?php
/**
 * VPS location tabs markup. Driven by Whmcs_Location_Registry (admin settings).
 * Used by [whmcs_vps_tabs] shortcode and vps-template.php.
 *
 * @var array  $vps_locations From Whmcs_Location_Registry::get_locations('vps')
 * @var string $uploads_url   Base URL for flag images
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="skyrise_company-vps-tabs-wrapper">
    <?php
    $tab_index   = 0;
    $loc_count   = count( $vps_locations );
    $show_more   = $loc_count > 3;
    $expand_svg  = '<svg class="skyrise_company-vps-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path></svg>';
    $collapse_svg = '<svg class="skyrise_company-vps-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14h6v6M20 10h-6V4M14 10l7-7M3 21l7-7"></path></svg>';
    ?>
    <!-- Desktop tabs (horizontal) -->
    <div class="skyrise_company-vps-desktop-tabs">
        <?php
        $tab_index = 0;
        foreach ( $vps_locations as $loc_key => $loc ) :
            $label    = ! empty( $loc['country'] ) ? $loc['country'] : ( ! empty( $loc['city'] ) ? $loc['city'] : str_replace( '_', ' ', $loc_key ) );
            $tab_id   = 'skyrise_company-vps-' . sanitize_html_class( $loc_key );
            $flag     = ! empty( $loc['flag'] ) ? $loc['flag'] : $loc_key;
            $flag_ext = ( strpos( $flag, '.' ) !== false ) ? '' : '.png';
            $flag_url = esc_url( $uploads_url . '/' . $flag . $flag_ext );
            $active   = $tab_index === 0 ? ' skyrise_company-vps-active' : '';
            ?>
            <button type="button" class="skyrise_company-vps-tab<?php echo esc_attr( $active ); ?>" data-tab="<?php echo esc_attr( $tab_id ); ?>">
                <span class="skyrise_company-vps-flag-icon" title="<?php echo esc_attr( $label ); ?>">
                    <img src="<?php echo esc_url( $flag_url ); ?>" alt="<?php echo esc_attr( $label ); ?>" loading="lazy">
                </span>
                <?php echo esc_html( $label ); ?>
            </button>
            <?php
            $tab_index++;
        endforeach;
        ?>
    </div>

    <!-- Mobile tabs (vertical, with show more) -->
    <div class="skyrise_company-vps-mobile-tabs">
        <?php
        $tab_index = 0;
        foreach ( $vps_locations as $loc_key => $loc ) :
            $label    = ! empty( $loc['country'] ) ? $loc['country'] : ( ! empty( $loc['city'] ) ? $loc['city'] : str_replace( '_', ' ', $loc_key ) );
            $tab_id   = 'skyrise_company-vps-' . sanitize_html_class( $loc_key );
            $flag     = ! empty( $loc['flag'] ) ? $loc['flag'] : $loc_key;
            $flag_ext = ( strpos( $flag, '.' ) !== false ) ? '' : '.png';
            $flag_url = esc_url( $uploads_url . '/' . $flag . $flag_ext );
            $active   = $tab_index === 0 ? ' skyrise_company-vps-active' : '';
            $hidden   = $show_more && $tab_index >= 3 ? ' skyrise_company-vps-hidden-tab' : '';
            ?>
            <button type="button" class="skyrise_company-vps-tab<?php echo esc_attr( $active . $hidden ); ?>" data-tab="<?php echo esc_attr( $tab_id ); ?>">
                <span class="skyrise_company-vps-flag-icon" title="<?php echo esc_attr( $label ); ?>">
                    <img src="<?php echo esc_url( $flag_url ); ?>" alt="<?php echo esc_attr( $label ); ?>" loading="lazy">
                </span>
                <?php echo esc_html( $label ); ?>
            </button>
            <?php
            $tab_index++;
        endforeach;
        ?>
        <?php if ( $show_more ) : ?>
        <button type="button" class="skyrise_company-vps-show-more" id="skyrise_company-vps-showMore" aria-expanded="false">
            Tap to show more <?php echo $expand_svg; ?>
        </button>
        <?php endif; ?>
    </div>

    <div class="skyrise_company-vps-tabs-content">
        <?php
        $tab_index = 0;
        foreach ( $vps_locations as $loc_key => $loc ) :
            $tab_id      = 'skyrise_company-vps-' . sanitize_html_class( $loc_key );
            $group_ids   = ! empty( $loc['group_ids'] ) && is_array( $loc['group_ids'] ) ? $loc['group_ids'] : array();
            $primary_grp = ! empty( $group_ids ) ? ( is_numeric( $group_ids[0] ) ? $group_ids[0] : $group_ids[0] ) : '';
            $active      = $tab_index === 0 ? ' skyrise_company-vps-active' : '';
            $tab_flag    = ! empty( $loc['flag'] ) ? $loc['flag'] : $loc_key;
            ?>
            <div id="<?php echo esc_attr( $tab_id ); ?>" class="skyrise_company-vps-tab-content<?php echo esc_attr( $active ); ?>">
                <div class="pricing-plan-template pricing-plan-template-desktop" style="display: none;">
                    <div class="skyrise_company-vps-plan-card">
                        <div class="pricing-plan-title"><h2 class="elementor-heading-title"></h2></div>
                        <div class="pricing-plan-price"><h2 class="elementor-heading-title"></h2></div>
                        <p class="vps-plan-billing-period"></p>
                        <div class="pricing-plan-deploy-button"><a href="#" class="elementor-button">Configure</a></div>
                        <div class="vps-plan-specs">
                            <div class="pricing-plan-cpu-list"><span class="vps-spec-icon vps-spec-icon-cpu" aria-hidden="true"></span><span class="elementor-icon-list-text">CPU: </span></div>
                            <div class="pricing-plan-storage-list"><span class="vps-spec-icon vps-spec-icon-storage" aria-hidden="true"></span><span class="elementor-icon-list-text">Storage: </span></div>
                            <div class="pricing-plan-ram-list"><span class="vps-spec-icon vps-spec-icon-ram" aria-hidden="true"></span><span class="elementor-icon-list-text">RAM: </span></div>
                            <div class="pricing-plan-bandwidth-list"><span class="vps-spec-icon vps-spec-icon-bandwidth" aria-hidden="true"></span><span class="elementor-icon-list-text">Bandwidth: </span></div>
                        </div>
                    </div>
                </div>
                <?php if ( ! empty( $primary_grp ) ) : ?>
                <div class="whmcs-plans-api-wrapper">
                    <?php echo do_shortcode( '[whmcs_plans_api group_id="' . esc_attr( $primary_grp ) . '" loading_ui="minimal"]' ); ?>
                </div>
                <?php endif; ?>
                <div id="pricing-plans" class="skyrise_company-plans-container skyrise_company-plans-desktop skyrise_company-vps-plans-grid"></div>
            </div>
            <?php
            $tab_index++;
        endforeach;
        ?>
    </div>
</div>

<?php if ( empty( $vps_locations ) ) : ?>
<p class="whmcs-vps-no-locations">No VPS locations configured. Add locations in <a href="<?php echo esc_url( admin_url( 'options-general.php?page=whmcs-plans-settings' ) ); ?>">WHMCS Plans Settings → Location Management</a>, set Page Types to VPS, and save.</p>
<?php endif; ?>
