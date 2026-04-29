<?php
/**
 * WHMCS Plans Integration - Settings Page
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WHMCS_Plans_Settings {
    
    private $options;
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_plugin_page'));
        add_action('admin_init', array($this, 'page_init'));
        add_action('admin_notices', array($this, 'settings_notices'));
    }
    
    /**
     * Add options page to WordPress admin
     */
    public function add_plugin_page() {
        add_options_page(
            'WHMCS Plans Settings',
            'WHMCS Plans',
            'manage_options',
            'whmcs-plans-settings',
            array($this, 'create_admin_page')
        );
    }
    
    /**
     * Display admin notices
     */
    public function settings_notices() {
        if (isset($_GET['settings-updated']) && $_GET['page'] === 'whmcs-plans-settings') {
            $this->clear_all_cache();
            
            $custom_notice = get_settings_errors('whmcs_plans_settings');
            
            if (empty($custom_notice)) {
                ?>
                <div class="notice notice-success is-dismissible">
                    <p><strong>Settings saved successfully!</strong> Cache has been cleared.</p>
                </div>
                <?php
            }
        }
    }
    
    /**
     * Clear all plugin cache
     */
    private function clear_all_cache() {
        global $wpdb;
        
        $cache_keys = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} 
                 WHERE option_name LIKE %s OR option_name LIKE %s",
                $wpdb->esc_like('_transient_whmcs_api_v5_') . '%',
                $wpdb->esc_like('_transient_whmcs_parsed_v5_') . '%'
            )
        );
        
        foreach ($cache_keys as $key) {
            $transient_key = str_replace('_transient_', '', $key);
            delete_transient($transient_key);
        }
    }
    
    /**
     * Options page callback
     */
    public function create_admin_page() {
        $this->options = get_option('whmcs_plans_settings');
        ?>
        <div class="wrap">
            <h1>⚙️ WHMCS Plans Integration Settings</h1>
            
            <div style="background: #fff; padding: 20px; margin: 20px 0; border-left: 4px solid #2271b1;">
                <h3>📋 Quick Guide</h3>
                <p>Configure your WHMCS API connection and page settings below. All settings are required for the plugin to work properly.</p>
                <ul style="list-style: disc; margin-left: 20px;">
                    <li><strong>API Settings:</strong> Get these from your WHMCS admin panel → Setup → API Credentials</li>
                    <li><strong>Page Slugs:</strong> Must match your WordPress page slugs exactly</li>
                    <li><strong>Cart URL:</strong> The full URL to your WHMCS shopping cart</li>
                    <li><strong>Version Control:</strong> Manage script caching and browser updates</li>
                </ul>
            </div>

            <?php 
            if (!empty($this->options['api_url']) && !empty($this->options['api_identifier']) && !empty($this->options['api_secret'])) {
                ?>
                <div style="margin: 20px 0;">
                    <button type="button" id="test-whmcs-connection" class="button button-secondary">
                        🔌 Test API Connection
                    </button>
                    <span id="connection-result" style="margin-left: 10px;"></span>
                </div>
                <?php
            }
            ?>

            <form method="post" action="options.php">
                <?php
                settings_fields('whmcs_plans_option_group');
                do_settings_sections('whmcs-plans-settings-admin');
                submit_button('💾 Save Settings');
                ?>
            </form>

            <div style="background: #fff; padding: 20px; margin: 20px 0; border-left: 4px solid #d63638;">
                <h3>🧹 Cache Management</h3>
                <p>Plans are cached using a hybrid system: API data (60s) + Parsed templates (2 hours). Clear cache if you've updated products in WHMCS.</p>
                <button type="button" id="clear-whmcs-cache" class="button button-secondary">
                    🗑️ Clear All Cache
                </button>
                <button type="button" id="clear-parsing-cache" class="button button-secondary" style="margin-left: 10px;">
                    🔄 Clear Parsing Cache Only
                </button>
                <button type="button" id="prewarm-cache" class="button button-secondary" style="margin-left: 10px;">
                    ⚡ Pre-warm Cache
                </button>
                <span id="cache-result" style="margin-left: 10px;"></span>
            </div>

            <div style="background: #fff; padding: 20px; margin: 20px 0; border-left: 4px solid #f0c33c;">
                <h3>⚡ Force Version Bump</h3>
                <p>Use this if you need to immediately force all users to download fresh JavaScript files without enabling development mode.</p>
                <button type="button" id="force-version-bump" class="button button-primary">
                    🔄 Bump Version Now (<?php echo esc_html($this->options['script_version'] ?? '5.2'); ?> → <?php echo esc_html($this->increment_version($this->options['script_version'] ?? '5.2')); ?>)
                </button>
                <span id="version-bump-result" style="margin-left: 10px;"></span>
                <p class="description">⚠️ This will force all users to re-download JavaScript files on their next visit.</p>
            </div>

            <script type="text/javascript">
            jQuery(document).ready(function($) {
                // Test API Connection
                $('#test-whmcs-connection').on('click', function() {
                    var button = $(this);
                    var result = $('#connection-result');
                    
                    button.prop('disabled', true).text('⏳ Testing...');
                    result.html('');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'test_whmcs_connection',
                            security: '<?php echo wp_create_nonce('whmcs_test_connection'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                result.html('<span style="color: green;">✅ ' + response.data.message + '</span>');
                            } else {
                                result.html('<span style="color: red;">❌ ' + response.data.message + '</span>');
                            }
                        },
                        error: function() {
                            result.html('<span style="color: red;">❌ Connection failed</span>');
                        },
                        complete: function() {
                            button.prop('disabled', false).text('🔌 Test API Connection');
                        }
                    });
                });

                // Clear All Cache
                $('#clear-whmcs-cache').on('click', function() {
                    var button = $(this);
                    var result = $('#cache-result');
                    
                    button.prop('disabled', true).text('⏳ Clearing...');
                    result.html('');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'whmcs_clear_all_caches',
                            security: '<?php echo wp_create_nonce('whmcs_clear_all_caches'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                result.html('<span style="color: green;">✅ ' + response.data.message + '</span>');
                                setTimeout(function() { result.html(''); }, 3000);
                            } else {
                                result.html('<span style="color: red;">❌ ' + response.data.message + '</span>');
                            }
                        },
                        error: function() {
                            result.html('<span style="color: red;">❌ Failed to clear cache</span>');
                        },
                        complete: function() {
                            button.prop('disabled', false).text('🗑️ Clear All Cache');
                        }
                    });
                });

                // Clear Parsing Cache Only
                $('#clear-parsing-cache').on('click', function() {
                    var button = $(this);
                    var result = $('#cache-result');
                    
                    button.prop('disabled', true).text('⏳ Clearing...');
                    result.html('');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'whmcs_clear_parsing_cache',
                            security: '<?php echo wp_create_nonce('whmcs_clear_parsing_cache'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                result.html('<span style="color: green;">✅ ' + response.data.message + '</span>');
                                setTimeout(function() { result.html(''); }, 3000);
                            } else {
                                result.html('<span style="color: red;">❌ ' + response.data.message + '</span>');
                            }
                        },
                        error: function() {
                            result.html('<span style="color: red;">❌ Failed to clear cache</span>');
                        },
                        complete: function() {
                            button.prop('disabled', false).text('🔄 Clear Parsing Cache Only');
                        }
                    });
                });

                // Pre-warm Cache
                $('#prewarm-cache').on('click', function() {
                    var button = $(this);
                    var result = $('#cache-result');
                    
                    button.prop('disabled', true).text('⏳ Pre-warming...');
                    result.html('');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'whmcs_prewarm_cache',
                            security: '<?php echo wp_create_nonce('whmcs_prewarm_cache'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                result.html('<span style="color: green;">✅ ' + response.data.message + '</span>');
                                setTimeout(function() { result.html(''); }, 3000);
                            } else {
                                result.html('<span style="color: red;">❌ ' + response.data.message + '</span>');
                            }
                        },
                        error: function() {
                            result.html('<span style="color: red;">❌ Failed to pre-warm cache</span>');
                        },
                        complete: function() {
                            button.prop('disabled', false).text('⚡ Pre-warm Cache');
                        }
                    });
                });

                // Force Version Bump
                $('#force-version-bump').on('click', function() {
                    var button = $(this);
                    var result = $('#version-bump-result');
                    
                    if (!confirm('Are you sure? This will clear all user caches and force fresh downloads.')) {
                        return;
                    }
                    
                    button.prop('disabled', true).text('⏳ Bumping...');
                    result.html('');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'force_version_bump',
                            security: '<?php echo wp_create_nonce('whmcs_force_version_bump'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                result.html('<span style="color: green;">✅ ' + response.data.message + '</span>');
                                setTimeout(function() { 
                                    location.reload(); 
                                }, 1500);
                            } else {
                                result.html('<span style="color: red;">❌ ' + response.data.message + '</span>');
                            }
                        },
                        error: function() {
                            result.html('<span style="color: red;">❌ Failed to bump version</span>');
                        },
                        complete: function() {
                            button.prop('disabled', false).text('🔄 Bump Version Now');
                        }
                    });
                });
            });
            </script>
        </div>
        <?php
    }
    
    /**
     * Register and add settings
     */
    public function page_init() {
        register_setting(
            'whmcs_plans_option_group',
            'whmcs_plans_settings',
            array($this, 'sanitize')
        );

        register_setting(
            'whmcs_plans_option_group',
            'whmcs_locations',
            array(
                'sanitize_callback' => array($this, 'sanitize_locations'),
            )
        );

        // API Settings Section
        add_settings_section(
            'whmcs_api_section',
            '🔐 WHMCS API Configuration',
            array($this, 'api_section_info'),
            'whmcs-plans-settings-admin'
        );
        
        add_settings_field(
            'api_url',
            'API URL <span style="color: red;">*</span>',
            array($this, 'api_url_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_api_section'
        );
        
        add_settings_field(
            'api_identifier',
            'API Identifier <span style="color: red;">*</span>',
            array($this, 'api_identifier_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_api_section'
        );
        
        add_settings_field(
            'api_secret',
            'API Secret <span style="color: red;">*</span>',
            array($this, 'api_secret_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_api_section'
        );
        
        // Page Settings Section
        add_settings_section(
            'whmcs_page_section',
            '📄 WordPress Page Configuration',
            array($this, 'page_section_info'),
            'whmcs-plans-settings-admin'
        );
        
        add_settings_field(
            'dedicated_page_slug',
            'Dedicated Servers Page Slug <span style="color: red;">*</span>',
            array($this, 'dedicated_page_slug_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_page_section'
        );
        
        add_settings_field(
            'vps_page_slug',
            'VPS Hosting Page Slug <span style="color: red;">*</span>',
            array($this, 'vps_page_slug_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_page_section'
        );
        
        // Cart Settings Section
        add_settings_section(
            'whmcs_cart_section',
            '🛒 WHMCS Cart Configuration',
            array($this, 'cart_section_info'),
            'whmcs-plans-settings-admin'
        );
        
        add_settings_field(
            'cart_url',
            'Cart URL <span style="color: red;">*</span>',
            array($this, 'cart_url_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_cart_section'
        );
        
        // Version Control Section
        add_settings_section(
            'whmcs_version_section',
            '📦 Cache & Version Control',
            array($this, 'version_section_info'),
            'whmcs-plans-settings-admin'
        );
        
        add_settings_field(
            'script_version',
            'Script Version',
            array($this, 'script_version_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_version_section'
        );
        
        add_settings_field(
            'auto_version',
            'Auto-versioning',
            array($this, 'auto_version_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_version_section'
        );
        
        add_settings_field(
            'bump_version_on_save',
            'Increment Version on Save',
            array($this, 'bump_version_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_version_section'
        );

        // Location Management Section
        add_settings_section(
            'whmcs_locations_section',
            '📍 Location Management',
            array($this, 'locations_section_info'),
            'whmcs-plans-settings-admin'
        );

        add_settings_field(
            'whmcs_locations',
            'Locations',
            array($this, 'locations_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_locations_section'
        );

        add_settings_field(
            'flag_uploads_path',
            'Flag images path',
            array($this, 'flag_uploads_path_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_locations_section'
        );

        add_settings_field(
            'intel_image_path',
            'Intel CPU image path',
            array($this, 'intel_image_path_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_locations_section'
        );

        add_settings_field(
            'ryzen_image_path',
            'Ryzen CPU image path',
            array($this, 'ryzen_image_path_callback'),
            'whmcs-plans-settings-admin',
            'whmcs_locations_section'
        );

        // AJAX handlers
        add_action('wp_ajax_test_whmcs_connection', array($this, 'test_connection_callback'));
        add_action('wp_ajax_force_version_bump', array($this, 'force_version_bump_callback'));
    }
    
    /**
     * Sanitize input
     */
    public function sanitize($input) {
        $new_input = array();
        
        if (isset($input['api_url'])) {
            $new_input['api_url'] = esc_url_raw($input['api_url']);
        }
        
        if (isset($input['api_identifier'])) {
            $new_input['api_identifier'] = sanitize_text_field($input['api_identifier']);
        }
        
        // ==========================================
// ✅ FIX: API SECRET PRESERVATION
// ==========================================
// If a new secret is provided (when you click "Change Secret"), use it
// If no new secret is provided, keep the old one
if (isset($input['api_secret']) && !empty(trim($input['api_secret']))) {
    $new_input['api_secret'] = sanitize_text_field($input['api_secret']);
} else {
    // Preserve the existing secret from database
    $old_options = get_option('whmcs_plans_settings');
    if (isset($old_options['api_secret']) && !empty($old_options['api_secret'])) {
        $new_input['api_secret'] = $old_options['api_secret'];
    }
}
// ==========================================
        
        if (isset($input['dedicated_page_slug'])) {
            $new_input['dedicated_page_slug'] = sanitize_title($input['dedicated_page_slug']);
        }
        
        if (isset($input['vps_page_slug'])) {
            $new_input['vps_page_slug'] = sanitize_title($input['vps_page_slug']);
        }
        
        if (isset($input['cart_url'])) {
            $new_input['cart_url'] = esc_url_raw($input['cart_url']);
        }
        
        // Version management
        $old_options = get_option('whmcs_plans_settings');
        $was_auto_version = isset($old_options['auto_version']) && $old_options['auto_version'] === '1';
        $new_auto_version = isset($input['auto_version']) && $input['auto_version'] === '1';
        $bump_on_save = isset($input['bump_version']) && $input['bump_version'] === '1';
        
        // Check if user is switching FROM dev mode TO production mode
        if ($was_auto_version && !$new_auto_version) {
            $old_version = isset($old_options['script_version']) ? $old_options['script_version'] : '5.2';
            $new_input['script_version'] = $this->increment_version($old_version);
            
            add_settings_error(
                'whmcs_plans_settings',
                'version_auto_incremented',
                '✅ Development mode disabled. Script version automatically incremented to <strong>' . $new_input['script_version'] . '</strong> to clear user caches.',
                'success'
            );
        } 
        // Check if "Bump Version on Save" checkbox is checked
        elseif ($bump_on_save) {
            $old_version = isset($old_options['script_version']) ? $old_options['script_version'] : '5.2';
            $new_input['script_version'] = $this->increment_version($old_version);
            
            add_settings_error(
                'whmcs_plans_settings',
                'version_bumped',
                '✅ Script version incremented to <strong>' . $new_input['script_version'] . '</strong>',
                'success'
            );
        } 
        else {
            // Normal version handling
            if (isset($input['script_version'])) {
                $new_input['script_version'] = sanitize_text_field($input['script_version']);
            }
        }
        
        // Set auto-version flag
        $new_input['auto_version'] = $new_auto_version ? '1' : '0';

        // Flag images path (relative to wp-content/uploads)
        if (isset($input['flag_uploads_path'])) {
            $path = preg_replace('/[^0-9a-zA-Z\/_\-]/', '', $input['flag_uploads_path']);
            $new_input['flag_uploads_path'] = trim($path, '/') ? trim($path, '/') : '2025/03';
        }

        // Intel / Ryzen image paths (relative to wp-content/uploads, or full URL)
        foreach ( array( 'intel_image_path', 'ryzen_image_path' ) as $img_key ) {
            if ( isset( $input[ $img_key ] ) ) {
                $val = trim( $input[ $img_key ] );
                if ( filter_var( $val, FILTER_VALIDATE_URL ) ) {
                    $new_input[ $img_key ] = esc_url_raw( $val );
                } else {
                    $new_input[ $img_key ] = sanitize_text_field( $val );
                }
            }
        }
        
        return $new_input;
    }
    
    /**
     * Increment version number intelligently
     */
    public function increment_version($version) {
        $clean_version = preg_replace('/[^0-9.]/', '', $version);
        
        $parts = explode('.', $clean_version);
        
        if (count($parts) >= 2) {
            $parts[count($parts) - 1] = (int)$parts[count($parts) - 1] + 1;
            return implode('.', $parts);
        } elseif (count($parts) == 1) {
            return ((int)$parts[0] + 1) . '.0';
        } else {
            return time();
        }
    }
    
    /**
     * Sanitize locations from admin input. Normalizes structure for registry compatibility.
     */
    public function sanitize_locations($input) {
        if (!is_array($input)) {
            return array();
        }

        $locations = array();
        foreach ($input as $idx => $row) {
            $key = isset($row['key']) ? sanitize_key($row['key']) : '';
            if (empty($key)) {
                continue;
            }

            $group_ids_raw = isset($row['group_ids']) ? $row['group_ids'] : '';
            $group_ids = array_filter(array_map('trim', explode(',', is_string($group_ids_raw) ? $group_ids_raw : '')));
            $group_ids_expanded = array();
            foreach ($group_ids as $id) {
                $group_ids_expanded[] = $id;
                if (is_numeric($id)) {
                    $group_ids_expanded[] = (int) $id;
                }
            }
            $group_ids = array_values(array_unique($group_ids_expanded, SORT_REGULAR));

            $page_types = array();
            if (!empty($row['page_types']) && is_array($row['page_types'])) {
                $page_types = array_intersect($row['page_types'], array('dedicated', 'vps'));
            }

            $locations[$key] = array(
                'key'            => $key,
                'country'        => isset($row['country']) ? sanitize_text_field($row['country']) : '',
                'state'          => isset($row['state']) && $row['state'] !== '' ? sanitize_text_field($row['state']) : null,
                'city'           => isset($row['city']) && $row['city'] !== '' ? sanitize_text_field($row['city']) : null,
                'flag'           => isset($row['flag']) ? sanitize_text_field($row['flag']) : '',
                'group_ids'      => array_values($group_ids),
                'page_types'     => array_values($page_types),
                'multi_location' => ! empty($row['multi_location']),
            );
        }

        return $locations;
    }

    /**
     * Section descriptions
     */
    public function api_section_info() {
        echo '<p>Enter your WHMCS API credentials. You can find these in your WHMCS admin: <strong>Setup → Staff Management → API Credentials</strong></p>';
    }
    
    public function page_section_info() {
        echo '<p>Enter the exact page slugs where your pricing plans are displayed. The slug is the URL-friendly version of the page name.</p>';
        echo '<p><em>Example: If your page URL is <code>yoursite.com/dedicated-servers</code>, the slug is <code>dedicated-servers</code></em></p>';
    }
    
    public function cart_section_info() {
        echo '<p>Enter the full URL to your WHMCS shopping cart page. This is where the "Order Now" buttons will link to.</p>';
    }
    
    public function locations_section_info() {
        echo '<p>Manage locations used for plan display (country, flag, WHMCS group mapping). Leave empty to use built-in defaults. Each location maps WHMCS product groups to metadata shown on plan cards.</p>';
        echo '<p><em>group_ids: Comma-separated WHMCS group IDs (e.g. <code>dedicated_chicago</code> or <code>3</code>). page_types: Where this location appears (dedicated / vps).</em></p>';
        echo '<p><strong>VPS Elementor pages:</strong> Replace hardcoded location tabs with shortcode <code>[whmcs_vps_tabs]</code> so locations update automatically when you save here.</p>';
    }

    public function flag_uploads_path_callback() {
        $options = get_option('whmcs_plans_settings');
        $value = isset($options['flag_uploads_path']) ? $options['flag_uploads_path'] : '2025/03';
        echo '<input type="text" id="flag_uploads_path" name="whmcs_plans_settings[flag_uploads_path]" value="' . esc_attr($value) . '" class="regular-text" placeholder="2025/03" />';
        echo '<p class="description">Path under <code>wp-content/uploads/</code> where location flag images are stored (e.g. <code>2024/07</code> or <code>2025/03</code>). Flag field in each location is the filename without path (e.g. <code>image-2</code> or <code>netherlands</code>).</p>';
    }

    public function intel_image_path_callback() {
        $options = get_option('whmcs_plans_settings');
        $value = isset($options['intel_image_path']) ? $options['intel_image_path'] : '';
        echo '<input type="text" id="intel_image_path" name="whmcs_plans_settings[intel_image_path]" value="' . esc_attr($value) . '" class="regular-text" placeholder="2025/06/intel.svg" />';
        echo '<p class="description">Path under <code>wp-content/uploads/</code> to the Intel CPU logo (e.g. <code>2025/06/intel.svg</code>), or a full URL. Used on dedicated plan cards.</p>';
    }

    public function ryzen_image_path_callback() {
        $options = get_option('whmcs_plans_settings');
        $value = isset($options['ryzen_image_path']) ? $options['ryzen_image_path'] : '';
        echo '<input type="text" id="ryzen_image_path" name="whmcs_plans_settings[ryzen_image_path]" value="' . esc_attr($value) . '" class="regular-text" placeholder="2025/06/ryzen.svg" />';
        echo '<p class="description">Path under <code>wp-content/uploads/</code> to the Ryzen CPU logo (e.g. <code>2025/06/ryzen.svg</code>), or a full URL. Used on dedicated plan cards.</p>';
    }

    public function version_section_info() {
        echo '<div style="background: #f0f6fc; border: 1px solid #c3d9ed; border-radius: 4px; padding: 15px; margin-bottom: 20px;">';
        echo '<h4 style="margin-top: 0;">📘 Understanding Version Control Modes:</h4>';
        
        echo '<div style="margin-bottom: 15px;">';
        echo '<strong style="color: #2271b1;">🟢 Production Mode (Recommended for Live Sites)</strong>';
        echo '<ul style="margin-left: 20px;">';
        echo '<li>✅ <strong>Browser caching enabled</strong> - Fast page loads for visitors</li>';
        echo '<li>✅ <strong>Manual version control</strong> - You control when to update (e.g., 5.2 → 5.3)</li>';
        echo '<li>✅ <strong>Low bandwidth usage</strong> - Scripts cached until version changes</li>';
        echo '<li>✅ <strong>Optimal performance</strong> - No performance impact</li>';
        echo '<li><strong>When to use:</strong> Always use this on your live website</li>';
        echo '</ul>';
        echo '</div>';
        
        echo '<div style="margin-bottom: 0;">';
        echo '<strong style="color: #d63638;">🔴 Development Mode (Testing Only)</strong>';
        echo '<ul style="margin-left: 20px;">';
        echo '<li>⚠️ <strong>Browser caching disabled</strong> - Scripts reload every page view</li>';
        echo '<li>⚠️ <strong>Automatic timestamp versioning</strong> - Prevents all caching</li>';
        echo '<li>⚠️ <strong>Higher bandwidth usage</strong> - Every visitor downloads fresh files</li>';
        echo '<li>⚠️ <strong>Slower page loads</strong> - No cache benefits</li>';
        echo '<li><strong>When to use:</strong> Only when actively developing/testing JavaScript changes</li>';
        echo '<li><strong style="color: #d63638;">Important:</strong> Always disable this before returning to production!</li>';
        echo '</ul>';
        echo '</div>';
        
        echo '</div>';
        
        echo '<p><strong>💡 Workflow:</strong> Enable Development Mode → Make JS changes → Test → Disable Development Mode (version auto-increments) → Users get fresh files!</p>';
    }
    
    /**
     * Field callbacks
     */
    public function locations_callback() {
        $locations = get_option('whmcs_locations', array());
        $page_types_options = array('dedicated' => 'Dedicated', 'vps' => 'VPS');
        ?>
        <style>
        .whmcs-locations-wrap { max-width: 100%; overflow-x: auto; }
        .whmcs-locations-table { border-collapse: collapse; margin: 0; width: 100%; box-shadow: 0 1px 3px rgba(0,0,0,.08); border-radius: 4px; overflow: hidden; }
        .whmcs-locations-table thead { background: #f6f7f7; border-bottom: 1px solid #c3c4c7; }
        .whmcs-locations-table th { padding: 12px 14px; text-align: left; font-weight: 600; color: #1d2327; }
        .whmcs-locations-table th.whmcs-sortable { cursor: pointer; user-select: none; white-space: nowrap; }
        .whmcs-locations-table th.whmcs-sortable:hover { background: #eef0f1; color: #2271b1; }
        .whmcs-locations-table th .whmcs-sort-icon { opacity: 0.4; margin-left: 4px; font-size: 11px; }
        .whmcs-locations-table th.whmcs-sorted-asc .whmcs-sort-icon::after { content: " ▲"; opacity: 1; color: #2271b1; }
        .whmcs-locations-table th.whmcs-sorted-desc .whmcs-sort-icon::after { content: " ▼"; opacity: 1; color: #2271b1; }
        .whmcs-locations-table tbody tr { background: #fff; border-bottom: 1px solid #f0f0f1; transition: background .15s; }
        .whmcs-locations-table tbody tr:hover { background: #f9f9f9; }
        .whmcs-locations-table tbody tr:last-child { border-bottom: none; }
        .whmcs-locations-table td { padding: 10px 14px; vertical-align: middle; }
        .whmcs-locations-table td input[type="text"] { width: 100%; max-width: 140px; padding: 6px 10px; border: 1px solid #8c8f94; border-radius: 3px; }
        .whmcs-locations-table td input[type="text"]:focus { border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; outline: none; }
        .whmcs-locations-table .whmcs-col-key input { max-width: 120px; font-family: Consolas, monospace; }
        .whmcs-locations-table .whmcs-col-flag input { max-width: 60px; }
        .whmcs-locations-table .whmcs-col-page-types label { display: block; margin: 2px 0; font-weight: normal; }
        .whmcs-locations-table .whmcs-col-actions { width: 90px; text-align: center; }
        .whmcs-locations-table .whmcs-remove-location { color: #b32d2e; border-color: #b32d2e; padding: 4px 10px; font-size: 12px; }
        .whmcs-locations-table .whmcs-remove-location:hover { background: #b32d2e; color: #fff; }
        #whmcs-add-location { margin-top: 12px; }
        .whmcs-locations-empty { padding: 24px; text-align: center; color: #646970; background: #f6f7f7; border: 1px dashed #c3c4c7; border-radius: 4px; margin-bottom: 12px; }
        </style>
        <div class="whmcs-locations-wrap">
            <div class="whmcs-locations-empty" id="whmcs-locations-empty-msg" style="<?php echo empty($locations) ? '' : 'display:none;'; ?>">No locations yet. Add one below or save to use built-in defaults.</div>
            <table class="whmcs-locations-table widefat" id="whmcs-locations-table">
                <thead>
                    <tr>
                        <th class="whmcs-sortable" data-col="0" data-type="text"><span>Key</span><span class="whmcs-sort-icon"></span></th>
                        <th class="whmcs-sortable" data-col="1" data-type="text"><span>Country</span><span class="whmcs-sort-icon"></span></th>
                        <th class="whmcs-sortable" data-col="2" data-type="text"><span>State</span><span class="whmcs-sort-icon"></span></th>
                        <th class="whmcs-sortable" data-col="3" data-type="text"><span>City</span><span class="whmcs-sort-icon"></span></th>
                        <th class="whmcs-sortable" data-col="4" data-type="text"><span>Flag</span><span class="whmcs-sort-icon"></span></th>
                        <th class="whmcs-sortable" data-col="5" data-type="text"><span>Group IDs</span><span class="whmcs-sort-icon"></span></th>
                        <th class="whmcs-sortable" data-col="6" data-type="text"><span>Page Types</span><span class="whmcs-sort-icon"></span></th>
                        <th title="Multi-location: derive per-product location from description">Multi-loc</th>
                        <th class="whmcs-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody id="whmcs-locations-tbody">
                    <?php
                    if (!empty($locations)) {
                        foreach ($locations as $key => $loc) {
                            $group_ids_str = isset($loc['group_ids']) && is_array($loc['group_ids']) ? implode(', ', array_values(array_unique(array_map(function($x) { return (string) $x; }, $loc['group_ids'])))) : '';
                            $page_types = isset($loc['page_types']) && is_array($loc['page_types']) ? $loc['page_types'] : array();
                            $is_multi_loc = ! empty($loc['multi_location']);
                            ?>
                            <tr class="whmcs-location-row">
                                <td class="whmcs-col-key"><input type="text" name="whmcs_locations[<?php echo esc_attr($key); ?>][key]" value="<?php echo esc_attr($key); ?>" required placeholder="e.g. usa_chicago" /></td>
                                <td><input type="text" name="whmcs_locations[<?php echo esc_attr($key); ?>][country]" value="<?php echo esc_attr(isset($loc['country']) ? $loc['country'] : ''); ?>" placeholder="USA" /></td>
                                <td><input type="text" name="whmcs_locations[<?php echo esc_attr($key); ?>][state]" value="<?php echo esc_attr(isset($loc['state']) ? $loc['state'] : ''); ?>" placeholder="Illinois" /></td>
                                <td><input type="text" name="whmcs_locations[<?php echo esc_attr($key); ?>][city]" value="<?php echo esc_attr(isset($loc['city']) ? $loc['city'] : ''); ?>" placeholder="Chicago" /></td>
                                <td class="whmcs-col-flag"><input type="text" name="whmcs_locations[<?php echo esc_attr($key); ?>][flag]" value="<?php echo esc_attr(isset($loc['flag']) ? $loc['flag'] : ''); ?>" placeholder="usa" /></td>
                                <td><input type="text" name="whmcs_locations[<?php echo esc_attr($key); ?>][group_ids]" value="<?php echo esc_attr($group_ids_str); ?>" placeholder="dedicated_chicago" title="Comma-separated" /></td>
                                <td class="whmcs-col-page-types">
                                    <?php foreach ($page_types_options as $pt_val => $pt_label) : ?>
                                        <label><input type="checkbox" name="whmcs_locations[<?php echo esc_attr($key); ?>][page_types][]" value="<?php echo esc_attr($pt_val); ?>" <?php echo in_array($pt_val, $page_types, true) ? 'checked' : ''; ?> /> <?php echo esc_html($pt_label); ?></label>
                                    <?php endforeach; ?>
                                </td>
                                <td style="text-align:center;"><input type="checkbox" name="whmcs_locations[<?php echo esc_attr($key); ?>][multi_location]" value="1" <?php echo $is_multi_loc ? 'checked' : ''; ?> /></td>
                                <td class="whmcs-col-actions"><button type="button" class="button whmcs-remove-location">Remove</button></td>
                            </tr>
                            <?php
                        }
                    }
                    ?>
                </tbody>
            </table>
            <p><button type="button" class="button button-primary" id="whmcs-add-location">+ Add new location</button></p>
        </div>
        <script type="text/javascript">
        jQuery(function($) {
            var rowIndex = 0;
            var pageTypesOptions = <?php echo wp_json_encode($page_types_options); ?>;
            var sortCol = -1, sortDir = 1;

            function getCellValue(row, colIndex) {
                var cell = row.cells[colIndex];
                if (!cell) return '';
                var input = cell.querySelector('input[type="text"]');
                if (input) return (input.value || '').toLowerCase();
                var checkboxes = cell.querySelectorAll('input[type="checkbox"]:checked');
                return checkboxes.length ? Array.from(checkboxes).map(function(cb){ return cb.value; }).join(',') : '';
            }

            $('#whmcs-locations-table thead th.whmcs-sortable').on('click', function() {
                var col = parseInt($(this).data('col'), 10);
                sortDir = (sortCol === col) ? -sortDir : 1;
                sortCol = col;
                $('#whmcs-locations-table thead th').removeClass('whmcs-sorted-asc whmcs-sorted-desc');
                $(this).addClass(sortDir === 1 ? 'whmcs-sorted-asc' : 'whmcs-sorted-desc');

                var tbody = $('#whmcs-locations-tbody');
                var rows = tbody.find('tr').get();
                rows.sort(function(a, b) {
                    var va = getCellValue(a, col), vb = getCellValue(b, col);
                    var cmp = va.localeCompare(vb, undefined, { numeric: true });
                    return sortDir * cmp;
                });
                $.each(rows, function(i, row) { tbody.append(row); });
            });

            $('#whmcs-add-location').on('click', function() {
                rowIndex++;
                var newKey = 'new_' + rowIndex;
                var row = '<tr class="whmcs-location-row">' +
                    '<td class="whmcs-col-key"><input type="text" name="whmcs_locations[' + newKey + '][key]" value="" required placeholder="e.g. usa_chicago" /></td>' +
                    '<td><input type="text" name="whmcs_locations[' + newKey + '][country]" value="" placeholder="USA" /></td>' +
                    '<td><input type="text" name="whmcs_locations[' + newKey + '][state]" value="" placeholder="Illinois" /></td>' +
                    '<td><input type="text" name="whmcs_locations[' + newKey + '][city]" value="" placeholder="Chicago" /></td>' +
                    '<td class="whmcs-col-flag"><input type="text" name="whmcs_locations[' + newKey + '][flag]" value="" placeholder="usa" /></td>' +
                    '<td><input type="text" name="whmcs_locations[' + newKey + '][group_ids]" value="" placeholder="dedicated_chicago" /></td>' +
                    '<td class="whmcs-col-page-types">' + Object.keys(pageTypesOptions).map(function(pt) {
                        return '<label><input type="checkbox" name="whmcs_locations[' + newKey + '][page_types][]" value="' + pt + '" /> ' + pageTypesOptions[pt] + '</label>';
                    }).join('') + '</td>' +
                    '<td style="text-align:center;"><input type="checkbox" name="whmcs_locations[' + newKey + '][multi_location]" value="1" /></td>' +
                    '<td class="whmcs-col-actions"><button type="button" class="button whmcs-remove-location">Remove</button></td>' +
                    '</tr>';
                $('#whmcs-locations-tbody').append(row);
                $('#whmcs-locations-empty-msg').hide();
            });

            $(document).on('click', '.whmcs-remove-location', function() {
                $(this).closest('tr').remove();
                if ($('#whmcs-locations-tbody tr').length === 0) {
                    $('#whmcs-locations-empty-msg').show();
                }
            });
        });
        </script>
        <?php
    }

    public function api_url_callback() {
        $value = isset($this->options['api_url']) ? esc_attr($this->options['api_url']) : '';
        echo '<input type="url" id="api_url" name="whmcs_plans_settings[api_url]" value="' . $value . '" class="regular-text" placeholder="https://yoursite.com/whmcs/includes/api.php" required />';
        echo '<p class="description">Full URL to your WHMCS API endpoint (usually ends with /includes/api.php)</p>';
    }
    
    public function api_identifier_callback() {
        $value = isset($this->options['api_identifier']) ? esc_attr($this->options['api_identifier']) : '';
        echo '<input type="text" id="api_identifier" name="whmcs_plans_settings[api_identifier]" value="' . $value . '" class="regular-text" required />';
        echo '<p class="description">Your WHMCS API Identifier</p>';
    }
    
    public function api_secret_callback() {
        $value = isset($this->options['api_secret']) ? esc_attr($this->options['api_secret']) : '';
        
        if (empty($value)) {
            echo '<input type="password" id="api_secret" name="whmcs_plans_settings[api_secret]" placeholder="Enter API secret" class="regular-text" required />';
        } else {
            echo '<input type="password" id="api_secret_display" value="••••••••••••" disabled class="regular-text" />';
            echo '<button type="button" id="change_secret_btn" class="button" style="margin-left: 10px;">Change Secret</button>';
            echo '<div id="secret_change_field" style="display:none; margin-top: 10px;">';
            echo '<input type="password" name="whmcs_plans_settings[api_secret]" placeholder="Enter new API secret" class="regular-text" />';
            echo '</div>';
            echo '<script>
                document.getElementById("change_secret_btn").onclick = function() {
                    document.getElementById("api_secret_display").style.display = "none";
                    this.style.display = "none";
                    document.getElementById("secret_change_field").style.display = "block";
                };
            </script>';
        }
        echo '<p class="description">Your WHMCS API Secret (keep this secure!)</p>';
    }
    
    public function dedicated_page_slug_callback() {
        $value = isset($this->options['dedicated_page_slug']) ? esc_attr($this->options['dedicated_page_slug']) : 'dedicated-servers-5';
        echo '<input type="text" id="dedicated_page_slug" name="whmcs_plans_settings[dedicated_page_slug]" value="' . $value . '" class="regular-text" required />';
        echo '<p class="description">Page slug where dedicated server plans are displayed</p>';
    }
    
    public function vps_page_slug_callback() {
        $value = isset($this->options['vps_page_slug']) ? esc_attr($this->options['vps_page_slug']) : 'vps-hosting';
        echo '<input type="text" id="vps_page_slug" name="whmcs_plans_settings[vps_page_slug]" value="' . $value . '" class="regular-text" required />';
        echo '<p class="description">Page slug where VPS plans are displayed</p>';
    }
    
    public function cart_url_callback() {
        $value = isset($this->options['cart_url']) ? esc_attr($this->options['cart_url']) : '';
        echo '<input type="url" id="cart_url" name="whmcs_plans_settings[cart_url]" value="' . $value . '" class="regular-text" placeholder="https://yoursite.com/whmcs/cart.php" required />';
        echo '<p class="description">Full URL to your WHMCS cart page (usually ends with /cart.php)</p>';
    }
    
    public function script_version_callback() {
        $value = isset($this->options['script_version']) ? esc_attr($this->options['script_version']) : '5.2';
        $auto_version = isset($this->options['auto_version']) && $this->options['auto_version'] === '1';
        
        echo '<input type="text" id="script_version" name="whmcs_plans_settings[script_version]" value="' . $value . '" class="regular-text" ' . ($auto_version ? 'readonly style="background-color: #f0f0f0;"' : '') . ' />';
        echo '<p class="description">Current version: <strong>' . esc_html($value) . '</strong></p>';
        echo '<p class="description">💡 Increment this version (e.g., 5.2 → 5.3) when you update JavaScript files to clear browser cache.</p>';
    }
    
    public function bump_version_callback() {
        $auto_version = isset($this->options['auto_version']) && $this->options['auto_version'] === '1';
        
        if ($auto_version) {
            echo '<p class="description">Version bumping is disabled while Development Mode is active.</p>';
        } else {
            echo '<label style="display: flex; align-items: center; gap: 8px;">';
            echo '<input type="checkbox" id="bump_version" name="whmcs_plans_settings[bump_version]" value="1" />';
            echo '<span>Increment version number when saving (clears user caches)</span>';
            echo '</label>';
            echo '<p class="description">Check this to automatically bump the version when you save settings.</p>';
        }
    }
    
    public function auto_version_callback() {
        $checked = isset($this->options['auto_version']) && $this->options['auto_version'] === '1' ? 'checked' : '';
        $current_version = isset($this->options['script_version']) ? $this->options['script_version'] : '5.2';
        
        echo '<label style="display: flex; align-items: center; gap: 8px;">';
        echo '<input type="checkbox" id="auto_version" name="whmcs_plans_settings[auto_version]" value="1" ' . $checked . ' />';
        echo '<span><strong>Enable Development Mode</strong> (Auto-versioning with timestamps)</span>';
        echo '</label>';
        
        if ($checked) {
            echo '<div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; margin-top: 10px;">';
            echo '<p style="margin: 0; color: #856404;"><strong>🔴 Development Mode is Active</strong></p>';
            echo '<p style="margin: 5px 0 0 0; color: #856404;">Scripts will reload on every page view. Browser caching is disabled. This may impact site performance.</p>';
            echo '</div>';
            echo '<p class="description" style="margin-top: 10px;">🔄 <strong>When you disable this:</strong> Version will automatically increment from <code>' . esc_html($current_version) . '</code> to <code>' . esc_html($this->increment_version($current_version)) . '</code> to clear all user caches.</p>';
        } else {
            echo '<p class="description" style="margin-top: 10px;">✅ <strong>Production Mode Active:</strong> Browser caching enabled for optimal performance.</p>';
        }
        
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('#auto_version').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#script_version').prop('readonly', true).css('background-color', '#f0f0f0');
                } else {
                    $('#script_version').prop('readonly', false).css('background-color', '#fff');
                }
            });
            
            if ($('#auto_version').is(':checked')) {
                $('#script_version').css('background-color', '#f0f0f0');
            }
        });
        </script>
        <?php
    }
    
    /**
     * Test WHMCS Connection
     */
    public function test_connection_callback() {
        check_ajax_referer('whmcs_test_connection', 'security');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }
        
        $options = get_option('whmcs_plans_settings');
        
        if (empty($options['api_url']) || empty($options['api_identifier']) || empty($options['api_secret'])) {
            wp_send_json_error(array('message' => 'API credentials not configured'));
        }
        
        $response = wp_remote_post($options['api_url'], array(
            'body' => array(
                'identifier' => $options['api_identifier'],
                'secret' => $options['api_secret'],
                'action' => 'GetProducts',
                'responsetype' => 'json'
            ),
            'timeout' => 15
        ));
        
        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => 'Connection failed: ' . $response->get_error_message()));
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['result']) && $data['result'] === 'success') {
            $product_count = isset($data['products']['product']) ? count($data['products']['product']) : 0;
            wp_send_json_success(array('message' => "Connection successful! Found {$product_count} products."));
        } else {
            $error = isset($data['message']) ? $data['message'] : 'Unknown error';
            wp_send_json_error(array('message' => 'API Error: ' . $error));
        }
    }
    
    /**
     * Force Version Bump
     */
    public function force_version_bump_callback() {
        check_ajax_referer('whmcs_force_version_bump', 'security');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }
        
        $options = get_option('whmcs_plans_settings');
        $old_version = isset($options['script_version']) ? $options['script_version'] : '5.2';
        $new_version = $this->increment_version($old_version);
        
        $options['script_version'] = $new_version;
        update_option('whmcs_plans_settings', $options);
        
        // Clear cache too
        $this->clear_all_cache();
        
        wp_send_json_success(array(
            'message' => "Version bumped from {$old_version} to {$new_version}! Cache cleared."
        ));
    }
}

// Initialize the settings page
if (is_admin()) {
    $whmcs_plans_settings = new WHMCS_Plans_Settings();
}

/**
 * Helper function to get settings
 */
function whmcs_get_setting($key, $default = '') {
    $options = get_option('whmcs_plans_settings');
    return isset($options[$key]) ? $options[$key] : $default;
}

/**
 * Get current script version
 */
function whmcs_get_script_version() {
    $options = get_option('whmcs_plans_settings');
    
    // Check if auto-versioning is enabled (Development Mode)
    if (isset($options['auto_version']) && $options['auto_version'] === '1') {
        return time(); // Returns current timestamp for cache busting
    }
    
    // Return manual version or default (Production Mode)
    return isset($options['script_version']) ? $options['script_version'] : WHMCS_PLANS_VERSION;
}