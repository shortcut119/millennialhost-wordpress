<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Whmcs_Rest_Controller' ) ) {
    class Whmcs_Rest_Controller {

        const REST_NAMESPACE = 'whmcs-plans/v1';

        public static function init() {
            add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
        }

        public static function register_routes() {
            register_rest_route( self::REST_NAMESPACE, '/products', array(
                'methods'             => 'GET',
                'callback'            => array( __CLASS__, 'get_products' ),
                'permission_callback' => '__return_true',
                'args'                => array(
                    'group_id'   => array(
                        'default'           => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'product_id' => array(
                        'default'           => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'module'     => array(
                        'default'           => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'stock'      => array(
                        'default'           => 'false',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
            ) );

            register_rest_route( self::REST_NAMESPACE, '/health', array(
                'methods'             => 'GET',
                'callback'            => array( __CLASS__, 'health_check' ),
                'permission_callback' => '__return_true',
            ) );

            register_rest_route( self::REST_NAMESPACE, '/sync', array(
                'methods'             => 'POST',
                'callback'            => array( __CLASS__, 'force_sync' ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            ) );
        }

        /**
         * Serve rendered plan cards from locally synced data.
         * This is the main middleware endpoint that replaces admin-ajax.php.
         */
        public static function get_products( $request ) {
            $atts = array(
                'group_id'   => $request->get_param( 'group_id' ),
                'product_id' => $request->get_param( 'product_id' ),
                'module'     => $request->get_param( 'module' ),
                'stock'      => $request->get_param( 'stock' ),
                'debug'      => false,
            );

            $options = get_option( 'whmcs_plans_settings' );
            if ( empty( $options['api_url'] ) || empty( $options['api_identifier'] ) || empty( $options['api_secret'] ) ) {
                return new \WP_REST_Response(
                    array( 'html' => '<div class="whmcs-error"><p>WHMCS API settings are not configured.</p></div>' ),
                    503
                );
            }

            $api_data = whmcs_get_api_data_for_request( $atts );

            if ( is_wp_error( $api_data ) ) {
                return new \WP_REST_Response(
                    array( 'html' => '<div class="whmcs-error">Plans temporarily unavailable. Please check back soon.</div>' ),
                    503
                );
            }

            if ( empty( $api_data['products']['product'] ) ) {
                return new \WP_REST_Response(
                    array( 'html' => '<div class="whmcs-no-plans">No plans available at this time.</div>' ),
                    200
                );
            }

            $filtered = whmcs_filter_products_for_request( $api_data['products']['product'], $atts );
            if ( empty( $filtered ) ) {
                return new \WP_REST_Response(
                    array( 'html' => '<div class="whmcs-no-plans">No plans available at this time.</div>' ),
                    200
                );
            }

            usort( $filtered, 'whmcs_compare_products_by_price' );

            $normalized = Whmcs_Product_Normalizer::normalize_products( $filtered, $atts );
            $html       = Whmcs_Html_Renderer::render_cards( $normalized );

            $sync_meta = Whmcs_Background_Sync::get_sync_meta();
            $last_sync = isset( $sync_meta['timestamp_utc'] ) ? $sync_meta['timestamp_utc'] : null;

            $response = new \WP_REST_Response( array( 'html' => $html ), 200 );
            $response->header( 'Cache-Control', 'public, max-age=120, stale-while-revalidate=300' );
            if ( $last_sync ) {
                $response->header( 'X-WHMCS-Last-Sync', $last_sync );
            }

            return $response;
        }

        /**
         * Health check endpoint: reports sync status, last success, circuit breaker state.
         */
        public static function health_check() {
            $meta   = Whmcs_Background_Sync::get_sync_meta();
            $synced = Whmcs_Background_Sync::get_synced_products();

            $product_count = 0;
            if ( $synced && ! empty( $synced['products']['product'] ) ) {
                $product_count = count( $synced['products']['product'] );
            }

            $next_scheduled = wp_next_scheduled( Whmcs_Background_Sync::CRON_HOOK );

            return new \WP_REST_Response( array(
                'status'         => isset( $meta['status'] ) ? $meta['status'] : 'unknown',
                'last_sync'      => isset( $meta['timestamp'] ) ? $meta['timestamp'] : null,
                'last_sync_utc'  => isset( $meta['timestamp_utc'] ) ? $meta['timestamp_utc'] : null,
                'product_count'  => $product_count,
                'failures'       => isset( $meta['failures'] ) ? $meta['failures'] : 0,
                'last_error'     => isset( $meta['last_error'] ) ? $meta['last_error'] : null,
                'next_scheduled' => $next_scheduled ? gmdate( 'Y-m-d H:i:s', $next_scheduled ) : null,
                'circuit_open'   => ( isset( $meta['failures'] ) && $meta['failures'] >= Whmcs_Background_Sync::CIRCUIT_THRESHOLD ),
            ), 200 );
        }

        /**
         * Force an immediate background sync (admin only).
         */
        public static function force_sync() {
            $meta = Whmcs_Background_Sync::force_sync();
            return new \WP_REST_Response( $meta, 200 );
        }
    }
}
