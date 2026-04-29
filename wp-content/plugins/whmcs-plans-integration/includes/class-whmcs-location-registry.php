<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Whmcs_Location_Registry' ) ) {
    class Whmcs_Location_Registry {

        /** Option key for admin-defined locations. */
        const OPTION_KEY = 'whmcs_locations';

        /**
         * Default hardcoded locations. Used when no admin-defined locations exist.
         *
         * @var array<string,array<string,mixed>>
         */
        protected static $default_locations = array(
            // Dedicated USA cities.
            'usa_chicago' => array(
                'key'       => 'usa_chicago',
                'country'   => 'USA',
                'state'     => 'Illinois',
                'city'      => 'Chicago',
                'flag'      => 'usa',
                'group_ids' => array( 'dedicated_chicago' ),
                'page_types'=> array( 'dedicated' ),
            ),
            'usa_dallas' => array(
                'key'       => 'usa_dallas',
                'country'   => 'USA',
                'state'     => 'Texas',
                'city'      => 'Dallas',
                'flag'      => 'usa',
                'group_ids' => array( 'dedicated_dallas' ),
                'page_types'=> array( 'dedicated' ),
            ),
            'usa_new_york' => array(
                'key'       => 'usa_new_york',
                'country'   => 'USA',
                'state'     => 'New York',
                'city'      => 'New York',
                'flag'      => 'usa',
                'group_ids' => array( 'dedicated_new_york' ),
                'page_types'=> array( 'dedicated' ),
            ),
            'usa_los_angeles' => array(
                'key'       => 'usa_los_angeles',
                'country'   => 'USA',
                'state'     => 'California',
                'city'      => 'Los Angeles',
                'flag'      => 'usa',
                'group_ids' => array( 'dedicated_los_angeles' ),
                'page_types'=> array( 'dedicated' ),
            ),
            'usa_utah' => array(
                'key'       => 'usa_utah',
                'country'   => 'USA',
                'state'     => 'Utah',
                'city'      => null,
                'flag'      => 'usa',
                'group_ids' => array( 'dedicated_utah' ),
                'page_types'=> array( 'dedicated' ),
            ),

            // Multi-location USA groups: location derived per-product from description text.
            'usa_high_capacity' => array(
                'key'            => 'usa_high_capacity',
                'country'        => 'USA',
                'state'          => null,
                'city'           => null,
                'flag'           => 'usa',
                'group_ids'      => array( 19 ),
                'page_types'     => array( 'dedicated' ),
                'multi_location' => true,
            ),
            'usa_gpu' => array(
                'key'            => 'usa_gpu',
                'country'        => 'USA',
                'state'          => null,
                'city'           => null,
                'flag'           => 'usa',
                'group_ids'      => array( 21 ),
                'page_types'     => array( 'dedicated' ),
                'multi_location' => true,
            ),

            // Europe / others - dedicated.
            'switzerland' => array(
                'key'       => 'switzerland',
                'country'   => 'Switzerland',
                'state'     => null,
                'city'      => null,
                'flag'      => 'switzerland',
                'group_ids' => array( 'dedicated_switzerland', 'dedicated_switzerland_vps', 21 ),
                'page_types'=> array( 'dedicated', 'vps' ),
            ),
            'norway' => array(
                'key'       => 'norway',
                'country'   => 'Norway',
                'state'     => null,
                'city'      => null,
                'flag'      => 'norway',
                'group_ids' => array( 'dedicated_norway' ),
                'page_types'=> array( 'dedicated' ),
            ),
            'netherlands' => array(
                'key'       => 'netherlands',
                'country'   => 'Netherlands',
                'state'     => null,
                'city'      => null,
                'flag'      => 'netherlands',
                'group_ids' => array( 'vps_netherlands', 'dedicated_promos_netherlands' ),
                'page_types'=> array( 'vps', 'dedicated' ),
            ),
            'united_kingdom' => array(
                'key'       => 'united_kingdom',
                'country'   => 'United Kingdom',
                'state'     => null,
                'city'      => null,
                'flag'      => 'uk',
                'group_ids' => array( 'vps_uk' ),
                'page_types'=> array( 'vps' ),
            ),
            'hong_kong' => array(
                'key'       => 'hong_kong',
                'country'   => 'Hong Kong',
                'state'     => null,
                'city'      => 'Hong Kong',
                'flag'      => 'hongkong',
                'group_ids' => array( 'vps_hong_kong', 'vps_ddos_hk' ),
                'page_types'=> array( 'vps' ),
            ),
        );

        /**
         * Get effective locations: admin-defined first, fallback to built-in defaults.
         *
         * @return array<string,array<string,mixed>>
         */
        protected static function get_effective_locations() {
            $admin = get_option( self::OPTION_KEY, array() );
            if ( ! empty( $admin ) && is_array( $admin ) ) {
                return $admin;
            }
            return self::$default_locations;
        }

        /**
         * Get all known locations, optionally filtered by page type.
         *
         * @param string|null $page_type 'dedicated', 'vps', or null for all.
         * @return array<string,array<string,mixed>>
         */
        public static function get_locations( $page_type = null ) {
            $locations = self::get_effective_locations();

            if ( null === $page_type ) {
                return $locations;
            }

            $filtered = array();

            foreach ( $locations as $key => $location ) {
                if ( empty( $location['page_types'] ) ) {
                    continue;
                }

                if ( in_array( $page_type, $location['page_types'], true ) ) {
                    $loc = $location;
                    if ( 'dedicated' === $page_type && false !== stripos( $key, 'switzerland' ) ) {
                        $gids = isset( $loc['group_ids'] ) && is_array( $loc['group_ids'] ) ? $loc['group_ids'] : array();
                        if ( ! in_array( 21, $gids, true ) && ! in_array( '21', $gids, true ) ) {
                            $loc['group_ids'] = array_merge( $gids, array( 21 ) );
                        }
                    }
                    $filtered[ $key ] = $loc;
                }
            }

            return $filtered;
        }

        /**
         * Get a single location by its key.
         *
         * @param string $key
         * @return array<string,mixed>|null
         */
        public static function get_location( $key ) {
            $locations = self::get_effective_locations();

            if ( isset( $locations[ $key ] ) ) {
                return $locations[ $key ];
            }

            return null;
        }
    }
}

