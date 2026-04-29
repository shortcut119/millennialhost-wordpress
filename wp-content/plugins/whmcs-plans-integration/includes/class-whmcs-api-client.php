<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Whmcs_Api_Client' ) ) {
    class Whmcs_Api_Client {

        /**
         * Retrieve products from the WHMCS API using the GetProducts action.
         *
         * This method intentionally mirrors the existing wp_remote_post logic used inside
         * whmcs_ajax_get_products(), but without any caching or output handling.
         *
         * @param array $atts Request attributes (group_id, product_id, module, stock, debug, etc.).
         * @return array|\WP_Error Raw API response array matching WHMCS structure, or WP_Error on failure.
         */
        public static function get_products( array $atts ) {
            $options = get_option( 'whmcs_plans_settings' );

            if (
                empty( $options['api_url'] ) ||
                empty( $options['api_identifier'] ) ||
                empty( $options['api_secret'] )
            ) {
                return new \WP_Error(
                    'whmcs_api_config_error',
                    'WHMCS API settings are not configured.'
                );
            }

            $url        = $options['api_url'];
            $identifier = $options['api_identifier'];
            $secret     = $options['api_secret'];

            $body = array(
                'identifier'   => $identifier,
                'secret'       => $secret,
                'action'       => 'GetProducts',
                'gid'          => isset( $atts['group_id'] ) ? $atts['group_id'] : '',
                'pid'          => isset( $atts['product_id'] ) ? $atts['product_id'] : '',
                'responsetype' => 'json',
            );

            if ( ! empty( $atts['module'] ) ) {
                $body['module'] = $atts['module'];
            }

            $args = array(
                'body'      => $body,
                'timeout'   => 30,
                'headers'   => array(
                    'User-Agent'   => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . get_bloginfo( 'url' ),
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ),
                'sslverify' => true,
            );

            $response = wp_remote_post( $url, $args );

            if ( is_wp_error( $response ) ) {
                return new \WP_Error(
                    'whmcs_api_connection_error',
                    $response->get_error_message()
                );
            }

            $response_code = wp_remote_retrieve_response_code( $response );
            if ( 200 !== (int) $response_code ) {
                return new \WP_Error(
                    'whmcs_api_http_error',
                    (string) $response_code
                );
            }

            $json     = wp_remote_retrieve_body( $response );
            $api_data = json_decode( $json, true );

            if ( json_last_error() !== JSON_ERROR_NONE ) {
                return new \WP_Error(
                    'whmcs_api_json_error',
                    json_last_error_msg()
                );
            }

            if ( isset( $api_data['result'] ) && 'error' === $api_data['result'] ) {
                $error_msg = isset( $api_data['message'] ) ? $api_data['message'] : 'Unknown API error';

                return new \WP_Error(
                    'whmcs_api_result_error',
                    $error_msg
                );
            }

            return $api_data;
        }
    }
}

