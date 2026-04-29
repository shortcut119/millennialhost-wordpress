<?php
// whmcs-scraper.php
require_once(get_template_directory() . '/class-whmcs-cache.php');

class WHMCSScraper {
    private $cache;

    public function __construct() {
        $this->cache = new WHMCSCache();
    }

    // The existing get_whmcs_products_from_html function
    function get_whmcs_products_from_html($atts) {
        // Default attributes
        $atts = shortcode_atts([
            'store_url' => '', // URL of the store page to scrape
            'group_id' => '',  // Optional: filter by group (can be used for URL parameters)
        ], $atts);
        
        if (empty($atts['store_url'])) {
            return 'Error: store_url parameter is required';
        }
        
        // Fetch the HTML content from the store page
        $response = wp_remote_get($atts['store_url'], [
            'timeout' => 30,
            'user-agent' => 'WordPress/' . get_bloginfo('version') . '; ' . home_url()
        ]);
        
        if (is_wp_error($response)) {
            return 'Error connecting to store page: ' . $response->get_error_message();
        }
        
        $html_content = wp_remote_retrieve_body($response);
        if (empty($html_content)) {
            return 'Error: No content received from store page';
        }
        
        // Parse HTML content
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html_content);
        $xpath = new DOMXPath($dom);
        
        // Find all product containers
        $productContainers = $xpath->query('//div[contains(@class, "products") and contains(@class, "price-table")]');
        
        if ($productContainers->length === 0) {
            return 'No products found on the store page';
        }
        
        ob_start();
        
