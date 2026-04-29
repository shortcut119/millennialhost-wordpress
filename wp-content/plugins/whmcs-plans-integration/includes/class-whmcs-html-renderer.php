<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Whmcs_Html_Renderer' ) ) {
    class Whmcs_Html_Renderer {

        /**
         * Render one or more WHMCS products into HTML cards.
         *
         * @param array $normalized_products List of normalized products as produced by
         *                                   Whmcs_Product_Normalizer::normalize_products().
         * @return string                    HTML markup containing .whmcs-plan-card elements.
         */
        public static function render_cards( array $normalized_products ) {
            $final_html = '';

            foreach ( $normalized_products as $normalized ) {
                // Backward-compatible access to the original WHMCS product array.
                $product = isset( $normalized['raw_product'] ) && is_array( $normalized['raw_product'] )
                    ? $normalized['raw_product']
                    : $normalized;

                if ( ! isset( $product['pid'] ) || ! isset( $product['description'] ) ) {
                    continue;
                }

                $product_id        = $product['pid'];
                $description_value = $product['description'];

                $parsing_cache_key = 'whmcs_parsed_v5_' . $product_id . '_' . md5( $description_value );

                $cached_template = get_transient( $parsing_cache_key );

                if ( false === $cached_template ) {
                    $cached_template = whmcs_parse_product_description( $product );
                    whmcs_set_transient_no_autoload( $parsing_cache_key, $cached_template, WHMCS_PARSING_CACHE );
                }

                // Add non-breaking data-* attributes to the wrapper element.
                $group_id = isset( $normalized['group_id'] ) ? $normalized['group_id'] : ( isset( $product['gid'] ) ? $product['gid'] : '' );

                $stock_status = 'unknown';
                if ( isset( $normalized['stock'] ) && is_array( $normalized['stock'] ) ) {
                    $has_control = ! empty( $normalized['stock']['control'] );
                    $level       = isset( $normalized['stock']['level'] ) ? (int) $normalized['stock']['level'] : null;

                    if ( $has_control && null !== $level ) {
                        if ( $level > 0 ) {
                            $stock_status = 'in_stock';
                        } elseif ( $level <= 0 ) {
                            $stock_status = 'out_of_stock';
                        }
                    }
                }

                // Extract raw location text from the rendered template, if present.
                $location_raw = '';
                if ( preg_match( '/<div\s+class="whmcs-location">(.*?)<\/div>/si', $cached_template, $m ) ) {
                    $location_raw = trim( wp_strip_all_tags( $m[1] ) );
                }

                // Location metadata from normalization/registry (may be null).
                $location_key      = isset( $normalized['location_key'] ) ? $normalized['location_key'] : null;
                $location_country  = isset( $normalized['country'] ) ? $normalized['country'] : null;
                $location_state    = isset( $normalized['state'] ) ? $normalized['state'] : null;
                $location_city     = isset( $normalized['city'] ) ? $normalized['city'] : null;
                $location_flag     = isset( $normalized['flag'] ) ? $normalized['flag'] : null;
                $location_group_id = isset( $normalized['location_group_id'] ) ? $normalized['location_group_id'] : null;

                $extra_attrs = '';

                if ( '' !== $group_id && null !== $group_id ) {
                    $extra_attrs .= ' data-group-id="' . esc_attr( $group_id ) . '"';
                }

                if ( '' !== $stock_status ) {
                    $extra_attrs .= ' data-stock-status="' . esc_attr( $stock_status ) . '"';
                }

                if ( '' !== $location_raw ) {
                    $extra_attrs .= ' data-location-raw="' . esc_attr( $location_raw ) . '"';
                }

                if ( null !== $location_key ) {
                    $extra_attrs .= ' data-location-key="' . esc_attr( $location_key ) . '"';
                }
                if ( null !== $location_country ) {
                    $extra_attrs .= ' data-country="' . esc_attr( $location_country ) . '"';
                }
                if ( null !== $location_state ) {
                    $extra_attrs .= ' data-state="' . esc_attr( $location_state ) . '"';
                }
                if ( null !== $location_city ) {
                    $extra_attrs .= ' data-city="' . esc_attr( $location_city ) . '"';
                }
                if ( null !== $location_flag ) {
                    $extra_attrs .= ' data-flag="' . esc_attr( $location_flag ) . '"';
                }
                if ( null !== $location_group_id ) {
                    $extra_attrs .= ' data-location-group-id="' . esc_attr( $location_group_id ) . '"';
                }

                if ( '' !== $extra_attrs ) {
                    $cached_template = preg_replace(
                        '/<div\s+class="whmcs-plan-card"/',
                        '<div class="whmcs-plan-card"' . $extra_attrs,
                        $cached_template,
                        1
                    );
                }

                $final_html .= whmcs_inject_live_data( $cached_template, $product );
            }

            return $final_html;
        }
    }
}

