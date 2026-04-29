<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Whmcs_Product_Cache' ) ) {
    class Whmcs_Product_Cache {

        /**
         * Build the API cache key for a given attribute set.
         *
         * This preserves the original key format:
         *   'whmcs_api_v5_' . md5( serialize( $atts ) )
         *
         * @param array $atts
         * @return string
         */
        protected static function build_api_cache_key( array $atts ) {
            return 'whmcs_api_v5_' . md5( serialize( $atts ) );
        }

        /**
         * Build the backup cache key for a given API cache key.
         *
         * This preserves the original format:
         *   $api_cache_key . '_backup'
         *
         * @param string $api_cache_key
         * @return string
         */
        protected static function build_backup_cache_key( $api_cache_key ) {
            return $api_cache_key . '_backup';
        }

        /**
         * Retrieve cached API data for a given attribute set.
         *
         * @param array       $atts             Attribute set used to build the cache key.
         * @param string|null $api_cache_key    (optional) Receives the API cache key.
         * @param string|null $backup_cache_key (optional) Receives the backup cache key.
         * @return array|false                  Cached API data or false when not found.
         */
        public static function get_api_data( array $atts, &$api_cache_key = null, &$backup_cache_key = null ) {
            $api_cache_key    = self::build_api_cache_key( $atts );
            $backup_cache_key = self::build_backup_cache_key( $api_cache_key );

            return get_transient( $api_cache_key );
        }

        /**
         * Store API data in cache for a given attribute set.
         *
         * This preserves the original behavior:
         * - set_transient( $api_cache_key, $api_data, WHMCS_API_CACHE );
         * - whmcs_set_transient_no_autoload( $backup_cache_key, $api_data, WEEK_IN_SECONDS );
         *
         * @param array       $atts             Attribute set used to build the cache key.
         * @param array       $api_data         Raw API data to cache.
         * @param string|null $api_cache_key    (optional) Receives the API cache key.
         * @param string|null $backup_cache_key (optional) Receives the backup cache key.
         * @return void
         */
        public static function set_api_data( array $atts, array $api_data, &$api_cache_key = null, &$backup_cache_key = null ) {
            $api_cache_key    = self::build_api_cache_key( $atts );
            $backup_cache_key = self::build_backup_cache_key( $api_cache_key );

            set_transient( $api_cache_key, $api_data, WHMCS_API_CACHE );
            whmcs_set_transient_no_autoload( $backup_cache_key, $api_data, WEEK_IN_SECONDS );
        }

        /**
         * Retrieve normalized products from cache.
         *
         * @param array $api_data Raw API data used as cache basis.
         * @return array|false    Normalized products or false when not found.
         */
        public static function get_normalized_products( array $api_data ) {
            // Implementation will be introduced in a later refactor.
            return false;
        }

        /**
         * Store normalized products in cache.
         *
         * @param array $api_data   Raw API data used as cache basis.
         * @param array $normalized Normalized products.
         * @return void
         */
        public static function set_normalized_products( array $api_data, array $normalized ) {
            // Implementation will be introduced in a later refactor.
        }
    }
}