        foreach ($productContainers as $container) {
            // Extract product ID from the container
            $productId = '';
            if ($container->hasAttribute('id')) {
                $productId = $container->getAttribute('id');
                $productId = preg_replace('/[^0-9]/', '', $productId); // Extract numbers only
            }
            
            // Extract product name
            $nameNode = $xpath->query('.//h5[contains(@id, "-name")]', $container)->item(0);
            $productName = $nameNode ? trim($nameNode->textContent) : 'Unknown Product';
            
            // Extract price
            $priceNode = $xpath->query('.//span[@class="price"]', $container)->item(0);
            $price = '';
            if ($priceNode) {
                $priceText = $priceNode->textContent;
                preg_match('/\$([0-9,.]+)/', $priceText, $matches);
                $price = isset($matches[1]) ? $matches[1] : '0.00';
            }
            
            // Extract order URL and check stock status
            $orderNode = $xpath->query('.//a[contains(@href, "cart.php")]', $container)->item(0);
            $orderUrl = $orderNode ? $orderNode->getAttribute('href') : '#';
            
            // Check for out of stock status in footer
            $footerNode = $xpath->query('.//footer', $container)->item(0);
            $isOutOfStock = false;
            $stockText = '';
            
            if ($footerNode) {
                $footerText = trim($footerNode->textContent);
                // Check for various out of stock indicators
                if (stripos($footerText, 'out of stock') !== false ||
                    stripos($footerText, 'unavailable') !== false ||
                    stripos($footerText, 'sold out') !== false ||
                    stripos($footerText, 'not available') !== false) {
                    $isOutOfStock = true;
                    $stockText = $footerText;
                }
            }
            
            // Make sure URL is absolute
            if (!preg_match('/^https?:\/\//', $orderUrl)) {
                $parsedStoreUrl = parse_url($atts['store_url']);
                $baseUrl = $parsedStoreUrl['scheme'] . '://' . $parsedStoreUrl['host'];
                $orderUrl = $baseUrl . $orderUrl;
            }
            
            // Extract features from the description list
            $descriptionNode = $xpath->query('.//li[contains(@id, "-description")]//ul[@class="list-unstyled pricing-feature-list"]', $container)->item(0);
            
            $features = [];
            $cpuScore = '';
            $cpuSpeed = '';
            $planTag = '';
            $location = '';
            
            if ($descriptionNode) {
                $featureItems = $xpath->query('.//li', $descriptionNode);
                
                foreach ($featureItems as $li) {
                    $text = trim($li->textContent);
                    if (empty($text)) continue;
                    
                    // Extract special tags (promos, locations, etc.)
                    if (preg_match('/Memory|Budget|Performance|Big Storage|Gaming|off/i', $text)) {
                        $planTag = $text;
                        continue;
                    }
                    
                    // Extract location info
                    if (stripos($text, 'location') !== false || 
                        preg_match('/\b(US|UK|EU|Asia|America|Europe|USA)\b/i', $text)) {
                        $location = $text;
                        continue;
                    }
                    
                    // Extract CPU Score (numbers only)
                    if (stripos($text, 'CPU Score') !== false) {
                        preg_match('/(\d+)/', $text, $matches);
                        $cpuScore = isset($matches[1]) ? $matches[1] : '';
                        continue;
                    }
                    
                    // Extract CPU Speed from cores info
                    if (stripos($text, 'Cores') !== false) {
                        $cpuSpeed = $text; // Store the entire line
                    }
                    
                    // Classify features by keywords
                    $class = '';
                    $suffix = '';
                    
                    if (stripos($text, 'xeon') !== false || 
                        stripos($text, 'ryzen') !== false || 
                        stripos($text, 'intel') !== false || 
                        stripos($text, 'amd') !== false ||
                        stripos($text, 'vCPU') !== false ||
                        stripos($text, 'Cores') !== false) {
                        $class = 'whmcs-cpu';
                    } elseif (stripos($text, 'ram') !== false || 
                              stripos($text, 'ddr') !== false ||
                              stripos($text, 'GB') !== false && stripos($text, 'RAM') !== false) {
                        $class = 'whmcs-ram';
                        // Clean RAM text
                        $text = str_ireplace(' RAM', '', $text);
                        $text = str_ireplace('RAM ', '', $text);
                        $text = trim($text);
                    } elseif (stripos($text, 'storage') !== false || 
                              stripos($text, 'NVMe SSD') !== false || 
                              stripos($text, 'HDD') !== false || 
                              stripos($text, 'SSD') !== false ||
                              (stripos($text, 'GB') !== false && stripos($text, 'Storage') !== false)) {
                        $class = 'whmcs-storage';
                    } elseif (stripos($text, 'Port') !== false) {
                        $class = 'whmcs-port';
                        // Handle port text separation
                        if (stripos($text, ' Port') !== false) {
                            $parts = preg_split('/\s+Port\s*/i', $text, 2);
                            $text = trim($parts[0]);
                            $suffix = ' Port' . (isset($parts[1]) ? ' ' . trim($parts[1]) : '');
                        } elseif (stripos($text, 'Port ') !== false) {
                            $parts = preg_split('/Port\s+/i', $text, 2);
                            $suffix = 'Port ';
                            $text = isset($parts[1]) ? trim($parts[1]) : $text;
                        }
                    } elseif (stripos($text, 'Unmetered') !== false || 
                              stripos($text, 'Bandwidth') !== false ||
                              stripos($text, 'metered') !== false) {
                        $class = 'whmcs-bandwidth';
                        // Clean bandwidth text
                        $text = str_ireplace('Bandwidth', '', $text);
                        $text = trim(preg_replace('/\s+/', ' ', $text));
                    } elseif (stripos($text, 'network') !== false || 
                              stripos($text, 'Gbps') !== false ||
                              stripos($text, 'Mbps') !== false) {
                        $class = 'whmcs-network';
                    } elseif (stripos($text, 'uptime') !== false) {
                        $class = 'whmcs-uptime';
                    } elseif (stripos($text, 'support') !== false) {
                        $class = 'whmcs-support';
                    } elseif (stripos($text, 'IP') !== false && stripos($text, 'Dedicated') !== false) {
                        $class = 'whmcs-ip';
                    }
                    
                    $features[] = [
                        'text' => $text,
                        'class' => $class,
                        'suffix' => $suffix
                    ];
                }
            }
            
            // Output the product card
            $cardClasses = 'whmcs-plan-card';
            if ($isOutOfStock) {
                $cardClasses .= ' pricing-plan-out-of-stock';
            }
            ?>
            <div class="<?php echo esc_attr($cardClasses); ?>" data-plan-tag="<?php echo esc_attr($planTag); ?>">
                <div class="whmcs-title"><?php echo esc_html($productName); ?></div>
                <div class="whmcs-price">$<?php echo esc_html($price); ?></div>
                <?php if ($planTag): ?>
                    <div class="whmcs-plan-tag"><?php echo esc_html($planTag); ?></div>
                <?php endif; ?>
                <?php if ($cpuScore): ?>
                    <div class="whmcs-cpu-score"><?php echo esc_html($cpuScore); ?></div>
                <?php endif; ?>
                <?php if ($cpuSpeed): ?>
                    <div class="whmcs-speed"><?php echo esc_html($cpuSpeed); ?></div>
                <?php endif; ?>
                <?php if ($location): ?>
                    <div class="whmcs-location"><?php echo esc_html($location); ?></div>
                <?php endif; ?>
                <div class="whmcs-delivery">Instant Setup</div>
                <?php if ($isOutOfStock): ?>
                    <div class="whmcs-stock-status"><?php echo esc_html($stockText); ?></div>
                <?php endif; ?>
                <ul class="whmcs-feature-list">
                    <?php foreach ($features as $f): ?>
                        <li>
                            <span class="<?php echo esc_attr($f['class']); ?>"><?php echo esc_html($f['text']); ?></span><?php echo esc_html($f['suffix']); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($isOutOfStock): ?>
                    <div class="whmcs-out-of-stock-button">Out of Stock</div>
                <?php else: ?>
                    <a class="whmcs-deploy-button" href="<?php echo esc_url($orderUrl); ?>">Order Now</a>
                <?php endif; ?>
            </div>
            <?php
        }
        
