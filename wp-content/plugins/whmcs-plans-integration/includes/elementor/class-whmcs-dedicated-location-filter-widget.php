<?php
/**
 * Elementor widget: WHMCS Dedicated Location Filter
 * Renders dynamic Location filter buttons from admin settings (same as shortcode [whmcs_dedicated_location_filter]).
 * Filter logic is unchanged; this widget only outputs the buttons.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Whmcs_Dedicated_Location_Filter_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'whmcs_dedicated_location_filter';
    }

    public function get_title() {
        return __( 'WHMCS Dedicated Location Filter', 'whmcs-plans' );
    }

    public function get_icon() {
        return 'eicon-filter';
    }

    public function get_categories() {
        return array( 'general' );
    }

    public function get_keywords() {
        return array( 'whmcs', 'dedicated', 'location', 'filter', 'server' );
    }

    protected function register_controls() {
        $this->start_controls_section( 'section_info', array(
            'label' => __( 'Info', 'whmcs-plans' ),
        ) );
        $this->add_control( 'info', array(
            'type'            => \Elementor\Controls_Manager::RAW_HTML,
            'raw'             => '<p>' . __( 'Displays the Location filter (USA, Netherlands, etc.) from Settings → WHMCS Plans → Location Management. Add locations with Page Types = Dedicated and save to update this widget.', 'whmcs-plans' ) . '</p><p><a href="' . esc_url( admin_url( 'options-general.php?page=whmcs-plans-settings' ) ) . '" target="_blank">' . __( 'Open Location Settings', 'whmcs-plans' ) . '</a></p>',
            'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
        ) );
        $this->end_controls_section();
    }

    protected function render() {
        if ( function_exists( 'whmcs_render_dedicated_location_filter' ) ) {
            echo whmcs_render_dedicated_location_filter(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        } else {
            echo '<p>' . esc_html__( 'WHMCS Plans plugin required.', 'whmcs-plans' ) . '</p>';
        }
    }
}
