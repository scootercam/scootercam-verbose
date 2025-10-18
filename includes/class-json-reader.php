<?php
/**
 * JSON Reader - Version 1.0.2
 */

if (!defined('WPINC')) {
    die;
}

class ScooterCam_JSON_Reader {
    
    public static function read_json($file_path) {
        if (!file_exists($file_path)) {
            return new WP_Error('file_not_found', 'File not found');
        }
        
        $content = file_get_contents($file_path);
        if ($content === false) {
            return new WP_Error('read_error', 'Cannot read file');
        }
        
        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('json_error', 'Invalid JSON');
        }
        
        return $data;
    }
    
    public static function get_value($data, $key, $default = null) {
        if (empty($key)) {
            return $data;
        }
        
        $keys = explode('.', $key);
        foreach ($keys as $k) {
            if (!is_array($data) || !isset($data[$k])) {
                return $default;
            }
            $data = $data[$k];
        }
        
        return $data;
    }
}