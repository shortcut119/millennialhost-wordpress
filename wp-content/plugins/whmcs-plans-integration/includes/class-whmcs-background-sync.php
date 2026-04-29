<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Whmcs_Background_Sync' ) ) {
    class Whmcs_Background_Sync {

        const CRON_HOOK          = 'whmcs_background_sync_event';
        const SYNC_INTERVAL_NAME = 'whmcs_every_five_minutes';
        const SYNC_INTERVAL_SEC  = 300;

        const OPTION_PRODUCTS    = 'whmcs_synced_products';
        const OPTION_META        = 'whmcs_sync_meta';

        const CIRCUIT_TRANSIENT  = 'whmcs_circuit_breaker';
        const CIRCUIT_THRESHOLD  = 3;
        const CIRCUIT_WINDOW     = 600; // 10 minutes

        const MAX_RETRIES        = 2;

        /**
         * Register cron interval, hooks, and activation/deactivation callbacks.
         */
        public static function init() {
            add_filter( 'cron_schedules', array( __CLASS__, 'register_interval' ) );
            add_action( self::CRON_HOOK, array( __CLASS__, 'run_sync' ) );
        }

        /**
         * Register a custom 5-minute cron interval.
         */
        public static function register_interval( $schedules ) {
            if ( ! isset( $schedules[ self::SYNC_INTERVAL_NAME ] ) ) {
                $schedules[ self::SYNC_INTERVAL_NAME ] = array(
                    'interval' => self::SYNC_INTERVAL_SEC,
                    'display'  => 'Every 5 minutes (WHMCS sync)',
                );
            }
            return $schedules;
        }

        /**
         * Schedule the cron event (called on plugin activation or admin init).
         */
        public static function schedule() {
            if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
                wp_schedule_event( time(), self::SYNC_INTERVAL_NAME, self::CRON_HOOK );
            }
        }

        /**
         * Unschedule the cron event (called on plugin deactivation).
         */
        public static function unschedule() {
            $timestamp = wp_next_scheduled( self::CRON_HOOK );
            if ( $timestamp ) {
                wp_unschedule_event( $timestamp, self::CRON_HOOK );
            }
        }

        /**
         * Execute the background sync: fetch all products from WHMCS and store locally.
         */
        public static function run_sync() {
            $options = get_option( 'whmcs_plans_settings' );

            if (
                empty( $options['api_url'] ) ||
                empty( $options['api_identifier'] ) ||
                empty( $options['api_secret'] )
            ) {
                self::update_meta( 'skipped', 'API credentials not configured' );
                return;
            }

            if ( self::is_circuit_open() ) {
                self::update_meta( 'skipped', 'Circuit breaker open (' . self::get_failure_count() . ' consecutive failures)' );
                return;
            }

            $result = self::fetch_with_retry(
                array( 'group_id' => '', 'product_id' => '', 'module' => '', 'stock' => 'false' )
            );

            if ( is_wp_error( $result ) ) {
                self::record_failure( $result->get_error_code(), $result->get_error_message() );
                return;
            }

            if ( empty( $result['products']['product'] ) ) {
                self::update_meta( 'success', 'API returned 0 products', 0 );
                return;
            }

            $product_count = count( $result['products']['product'] );

            // Store the full API response in a non-autoloaded option.
            $stored = update_option( self::OPTION_PRODUCTS, $result, false );

            // Also refresh the standard transient cache so user-facing requests hit local data.
            $atts = array( 'group_id' => '', 'product_id' => '', 'module' => '', 'stock' => 'false' );
            Whmcs_Product_Cache::set_api_data( $atts, $result );

            // Reset circuit breaker on success.
            delete_transient( self::CIRCUIT_TRANSIENT );

            self::update_meta( 'success', null, $product_count );
        }

        /**
         * Fetch products with retry and exponential backoff.
         *
         * @param array $atts
         * @return array|\WP_Error
         */
        private static function fetch_with_retry( array $atts ) {
            $last_error = null;

            for ( $attempt = 0; $attempt <= self::MAX_RETRIES; $attempt++ ) {
                if ( $attempt > 0 ) {
                    sleep( pow( 2, $attempt ) ); // 2s, 4s
                }

                $result = Whmcs_Api_Client::get_products( $atts );

                if ( ! is_wp_error( $result ) ) {
                    return $result;
                }

                $last_error = $result;
                error_log( sprintf(
                    'WHMCS Background Sync: attempt %d/%d failed (%s: %s)',
                    $attempt + 1,
                    self::MAX_RETRIES + 1,
                    $result->get_error_code(),
                    $result->get_error_message()
                ) );
            }

            return $last_error;
        }

        /**
         * Record a sync failure and open circuit breaker if threshold reached.
         */
        private static function record_failure( $error_code, $error_msg ) {
            $failures = self::get_failure_count() + 1;
            set_transient( self::CIRCUIT_TRANSIENT, $failures, self::CIRCUIT_WINDOW );

            self::update_meta( 'error', "{$error_code}: {$error_msg}" );

            if ( $failures === self::CIRCUIT_THRESHOLD ) {
                error_log( 'WHMCS Background Sync: circuit breaker OPEN after ' . $failures . ' failures' );
                whmcs_maybe_notify_admin(
                    'whmcs_sync_circuit_open',
                    "Background sync has failed {$failures} times in a row. Pausing sync for "
                        . ( self::CIRCUIT_WINDOW / 60 ) . ' minutes. Last error: ' . $error_msg
                );
            }
        }

        /**
         * Check if the circuit breaker is open (too many recent failures).
         */
        private static function is_circuit_open() {
            return self::get_failure_count() >= self::CIRCUIT_THRESHOLD;
        }

        /**
         * Get the current consecutive failure count.
         */
        private static function get_failure_count() {
            $count = get_transient( self::CIRCUIT_TRANSIENT );
            return $count ? (int) $count : 0;
        }

        /**
         * Update sync metadata for the admin dashboard.
         */
        private static function update_meta( $status, $error_message = null, $product_count = null ) {
            $meta = array(
                'status'        => $status,
                'timestamp'     => current_time( 'mysql' ),
                'timestamp_utc' => gmdate( 'Y-m-d H:i:s' ),
                'failures'      => self::get_failure_count(),
            );

            if ( null !== $error_message ) {
                $meta['last_error'] = $error_message;
            }

            if ( null !== $product_count ) {
                $meta['product_count'] = $product_count;
            }

            update_option( self::OPTION_META, $meta, false );
        }

        /**
         * Get the locally synced product data (for user-facing requests).
         *
         * @return array|false
         */
        public static function get_synced_products() {
            return get_option( self::OPTION_PRODUCTS, false );
        }

        /**
         * Get sync metadata (for admin display).
         *
         * @return array
         */
        public static function get_sync_meta() {
            return get_option( self::OPTION_META, array(
                'status'    => 'never_run',
                'timestamp' => null,
                'failures'  => 0,
            ) );
        }

        /**
         * Force an immediate sync (used by admin actions / REST endpoint).
         */
        public static function force_sync() {
            delete_transient( self::CIRCUIT_TRANSIENT );
            self::run_sync();
            return self::get_sync_meta();
        }
    }
}
