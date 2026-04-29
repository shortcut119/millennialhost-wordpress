<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Whmcs_Product_Normalizer' ) ) {
    class Whmcs_Product_Normalizer {

        /**
         * Normalize a list of WHMCS products into a structured internal array.
         *
         * @param array $products Raw WHMCS products array.
         * @param array $atts     Original request attributes used to fetch products.
         * @return array          Normalized products.
         */
        public static function normalize_products( array $products, array $atts = array() ) {
            $normalized = array();

            foreach ( $products as $product ) {
                $normalized[] = self::normalize_single( $product, $atts );
            }

            return $normalized;
        }

        /**
         * Normalize a single WHMCS product.
         *
         * @param array $product Raw WHMCS product.
         * @param array $atts    Original request attributes used to fetch products.
         * @return array         Normalized product.
         */
        public static function normalize_single( array $product, array $atts = array() ) {
            $pid = isset( $product['pid'] ) ? (int) $product['pid'] : 0;
            $gid = isset( $product['gid'] ) ? $product['gid'] : null;

            $name = isset( $product['name'] ) ? (string) $product['name'] : '';
            $description_html = isset( $product['description'] ) ? (string) $product['description'] : '';

            // Pricing: keep a conservative structure while preserving the raw pricing array.
            $pricing = array(
                'raw' => isset( $product['pricing'] ) && is_array( $product['pricing'] )
                    ? $product['pricing']
                    : array(),
            );

            // Stock information: simple, conservative view.
            $stock_control = isset( $product['stockcontrol'] ) ? $product['stockcontrol'] : null;
            $stock_level   = isset( $product['stocklevel'] ) ? (int) $product['stocklevel'] : null;

            $stock = array(
                'control' => ( $stock_control === 'true' || $stock_control === true ),
                'level'   => $stock_level,
            );

            // Location metadata: conservative, registry-backed when possible.
            $location_key      = null;
            $location_country  = null;
            $location_state    = null;
            $location_city     = null;
            $location_flag     = null;
            $location_group_id = null;

            // If API "gid" happens to match any configured registry group_ids, use that mapping.
            $is_multi_location = false;

            if ( null !== $gid ) {
                foreach ( Whmcs_Location_Registry::get_locations() as $loc ) {
                    if ( empty( $loc['group_ids'] ) || ! is_array( $loc['group_ids'] ) ) {
                        continue;
                    }

                    if ( in_array( $gid, $loc['group_ids'], true ) ) {
                        $location_key      = isset( $loc['key'] ) ? $loc['key'] : null;
                        $location_country  = isset( $loc['country'] ) ? $loc['country'] : null;
                        $location_state    = isset( $loc['state'] ) ? $loc['state'] : null;
                        $location_city     = isset( $loc['city'] ) ? $loc['city'] : null;
                        $location_flag     = isset( $loc['flag'] ) ? $loc['flag'] : null;
                        $location_group_id = $gid;
                        $is_multi_location = ! empty( $loc['multi_location'] );
                        break;
                    }
                }
            }

            // For multi-location groups, derive per-product city and country from description text.
            if ( $is_multi_location && $description_html ) {
                $desc_location = self::extract_location_from_description( $description_html );
                if ( $desc_location ) {
                    $location_city = $desc_location['city'];
                    if ( ! empty( $desc_location['state'] ) ) {
                        $location_state = $desc_location['state'];
                    }
                    if ( ! empty( $desc_location['country'] ) ) {
                        $location_country = $desc_location['country'];
                    }
                    $country_prefix = $location_country ? strtolower( trim( $location_country ) ) : 'unknown';
                    if ( $location_city ) {
                        $city_slug = strtolower( preg_replace( '/[^a-z0-9]+/i', '_', trim( $location_city ) ) );
                        $city_slug = trim( $city_slug, '_' );
                        $location_key = $country_prefix . '_' . $city_slug;
                    } elseif ( $location_state ) {
                        $state_slug = strtolower( preg_replace( '/[^a-z0-9]+/i', '_', trim( $location_state ) ) );
                        $state_slug = trim( $state_slug, '_' );
                        $location_key = $country_prefix . '_' . $state_slug;
                    }
                }
            }

            return array(
                'id'               => $pid,
                'group_id'         => $gid,
                'name'             => $name,
                'description_html' => $description_html,
                'pricing'          => $pricing,
                'stock'            => $stock,

                // Location metadata (may be null when no safe match is found).
                'location_key'     => $location_key,
                'country'          => $location_country,
                'state'            => $location_state,
                'city'             => $location_city,
                'flag'             => $location_flag,
                'location_group_id'=> $location_group_id,

                // Preserve full raw product for backward compatibility.
                'raw_product'      => $product,

                // Include original request context (atts) so future logic can make decisions
                // without relying on globals.
                'request'          => $atts,
            );
        }

        /**
         * Extract location text from product description HTML.
         *
         * Looks for <li class="location">City, Country</li> in the WHMCS description
         * and parses city, state, and country from it.
         *
         * @param string $html Raw product description HTML.
         * @return array|null  Array with 'city', 'state', 'country' keys, or null.
         */
        private static function extract_location_from_description( $html ) {
            if ( ! $html ) {
                return null;
            }

            // Fast regex extraction — avoids full DOM parse for performance.
            if ( ! preg_match( '/<li[^>]*class="[^"]*location[^"]*"[^>]*>(.*?)<\/li>/si', $html, $m ) ) {
                return null;
            }

            $raw = trim( wp_strip_all_tags( $m[1] ) );
            if ( '' === $raw ) {
                return null;
            }

            // Split "Los Angeles, USA" or "Zurich, Switzerland" or "Switzerland" by comma.
            $parts = array_map( 'trim', explode( ',', $raw ) );
            $country = null;
            $city_or_state = null;

            if ( count( $parts ) >= 2 ) {
                $country = array_pop( $parts );
                $city_or_state = implode( ', ', $parts );
            } else {
                $city_or_state = $parts[0];
                $lower = strtolower( $city_or_state );
                if ( in_array( $lower, array( 'switzerland', 'swiss', 'norway', 'netherlands', 'holland', 'usa', 'united states' ), true ) ) {
                    $country = $city_or_state;
                    $city_or_state = null;
                }
            }

            if ( '' === $city_or_state && '' === $country ) {
                return null;
            }

            // US state names that are NOT cities — treat as state, not city.
            $us_states = array(
                'utah', 'texas', 'california', 'florida', 'virginia',
                'oregon', 'georgia', 'arizona', 'colorado', 'ohio',
            );

            $result = array( 'city' => null, 'state' => null, 'country' => $country );
            if ( $city_or_state ) {
                $lower = strtolower( $city_or_state );
                if ( in_array( $lower, $us_states, true ) ) {
                    $result['state'] = $city_or_state;
                } else {
                    $result['city'] = $city_or_state;
                }
            }

            return $result;
        }
    }
}