        return ob_get_clean();
    }

    public function update_all_caches() {
        // Define the URLs to scrape and their corresponding cache keys
        $scrape_configs = [
            // VPS URLs
            'vps_netherlands' => 'https://millenial.host/portal/store/the-netherlands',
            'vps_ddos_hk' => 'https://millenial.host/portal/store/ddos-protected-vps-hk',
            'vps_uk' => 'https://millenial.host/portal/store/virtual-private-servers-united-kingdom-uk',
            'vps_promos' => 'https://millenial.host/portal/store/promos',
            'vps_hong_kong' => 'https://millenial.host/portal/store/virtual-private-servers-vps-hong-kong',
            'vps_lithuania' => 'https://millenial.host/portal/store/virtual-private-servers-lithuania',
            
            // Dedicated Server URLs
            'dedicated_global' => 'https://millenial.host/portal/store/global-dedicated-servers',
            'dedicated_gpu' => 'https://millenial.host/portal/store/gpu-ai-servers',
            'dedicated_switzerland_vps' => 'https://millenial.host/portal/store/virtual-private-servers-switzerland',
            'dedicated_storage' => 'https://millenial.host/portal/store/high-storage-capacity-servers',
            'dedicated_utah' => 'https://millenial.host/portal/store/dedicated-servers-utah',
            'dedicated_san_francisco' => 'https://millenial.host/portal/store/dedicated-servers-san-francisco',
            'dedicated_los_angeles' => 'https://millenial.host/portal/store/dedicated-servers-los-angeles-la',
            'dedicated_new_york' => 'https://millenial.host/portal/store/dedicated-servers-new-york',
            'dedicated_dallas' => 'https://millenial.host/portal/store/dedicated-servers-dallas',
            'dedicated_chicago' => 'https://millenial.host/portal/store/dedicated-servers-chicago',
            'dedicated_switzerland' => 'https://millenial.host/portal/store/dedicated-servers-switzerland',
            'dedicated_norway' => 'https://millenial.host/portal/store/dedicated-servers-norway',
            'dedicated_general' => 'https://millenial.host/portal/store/dedicated-servers',
            'dedicated_promos_netherlands' => 'https://millenial.host/portal/store/dedicated-servers-promos-the-netherlands',
        ];

        foreach ($scrape_configs as $key => $url) {
            $html_content = $this->get_whmcs_products_from_html(['store_url' => $url]);
            if (!empty($html_content) && !str_contains($html_content, 'Error:')) {
                $this->cache->set($key, $html_content);
                error_log("WHMCSScraper: Successfully cached {$key} from {$url}");
            } else {
                error_log("WHMCSScraper: Failed to update cache for {$key} from {$url}. Error: {$html_content}");
            }
        }
    }

    public function get_available_cache_keys() {
        return [
            // VPS Cache Keys
            'vps_netherlands' => 'VPS Netherlands',
            'vps_ddos_hk' => 'VPS DDoS Protected Hong Kong',
            'vps_uk' => 'VPS United Kingdom',
            'vps_promos' => 'VPS Promos',
            'vps_hong_kong' => 'VPS Hong Kong',
            'vps_lithuania' => 'VPS Lithuania',
            
            // Dedicated Server Cache Keys
            'dedicated_global' => 'Global Dedicated Servers',
            'dedicated_gpu' => 'GPU AI Servers',
            'dedicated_switzerland_vps' => 'Switzerland VPS',
            'dedicated_storage' => 'High Storage Servers',
            'dedicated_utah' => 'Dedicated Utah',
            'dedicated_san_francisco' => 'Dedicated San Francisco',
            'dedicated_los_angeles' => 'Dedicated Los Angeles',
            'dedicated_new_york' => 'Dedicated New York',
            'dedicated_dallas' => 'Dedicated Dallas',
            'dedicated_chicago' => 'Dedicated Chicago',
            'dedicated_switzerland' => 'Dedicated Switzerland',
            'dedicated_norway' => 'Dedicated Norway',
            'dedicated_general' => 'Dedicated Servers',
            'dedicated_promos_netherlands' => 'Dedicated Promos Netherlands',
        ];
    }
}

