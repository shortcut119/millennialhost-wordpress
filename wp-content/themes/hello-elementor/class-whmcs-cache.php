<?php
// class-whmcs-cache.php

class WHMCSCache {
    private $cache_dir;
    private $cache_duration; // in seconds

    public function __construct() {
        // Store cache files directly in hello-elementor theme directory
        $this->cache_dir = get_template_directory() . '/whmcs-cache/';
        $this->cache_duration = 1800; // 30 minutes

        // Create cache directory if it doesn't exist
        if (!file_exists($this->cache_dir)) {
            wp_mkdir_p($this->cache_dir);
            
            // Create .htaccess file to protect cache directory
            $htaccess_content = "Order deny,allow\nDeny from all\n";
            file_put_contents($this->cache_dir . '.htaccess', $htaccess_content);
        }
    }

    private function get_cache_file_path($key) {
        return $this->cache_dir . sanitize_file_name($key) . ".html";
    }

    public function get($key) {
        $file = $this->get_cache_file_path($key);
        if (file_exists($file) && (time() - filemtime($file) < $this->cache_duration)) {
            return file_get_contents($file);
        }
        return false;
    }

    public function set($key, $data) {
        $file = $this->get_cache_file_path($key);
        $result = file_put_contents($file, $data);
        
        if ($result !== false) {
            // Log successful cache update
            error_log("WHMCSCache: Successfully cached data for key: {$key}");
        } else {
            error_log("WHMCSCache: Failed to cache data for key: {$key}");
        }
        
        return $result;
    }

    public function delete($key) {
        $file = $this->get_cache_file_path($key);
        if (file_exists($file)) {
            return unlink($file);
        }
        return false;
    }

    public function clear_all() {
        $files = glob($this->cache_dir . "*.html");
        $cleared = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                if (unlink($file)) {
                    $cleared++;
                }
            }
        }
        
        error_log("WHMCSCache: Cleared {$cleared} cache files");
        return $cleared;
    }

    public function get_cache_info() {
        $files = glob($this->cache_dir . "*.html");
        $cache_info = [];
        
        foreach ($files as $file) {
            $key = basename($file, '.html');
            $cache_info[$key] = [
                'key' => $key,
                'size' => filesize($file),
                'last_modified' => filemtime($file),
                'age' => time() - filemtime($file),
                'expired' => (time() - filemtime($file)) > $this->cache_duration
            ];
        }
        
        return $cache_info;
    }

    public function get_cache_stats() {
        $cache_info = $this->get_cache_info();
        $total_files = count($cache_info);
        $expired_files = 0;
        $total_size = 0;
        
        foreach ($cache_info as $info) {
            if ($info['expired']) {
                $expired_files++;
            }
            $total_size += $info['size'];
        }
        
        return [
            'total_files' => $total_files,
            'expired_files' => $expired_files,
            'active_files' => $total_files - $expired_files,
            'total_size' => $total_size,
            'cache_duration' => $this->cache_duration,
            'cache_dir' => $this->cache_dir
        ];
    }
}