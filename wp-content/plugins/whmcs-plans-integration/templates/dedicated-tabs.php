<?php
/**
 * Dedicated server location tabs markup. Driven by Whmcs_Location_Registry (admin settings).
 * Used by [whmcs_dedicated_tabs] shortcode and dedicated-template.php.
 * Structure matches what dedicated-script.js expects (data-tab, ids, classes).
 *
 * USA locations (country = "USA") are grouped under a single "USA" tab so that the
 * existing city sub-filter (All / Chicago / Dallas / …) continues to work. Each USA
 * city's WHMCS group is loaded via a separate AJAX container.
 *
 * @var array  $dedicated_locations From Whmcs_Location_Registry::get_locations('dedicated')
 * @var string $uploads_url         Base URL for flag images (tab navigation)
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ------------------------------------------------------------------
// 1. Group locations: all "USA" entries under one tab, others standalone
// ------------------------------------------------------------------
$usa_locations   = array();
$other_locations = array();

foreach ( $dedicated_locations as $loc_key => $loc ) {
    $country = isset( $loc['country'] ) ? strtolower( trim( $loc['country'] ) ) : '';
    if ( in_array( $country, array( 'usa', 'united states', 'united states of america' ), true ) ) {
        $usa_locations[ $loc_key ] = $loc;
    } else {
        $other_locations[ $loc_key ] = $loc;
    }
}

// ------------------------------------------------------------------
// 2. Build ordered tab list
// ------------------------------------------------------------------
$tabs = array();

if ( ! empty( $usa_locations ) ) {
    $usa_group_ids = array();
    $usa_flag      = 'usa';
    foreach ( $usa_locations as $loc ) {
        if ( ! empty( $loc['flag'] ) && 'usa' === $usa_flag ) {
            $usa_flag = $loc['flag'];
        }
        if ( ! empty( $loc['group_ids'] ) && is_array( $loc['group_ids'] ) ) {
            foreach ( $loc['group_ids'] as $gid ) {
                if ( '' === $gid || null === $gid ) {
                    continue;
                }
                $gid_str = (string) $gid;
                if ( ! in_array( $gid_str, $usa_group_ids, true ) ) {
                    $usa_group_ids[] = $gid_str;
                }
            }
        }
    }
    $tabs['usa'] = array(
        'id'        => 'skyrise_company-dedicated-usa',
        'label'     => 'USA',
        'flag'      => $usa_flag,
        'group_ids' => $usa_group_ids,
    );
}

foreach ( $other_locations as $loc_key => $loc ) {
    $raw_ids = ! empty( $loc['group_ids'] ) && is_array( $loc['group_ids'] ) ? $loc['group_ids'] : array();
    $group_ids = array();
    foreach ( $raw_ids as $gid ) {
        if ( '' === $gid || null === $gid ) {
            continue;
        }
        $gid_str = (string) $gid;
        if ( ! in_array( $gid_str, $group_ids, true ) ) {
            $group_ids[] = $gid_str;
        }
    }
    $tabs[ $loc_key ] = array(
        'id'        => 'skyrise_company-dedicated-' . sanitize_html_class( $loc_key ),
        'label'     => ! empty( $loc['country'] ) ? $loc['country'] : ( ! empty( $loc['city'] ) ? $loc['city'] : ucwords( str_replace( '_', ' ', $loc_key ) ) ),
        'flag'      => ! empty( $loc['flag'] ) ? $loc['flag'] : $loc_key,
        'group_ids' => $group_ids,
    );
}

$tab_count = count( $tabs );
$show_more = $tab_count > 4;

$expand_svg  = '<svg class="skyrise_company-dedicated-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path></svg>';

$card_assets_url = $uploads_url;

// Build card flag URL map from ALL locations (dedicated + vps) so every country flag resolves
$all_locs_for_flags = class_exists( 'Whmcs_Location_Registry' ) ? Whmcs_Location_Registry::get_locations() : $dedicated_locations;
$card_flag_map = array();
$flag_country_keywords = array(
    'usa'         => array( 'usa', 'united states', 'united states of america' ),
    'netherlands' => array( 'netherlands', 'holland' ),
    'uk'          => array( 'uk', 'united kingdom', 'britain', 'england' ),
    'hongkong'    => array( 'hong kong', 'hongkong' ),
    'norway'      => array( 'norway' ),
    'switzerland' => array( 'switzerland', 'swiss' ),
);
foreach ( $all_locs_for_flags as $loc_key => $loc ) {
    $loc_country = isset( $loc['country'] ) ? strtolower( trim( $loc['country'] ) ) : '';
    $loc_flag    = ! empty( $loc['flag'] ) ? $loc['flag'] : $loc_key;
    $loc_flag_ext = ( strpos( $loc_flag, '.' ) !== false ) ? '' : '.png';
    $loc_flag_url = esc_url( $uploads_url . '/' . $loc_flag . $loc_flag_ext );

    foreach ( $flag_country_keywords as $map_key => $keywords ) {
        if ( empty( $card_flag_map[ $map_key ] ) && in_array( $loc_country, $keywords, true ) ) {
            $card_flag_map[ $map_key ] = $loc_flag_url;
        }
    }
}

// Intel / Ryzen CPU logos — configurable via admin settings (path or full URL)
$intel_image_url = '';
$ryzen_image_url = '';
foreach ( array( 'intel' => 'intel_image_path', 'ryzen' => 'ryzen_image_path' ) as $_cpu_key => $_opt_key ) {
    if ( ! empty( $options[ $_opt_key ] ) ) {
        $val = trim( $options[ $_opt_key ] );
        if ( preg_match( '#^https?://#i', $val ) ) {
            ${$_cpu_key . '_image_url'} = esc_url( $val );
        } else {
            ${$_cpu_key . '_image_url'} = esc_url( $uploads_baseurl . '/' . ltrim( $val, '/' ) );
        }
    }
}
$intel_image_url  = apply_filters( 'whmcs_dedicated_intel_image_url', $intel_image_url );
$ryzen_image_url  = apply_filters( 'whmcs_dedicated_ryzen_image_url', $ryzen_image_url );
?>
<div class="skyrise_company-dedicated-tabs-wrapper">
    <!-- ============================================ -->
    <!-- QUICK FILTER + LOCATION (single row)         -->
    <!-- ============================================ -->
    <div class="skyrise_company-dedicated-filter-bar">
        <div class="skyrise_company-dedicated-location-col">
            <div class="skyrise_company-dedicated-section-label">Location</div>
            <div class="skyrise_company-dedicated-tabs-nav">
                <?php
                $tab_index = 0;
                foreach ( $tabs as $tab_key => $tab ) :
                    $flag     = $tab['flag'];
                    $flag_ext = ( strpos( $flag, '.' ) !== false ) ? '' : '.png';
                    $flag_url = esc_url( $uploads_url . '/' . $flag . $flag_ext );
                    $active   = 0 === $tab_index ? ' skyrise_company-dedicated-active' : '';
                    $hidden   = $show_more && $tab_index >= 4 ? ' skyrise_company-dedicated-hidden-tab' : '';
                ?>
                <div class="skyrise_company-dedicated-tab<?php echo esc_attr( $active . $hidden ); ?>" data-tab="<?php echo esc_attr( $tab['id'] ); ?>">
                    <img src="<?php echo $flag_url; ?>" alt="<?php echo esc_attr( $tab['label'] ); ?> Flag" class="skyrise_company-dedicated-flag" loading="lazy">
                    <?php echo esc_html( $tab['label'] ); ?>
                </div>
                <?php
                    $tab_index++;
                endforeach;
                ?>
                <?php if ( $show_more ) : ?>
                <div class="skyrise_company-dedicated-tab skyrise_company-dedicated-show-more" id="skyrise_company-dedicated-showMore">
                    Tap to show more <?php echo $expand_svg; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="skyrise_company-dedicated-filter-col">
            <div class="skyrise_company-dedicated-section-label">Quick Filter</div>
            <div class="skyrise_company-dedicated-quick-filters">
                <button class="skyrise_company-filter-btn active" data-filter="all">All Plans</button>
                <button class="skyrise_company-filter-btn" data-filter="skyrise_company-big-storage">Big Storage</button>
                <button class="skyrise_company-filter-btn" data-filter="skyrise_company-10-gbps">10 Gbps+</button>
                <button class="skyrise_company-filter-btn" data-filter="skyrise_company-processor">Performance</button>
                <button class="skyrise_company-filter-btn filter-hidden-tab" data-filter="skyrise_company-memory">Memory</button>
                <button class="skyrise_company-filter-btn filter-hidden-tab" data-filter="skyrise_company-budget">Budget</button>
                <button class="skyrise_company-filter-btn filter-hidden-tab" data-filter="skyrise_company-gpu">GPU/AI</button>
            </div>
            <button type="button" class="skyrise_company-filter-btn skyrise_company-filter-show-more" id="skyrise_company-filter-showMore" aria-expanded="false">
                Tap to show more <svg class="skyrise_company-filter-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path></svg>
            </button>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- TAB CONTENT                                  -->
    <!-- ============================================ -->
    <div class="skyrise_company-dedicated-tabs-content">
        <?php
        $tab_index = 0;
        foreach ( $tabs as $tab_key => $tab ) :
            $active = 0 === $tab_index ? ' skyrise_company-dedicated-active' : '';
        ?>
        <div id="<?php echo esc_attr( $tab['id'] ); ?>" class="skyrise_company-dedicated-tab-content<?php echo esc_attr( $active ); ?>">

            <?php if ( 'usa' === $tab_key && ! empty( $usa_locations ) ) : ?>
            <h3 class="skyrise_company-dedicated-plans-heading" id="cityHeading">Plans available in All</h3>
            <div class="skyrise_company-city-filter-wrapper">
                <?php
                foreach ( $usa_locations as $u_key => $u_loc ) :
                    if ( ! empty( $u_loc['multi_location'] ) ) {
                        continue;
                    }
                    $city_name = ! empty( $u_loc['city'] ) ? $u_loc['city'] : ucwords( str_replace( '_', ' ', preg_replace( '/^usa[_-]/i', '', $u_key ) ) );
                    $city_for_slug = preg_replace( '/,.*$/', '', $city_name );
                    $city_slug = strtolower( preg_replace( '/[^a-z0-9\s]/i', '', trim( $city_for_slug ) ) );
                    $city_slug = preg_replace( '/\s+/', '-', $city_slug );
                    $city_slug = preg_replace( '/-+/', '-', trim( $city_slug, '-' ) );
                    $city_filter = 'usa-' . $city_slug;
                ?>
                <button class="skyrise_company-city-filter-btn" data-city-filter="<?php echo esc_attr( $city_filter ); ?>"><?php echo esc_html( $city_name ); ?></button>
                <?php endforeach; ?>
            </div>
            <?php else : ?>
            <h3 class="skyrise_company-dedicated-plans-heading">Plans available in <?php echo esc_html( $tab['label'] ); ?></h3>
            <?php endif; ?>

            <div class="skyrise_company-plans-table">

            <!-- Spec header row: CPU | Bandwidth | RAM | Storage | Price -->
            <div class="pricing-plans-header-row">
                <div class="pricing-plans-header-inner">
                    <div class="pricing-header-cpu">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M9 9h6v6H9z"/><path d="M9 2v2M15 2v2M9 20v2M15 20v2M2 9h2M2 15h2M20 9h2M20 15h2"/></svg>
                        <span>CPU</span>
                    </div>
                    <div class="pricing-header-bandwidth">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/><path d="M12 5v4M12 15v4M7 12h4M13 12h4"/></svg>
                        <span>Bandwidth</span>
                    </div>
                    <div class="pricing-header-ram">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="1"/><path d="M6 10h1M6 14h1M9 10h1M9 14h1M12 10h1M12 14h1M15 10h1M15 14h1M18 10h1M18 14h1"/></svg>
                        <span>RAM</span>
                    </div>
                    <div class="pricing-header-storage">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="1"/><path d="M6 6V4a2 2 0 012-2h8a2 2 0 012 2v2"/><path d="M6 18v2a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                        <span>Storage</span>
                    </div>
                    <div class="pricing-header-price">
                        <span>Price</span>
                    </div>
                </div>
                <div class="pricing-header-action"></div>
            </div>

            <!-- Desktop card template (cloned by dedicated-script.js) -->
            <div class="pricing-plan-template-desktop" style="display: none;">
                <div class="skyrise_company-plan-content">
                    <div class="pricing-plan-main">
                        <div class="pricing-plan-header">
                            <div class="pricing-plan-brand">
                                <?php if ( $intel_image_url ) : ?>
                                <img class="pricing-plan-intel-img" src="<?php echo $intel_image_url; ?>" alt="Intel CPU">
                                <?php else : ?>
                                <img class="pricing-plan-intel-img" src="" alt="Intel CPU" style="display:none">
                                <?php endif; ?>
                                <?php if ( $ryzen_image_url ) : ?>
                                <img class="pricing-plan-ryzen-img" src="<?php echo $ryzen_image_url; ?>" alt="Ryzen CPU">
                                <?php else : ?>
                                <img class="pricing-plan-ryzen-img" src="" alt="Ryzen CPU" style="display:none">
                                <?php endif; ?>
                                <div class="pricing-plan-cpu"><h2 class="elementor-heading-title"></h2></div>
                            </div>
                            <div class="pricing-plan-bandwidth"><h2 class="elementor-heading-title"></h2></div>
                            <div class="pricing-plan-ram"><h2 class="elementor-heading-title"></h2></div>
                            <div class="pricing-plan-storage"><h2 class="elementor-heading-title"></h2></div>
                            <div class="pricing-plan-price"><h2 class="elementor-heading-title"></h2></div>
                        </div>
                        <div class="pricing-plan-meta-row">
                            <div class="skyrise_company-tag-memory">Memory</div>
                            <div class="skyrise_company-tag-processor">Processor</div>
                            <div class="skyrise_company-tag-big-storage">Storage</div>
                            <div class="skyrise_company-tag-budget">Budget</div>
                            <div class="skyrise_company-tag-10-gbps">10 Gbps+</div>
                            <div class="skyrise_company-tag-gpu">GPU</div>
                            <div class="pricing-plan-cpu-score"><h2 class="elementor-heading-title"></h2></div>
                            <span class="pricing-plan-meta-dot"> · </span>
                            <div class="pricing-plan-speed"><h2 class="elementor-heading-title"></h2></div>
                            <span class="pricing-plan-meta-dot"> · </span>
                            <?php foreach ( array( 'netherlands', 'usa', 'uk', 'hongkong', 'norway', 'switzerland' ) as $fk ) : $furl = isset( $card_flag_map[ $fk ] ) ? $card_flag_map[ $fk ] : ''; ?>
                            <img class="pricing-plan-location-img-<?php echo $fk; ?>" src="<?php echo $furl; ?>" alt="<?php echo ucfirst( $fk ); ?> Flag"<?php echo $furl ? '' : ' style="display:none"'; ?>>
                            <?php endforeach; ?>
                            <div class="pricing-plan-location"><h2 class="elementor-heading-title"></h2></div>
                        </div>
                    </div>
                    <div class="pricing-plan-deploy-button"><a href="#" class="elementor-button">Deploy</a></div>
                </div>
            </div>

            <!-- Target container for rendered desktop cards -->
            <div class="pricing-plans-desktop"></div>
            </div><!-- .skyrise_company-plans-table -->

            <!-- Mobile card template (cloned by dedicated-script.js) -->
            <div class="pricing-plan-template-mobile" style="display: none;">
                <div class="skyrise_company-plan-item-mobile">
                    <div class="skyrise_company-tags-row-mobile">
                        <div class="skyrise_company-tag-memory">Memory Optimized</div>
                        <div class="skyrise_company-tag-processor">Powerful Processor</div>
                        <div class="skyrise_company-tag-big-storage">Big Storage</div>
                        <div class="skyrise_company-tag-budget">Budget</div>
                        <div class="skyrise_company-tag-10-gbps">10 Gbps+</div>
                        <div class="skyrise_company-tag-gpu">GPU/AI</div>
                    </div>
                    <div class="pricing-plan-header-mobile">
                        <div class="pricing-plan-brand-price-row-mobile">
                            <div class="pricing-plan-brand-mobile">
                                <?php if ( $intel_image_url ) : ?>
                                <img class="pricing-plan-intel-img-mobile" src="<?php echo $intel_image_url; ?>" alt="Intel CPU">
                                <?php else : ?>
                                <img class="pricing-plan-intel-img-mobile" src="" alt="Intel CPU" style="display:none">
                                <?php endif; ?>
                                <?php if ( $ryzen_image_url ) : ?>
                                <img class="pricing-plan-ryzen-img-mobile" src="<?php echo $ryzen_image_url; ?>" alt="Ryzen CPU">
                                <?php else : ?>
                                <img class="pricing-plan-ryzen-img-mobile" src="" alt="Ryzen CPU" style="display:none">
                                <?php endif; ?>
                                <div class="pricing-plan-cpu-meta-mobile">
                                    <div class="pricing-plan-cpu-mobile"><h2 class="elementor-heading-title"></h2></div>
                                    <div class="pricing-plan-cpu-subtitle-mobile">
                                        <span class="pricing-plan-cpu-score-mobile"><h2 class="elementor-heading-title"></h2></span>
                                        <span class="pricing-plan-meta-sep-mobile"> · </span>
                                        <span class="pricing-plan-speed-mobile"><h2 class="elementor-heading-title"></h2></span>
                                    </div>
                                </div>
                            </div>
                            <div class="pricing-plan-price-mobile"><h2 class="elementor-heading-title"></h2></div>
                        </div>
                        <div class="pricing-plan-specs-mobile">
                            <div class="specs-top-row-mobile">
                                <div class="pricing-plan-spec-block-mobile pricing-plan-bandwidth-mobile">
                                    <div class="spec-label-row-mobile">
                                        <span class="spec-icon-mobile spec-icon-bandwidth"></span>
                                        <span class="spec-label-mobile">Bandwidth</span>
                                    </div>
                                    <div class="spec-value-row-mobile">
                                        <h2 class="elementor-heading-title spec-value-mobile"></h2>
                                    </div>
                                </div>
                                <div class="pricing-plan-spec-block-mobile pricing-plan-ram-mobile">
                                    <div class="spec-label-row-mobile">
                                        <span class="spec-icon-mobile spec-icon-ram"></span>
                                        <span class="spec-label-mobile">RAM</span>
                                    </div>
                                    <div class="spec-value-row-mobile">
                                        <h2 class="elementor-heading-title spec-value-mobile"></h2>
                                    </div>
                                </div>
                            </div>
                            <div class="specs-bottom-row-mobile">
                                <div class="pricing-plan-spec-block-mobile pricing-plan-storage-mobile">
                                    <div class="spec-label-row-mobile">
                                        <span class="spec-icon-mobile spec-icon-storage"></span>
                                        <span class="spec-label-mobile">Storage</span>
                                    </div>
                                    <div class="spec-value-row-mobile">
                                        <h2 class="elementor-heading-title spec-value-mobile"></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="pricing-plan-deploy-button-mobile"><a href="#" class="elementor-button">Deploy</a></div>
                        <div class="pricing-plan-location-row-mobile">
                            <?php foreach ( array( 'netherlands', 'usa', 'uk', 'hongkong', 'norway', 'switzerland' ) as $fk ) : $furl = isset( $card_flag_map[ $fk ] ) ? $card_flag_map[ $fk ] : ''; ?>
                            <img class="pricing-plan-location-img-<?php echo $fk; ?>-mobile" src="<?php echo $furl; ?>" alt="<?php echo ucfirst( $fk ); ?> Flag"<?php echo $furl ? '' : ' style="display:none"'; ?>>
                            <?php endforeach; ?>
                            <div class="pricing-plan-location-mobile"><h2 class="elementor-heading-title"></h2></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Target container for rendered mobile cards -->
            <div class="pricing-plans-mobile"></div>

            <!-- AJAX loading containers: one per WHMCS group_id (loaded by dedicated-script.js) -->
            <?php foreach ( $tab['group_ids'] as $gid ) :
                if ( '' === $gid || null === $gid ) {
                    continue;
                }
            ?>
            <?php echo do_shortcode( '[whmcs_plans_api group_id="' . esc_attr( $gid ) . '" loading_ui="minimal"]' ); ?>
            <?php endforeach; ?>
        </div>
        <?php
            $tab_index++;
        endforeach;
        ?>
    </div>
</div>

<?php if ( empty( $dedicated_locations ) ) : ?>
<p class="whmcs-dedicated-no-locations">No dedicated server locations configured. Add locations in <a href="<?php echo esc_url( admin_url( 'options-general.php?page=whmcs-plans-settings' ) ); ?>">WHMCS Plans Settings &rarr; Location Management</a>, set Page Types to Dedicated, and save.</p>
<?php endif; ?>