// Register the main shortcode for cached products
// Replace the existing shortcode registration with this improved version

add_shortcode('whmcs_cached_products', function($atts) {
    // Prevent execution during admin/AJAX requests that might cause issues
    if (is_admin() && !wp_doing_ajax()) {
        return '';
    }
    
    try {
        // Validate attributes
        $atts = shortcode_atts([
            'type' => 'dedicated_global'
        ], $atts);
        
        // Sanitize the cache key
        $cache_key = sanitize_key($atts['type']);
        
        // Validate cache key exists
        $valid_keys = [
            'vps_netherlands', 'vps_ddos_hk', 'vps_uk', 'vps_promos', 
            'vps_hong_kong', 'vps_lithuania', 'dedicated_global', 
            'dedicated_gpu', 'dedicated_switzerland_vps', 'dedicated_storage',
            'dedicated_utah', 'dedicated_san_francisco', 'dedicated_los_angeles',
            'dedicated_new_york', 'dedicated_dallas', 'dedicated_chicago',
            'dedicated_switzerland', 'dedicated_norway', 'dedicated_general',
            'dedicated_promos_netherlands'
        ];
        
        if (!in_array($cache_key, $valid_keys)) {
            error_log("WHMCS: Invalid cache key provided: " . $cache_key);
            return '<!-- Invalid cache key: ' . esc_html($cache_key) . ' -->';
        }
        
        // Initialize scraper
        if (!class_exists('WHMCSScraper')) {
            error_log("WHMCS: WHMCSScraper class not found");
            return '<!-- WHMCS Scraper not available -->';
        }
        
        $scraper = new WHMCSScraper();
        
        // Get cached content
        $cached_html = $scraper->cache->get($cache_key);
        
        if ($cached_html && !empty(trim($cached_html))) {
            return $cached_html;
        }
        
        // If no cache, try to generate it (but don't do this on every page load)
        if (!wp_doing_ajax() && !is_admin()) {
            // Only try to regenerate cache if it's been more than 5 minutes since last attempt
            $last_attempt_key = 'whmcs_last_cache_attempt_' . $cache_key;
            $last_attempt = get_transient($last_attempt_key);
            
            if (!$last_attempt) {
                set_transient($last_attempt_key, time(), 300); // 5 minutes
                
                // Try to update just this specific cache key
                $scraper_configs = [
                    'vps_netherlands' => 'https://millenial.host/portal/store/the-netherlands',
                    'vps_ddos_hk' => 'https://millenial.host/portal/store/ddos-protected-vps-hk',
                    'vps_uk' => 'https://millenial.host/portal/store/virtual-private-servers-united-kingdom-uk',
                    'vps_promos' => 'https://millenial.host/portal/store/promos',
                    'vps_hong_kong' => 'https://millenial.host/portal/store/virtual-private-servers-vps-hong-kong',
                    'vps_lithuania' => 'https://millenial.host/portal/store/virtual-private-servers-lithuania',
                    'dedicated_global' => 'https://millenial.host/portal/store/global-dedicated-servers',
                    'dedicated_gpu' => 'https://millenial.host/portal/store/gpu-ai-servers',
                    'dedicated_switzerland_vps' => 'https://millenial.host/portal/store/virtual-private-servers-switzerland',
                    'dedicated_storage' => 'https://millenial.host/portal/store/high-storage-capacity-servers',
                    'dedicated_utah' => 'https://millenial.host/portal/store/dedicated-servers-utah',
                    'dedicated_san_francisco' => 'https://millenial.host/portal/store/dedicated-servers-san-francisco',
                    'dedicated_los_angeles' => 'https://millenial.host/portal/store/dedicated-servers-los-angeles-la',
                    'dedicated_new_york' => 'https://millenial.host/portal/store/dedicated-servers-new-york',
                    'dedicated_dallas' => 'https://millenial.host/portal/store/dedicated-servers-dallas',
                    'dedicated_chicago' => 'https://millenial.host/portal/store/dedicated-servers-chicago',
                    'dedicated_switzerland' => 'https://millenial.host/portal/store/dedicated-servers-switzerland',
                    'dedicated_norway' => 'https://millenial.host/portal/store/dedicated-servers-norway',
                    'dedicated_general' => 'https://millenial.host/portal/store/dedicated-servers',
                    'dedicated_promos_netherlands' => 'https://millenial.host/portal/store/dedicated-servers-promos-the-netherlands',
                ];
                
                if (isset($scraper_configs[$cache_key])) {
                    $url = $scraper_configs[$cache_key];
                    $html_content = $scraper->get_whmcs_products_from_html(['store_url' => $url]);
                    
                    if (!empty($html_content) && !str_contains($html_content, 'Error:')) {
                        $scraper->cache->set($cache_key, $html_content);
                        return $html_content;
                    }
                }
            }
        }
        
        // Return fallback message
        return '<!-- WHMCS products temporarily unavailable for: ' . esc_html($cache_key) . ' -->';
        
    } catch (Exception $e) {
        error_log("WHMCS Shortcode Error: " . $e->getMessage());
        return '<!-- WHMCS Error: Please check error logs -->';
    } catch (Error $e) {
        error_log("WHMCS Fatal Error: " . $e->getMessage());
        return '<!-- WHMCS Fatal Error: Please check error logs -->';
    }
});

