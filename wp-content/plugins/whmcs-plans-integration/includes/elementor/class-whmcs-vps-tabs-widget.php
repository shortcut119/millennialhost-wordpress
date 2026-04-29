<?php
/**
 * Elementor widget: WHMCS VPS Location Tabs
 * Renders dynamic VPS location tabs from admin settings.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Whmcs_Vps_Tabs_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'whmcs_vps_tabs';
    }

    public function get_title() {
        return __( 'WHMCS VPS Tabs', 'whmcs-plans' );
    }

    public function get_icon() {
        return 'eicon-tabs';
    }

    public function get_categories() {
        return array( 'general' );
    }

    public function get_keywords() {
        return array( 'whmcs', 'vps', 'location', 'tabs', 'hosting' );
    }

    protected function register_controls() {
        $this->start_controls_section( 'section_info', array(
            'label' => __( 'Info', 'whmcs-plans' ),
        ) );
        $this->add_control( 'info', array(
            'type'    => \Elementor\Controls_Manager::RAW_HTML,
            'raw'     => '<p>' . __( 'Displays VPS location tabs from Settings → WHMCS Plans → Location Management. Add locations with Page Types = VPS and save to update this widget.', 'whmcs-plans' ) . '</p><p><a href="' . esc_url( admin_url( 'options-general.php?page=whmcs-plans-settings' ) ) . '" target="_blank">' . __( 'Open Location Settings', 'whmcs-plans' ) . '</a></p>',
            'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
        ) );
        $this->end_controls_section();
    }

    protected function render() {
        if ( function_exists( 'whmcs_render_vps_tabs' ) ) {
            echo whmcs_render_vps_tabs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        } else {
            echo '<p>' . esc_html__( 'WHMCS Plans plugin required.', 'whmcs-plans' ) . '</p>';
        }
    }
}