// Register the original shortcode (for backward compatibility)
add_shortcode('whmcs_plans_html', function($atts) {
    $scraper = new WHMCSScraper();
    return $scraper->get_whmcs_products_from_html($atts);
});

// Schedule automatic cache update
add_filter('cron_schedules', function($schedules) {
    $schedules['thirty_minutes'] = [
        'interval' => 1800, // 30 minutes
        'display' => 'Every 30 Minutes'
    ];
    return $schedules;
});

if (!wp_next_scheduled('whmcs_auto_cache_update')) {
    wp_schedule_event(time(), 'thirty_minutes', 'whmcs_auto_cache_update');
}

add_action('whmcs_auto_cache_update', function() {
    $scraper = new WHMCSScraper();
    $scraper->update_all_caches();
});

// Admin manual refresh button
add_action('admin_menu', function() {
    add_management_page(
        'WHMCS Cache Management',
        'WHMCS Cache',
        'manage_options',
        'whmcs-cache-settings',
        function() {
            $scraper = new WHMCSScraper();
            $available_keys = $scraper->get_available_cache_keys();
            ?>
            <div class="wrap">
                <h1>WHMCS Cache Management</h1>
                <p>Manage cached content from Millennial Host store pages.</p>
                
                <div style="background: #fff; padding: 20px; border: 1px solid #ddd; margin-bottom: 20px;">
                    <h3>Available Cache Keys</h3>
                    <p>Use these keys with the shortcode: <code>[whmcs_cached_products type="KEY"]</code></p>
                    <ul>
                        <?php foreach ($available_keys as $key => $description): ?>
                            <li><strong><?php echo esc_html($key); ?></strong> - <?php echo esc_html($description); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <form method="post" action="">
                    <input type="hidden" name="whmcs_cache_action" value="refresh">
                    <?php wp_nonce_field('whmcs_cache_refresh', 'whmcs_cache_nonce'); ?>
                    <?php submit_button('Refresh All WHMCS Caches'); ?>
                </form>

                <div style="background: #f9f9f9; padding: 15px; border-left: 4px solid #0073aa; margin-top: 20px;">
                    <h3>Usage Instructions</h3>
                    <p><strong>Cached Products:</strong> Use <code>[whmcs_cached_products type="vps_netherlands"]</code> for fast loading</p>
                    <p><strong>Direct Scraping:</strong> Use <code>[whmcs_plans_html store_url="https://millenial.host/portal/store/the-netherlands"]</code> for real-time data</p>
                    <p><strong>Cache Updates:</strong> Automatically every 30 minutes, or manually here</p>
                </div>
            </div>
            <?php
        }
    );
});

add_action('admin_init', function() {
    if (isset($_POST['whmcs_cache_action']) && $_POST['whmcs_cache_action'] === 'refresh') {
        if (!wp_verify_nonce($_POST['whmcs_cache_nonce'], 'whmcs_cache_refresh')) {
            wp_die('Security check failed');
        }
        
        $scraper = new WHMCSScraper();
        $scraper->cache->clear_all(); // Clear existing cache
        $scraper->update_all_caches(); // Regenerate cache
        wp_redirect(admin_url('tools.php?page=whmcs-cache-settings&message=refreshed'));
        exit;
    }
});

add_action('admin_notices', function() {
    if (isset($_GET['message']) && $_GET['message'] === 'refreshed') {
        ?>
        <div class="notice notice-success is-dismissible">
            <p>WHMCS caches have been refreshed successfully!</p>
        </div>
        <?php
    }
});

