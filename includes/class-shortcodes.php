<?php
/**
 * Shortcodes for Weather Verbose
 * Version: 1.0.0
 */

if (!defined('WPINC')) {
    die;
}

class ScooterCam_Verbose_Shortcodes {
    
    public static function register() {
        add_shortcode('weather_verbose', array(__CLASS__, 'weather_verbose_shortcode'));
        add_shortcode('weather_marine', array(__CLASS__, 'weather_marine_shortcode'));
        add_shortcode('weather_alerts', array(__CLASS__, 'weather_alerts_shortcode'));
        add_shortcode('marine_alerts', array(__CLASS__, 'marine_alerts_shortcode'));
        add_shortcode('weather_verbose_all', array(__CLASS__, 'weather_verbose_all_shortcode'));
        add_shortcode('weather_marine_all', array(__CLASS__, 'weather_marine_all_shortcode'));
        add_shortcode('weather_verbose_updated', array(__CLASS__, 'weather_verbose_updated_shortcode'));
        add_shortcode('weather_marine_updated', array(__CLASS__, 'weather_marine_updated_shortcode'));
    }
    
    public static function weather_verbose_shortcode($atts) {
        $atts = shortcode_atts(array('index' => '0'), $atts);
        $index = intval($atts['index']);
        $weather_data = ScooterCam_NOAA_Parser::get_weather_report($index);
        return '<span class="scootercam-weather-verbose">' . esc_html($weather_data) . '</span>';
    }
    
    public static function weather_marine_shortcode($atts) {
        $atts = shortcode_atts(array('index' => '0'), $atts);
        $index = intval($atts['index']);
        $marine_data = ScooterCam_NOAA_Parser::get_marine_report($index);
        return '<span class="scootercam-weather-marine">' . esc_html($marine_data) . '</span>';
    }
    
    public static function weather_verbose_updated_shortcode($atts) {
        $atts = shortcode_atts(array('format' => 'relative'), $atts);
        $file = WP_CONTENT_DIR . '/wx/extracted_verbose.php';
        
        if (!file_exists($file)) {
            return '<span class="scootercam-updated">Never</span>';
        }
        
        $timestamp = filemtime($file);
        
        if ($atts['format'] === 'relative') {
            $time_diff = human_time_diff($timestamp, current_time('timestamp'));
            return '<span class="scootercam-updated">' . esc_html($time_diff) . ' ago</span>';
        } else {
            return '<span class="scootercam-updated">' . esc_html(date('F j, Y g:i a', $timestamp)) . '</span>';
        }
    }
    
    public static function weather_marine_updated_shortcode($atts) {
        $atts = shortcode_atts(array('format' => 'relative'), $atts);
        $file = WP_CONTENT_DIR . '/wx/extracted_marine.php';
        
        if (!file_exists($file)) {
            return '<span class="scootercam-updated">Never</span>';
        }
        
        $timestamp = filemtime($file);
        
        if ($atts['format'] === 'relative') {
            $time_diff = human_time_diff($timestamp, current_time('timestamp'));
            return '<span class="scootercam-updated">' . esc_html($time_diff) . ' ago</span>';
        } else {
            return '<span class="scootercam-updated">' . esc_html(date('F j, Y g:i a', $timestamp)) . '</span>';
        }
    }
    
    public static function weather_alerts_shortcode($atts) {
        $atts = shortcode_atts(array('show_none' => 'false'), $atts);
        $alerts = ScooterCam_NOAA_Parser::get_alerts('standard');
        
        if (empty($alerts)) {
            if ($atts['show_none'] === 'true') {
                return '<div class="scootercam-weather-alert" style="background: #d4edda; border-left: 4px solid #28a745; padding: 12px; margin: 10px 0;"><strong>✓ Weather Alert:</strong> None</div>';
            }
            return '';
        }
        
        $emoji = self::get_alert_emoji($alerts);
        return '<div class="scootercam-weather-alert" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; margin: 10px 0;"><strong>' . $emoji . ' Weather Alert:</strong> ' . esc_html($alerts) . '</div>';
    }
    
    public static function marine_alerts_shortcode($atts) {
        $atts = shortcode_atts(array('show_none' => 'false'), $atts);
        $alerts = ScooterCam_NOAA_Parser::get_alerts('marine');
        
        if (empty($alerts)) {
            if ($atts['show_none'] === 'true') {
                return '<div class="scootercam-marine-alert" style="background: #d4edda; border-left: 4px solid #28a745; padding: 12px; margin: 10px 0;"><strong>✓ Marine Alert:</strong> None</div>';
            }
            return '';
        }
        
        $emoji = self::get_marine_alert_emoji($alerts);
        return '<div class="scootercam-marine-alert" style="background: #d1ecf1; border-left: 4px solid #0c5460; padding: 12px; margin: 10px 0;"><strong>' . $emoji . ' Marine Alert:</strong> ' . esc_html($alerts) . '</div>';
    }
    
    public static function weather_verbose_all_shortcode($atts) {
        $atts = shortcode_atts(array('format' => 'list'), $atts);
        $file = WP_CONTENT_DIR . '/wx/extracted_verbose.php';
        if (!file_exists($file)) {
            return '<p>Weather data not available</p>';
        }
        include $file;
        if (!isset($weather_forecasts) || !is_array($weather_forecasts)) {
            return '<p>Weather data not available</p>';
        }
        $start = 0;
        if (isset($weather_forecasts[0]) && $weather_forecasts[0] === 'ALERTS') {
            $start = 2;
        }
        return self::format_all_forecasts($weather_forecasts, $start, $atts['format'], 'weather');
    }
    
    public static function weather_marine_all_shortcode($atts) {
        $atts = shortcode_atts(array('format' => 'list'), $atts);
        $file = WP_CONTENT_DIR . '/wx/extracted_marine.php';
        if (!file_exists($file)) {
            return '<p>Marine weather data not available</p>';
        }
        include $file;
        if (!isset($marine_forecasts) || !is_array($marine_forecasts)) {
            return '<p>Marine weather data not available</p>';
        }
        $start = 0;
        if (isset($marine_forecasts[0]) && $marine_forecasts[0] === 'ALERTS') {
            $start = 2;
        }
        return self::format_all_forecasts($marine_forecasts, $start, $atts['format'], 'marine');
    }
    
    private static function format_all_forecasts($forecasts, $start, $format, $type) {
        $output = '';
        switch ($format) {
            case 'table':
                $output .= '<table class="scootercam-forecast-table" style="width: 100%; border-collapse: collapse; margin: 20px 0;">';
                for ($i = $start; $i < count($forecasts); $i += 2) {
                    if (!isset($forecasts[$i]) || !isset($forecasts[$i + 1])) {
                        continue;
                    }
                    $period = $forecasts[$i];
                    $forecast = $forecasts[$i + 1];
                    $output .= '<tr>';
                    $output .= '<td style="border: 1px solid #ddd; padding: 12px; background: #f5f5f5; font-weight: bold; width: 150px; vertical-align: top;">' . esc_html($period) . '</td>';
                    $output .= '<td style="border: 1px solid #ddd; padding: 12px;">' . esc_html($forecast) . '</td>';
                    $output .= '</tr>';
                }
                $output .= '</table>';
                break;
            case 'simple':
                $output .= '<div class="scootercam-forecast-simple">';
                for ($i = $start; $i < count($forecasts); $i += 2) {
                    if (!isset($forecasts[$i]) || !isset($forecasts[$i + 1])) {
                        continue;
                    }
                    $period = $forecasts[$i];
                    $forecast = $forecasts[$i + 1];
                    $output .= '<p><strong>' . esc_html($period) . ':</strong> ' . esc_html($forecast) . '</p>';
                }
                $output .= '</div>';
                break;
            case 'list':
            default:
                $output .= '<div class="scootercam-forecast-list" style="margin: 20px 0;">';
                for ($i = $start; $i < count($forecasts); $i += 2) {
                    if (!isset($forecasts[$i]) || !isset($forecasts[$i + 1])) {
                        continue;
                    }
                    $period = $forecasts[$i];
                    $forecast = $forecasts[$i + 1];
                    $output .= '<div class="forecast-period" style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border-left: 4px solid #0073aa; border-radius: 4px;">';
                    $output .= '<h3 style="margin-top: 0; color: #0073aa;">' . esc_html($period) . '</h3>';
                    $output .= '<p style="margin-bottom: 0;">' . esc_html($forecast) . '</p>';
                    $output .= '</div>';
                }
                $output .= '</div>';
                break;
        }
        return $output;
    }
    
    private static function get_alert_emoji($alert_text) {
        $alert_lower = strtolower($alert_text);
        if (stripos($alert_lower, 'tornado') !== false) { return '🌪️'; }
        if (stripos($alert_lower, 'blizzard') !== false) { return '🌨️'; }
        if (stripos($alert_lower, 'winter storm') !== false || stripos($alert_lower, 'ice storm') !== false) { return '❄️'; }
        if (stripos($alert_lower, 'freeze') !== false || stripos($alert_lower, 'frost') !== false) { return '🧊'; }
        if (stripos($alert_lower, 'flood') !== false) { return '🌊'; }
        if (stripos($alert_lower, 'fog') !== false) { return '🌫️'; }
        if (stripos($alert_lower, 'heat') !== false || stripos($alert_lower, 'excessive heat') !== false) { return '🌡️'; }
        if (stripos($alert_lower, 'fire') !== false) { return '🔥'; }
        if (stripos($alert_lower, 'thunderstorm') !== false || stripos($alert_lower, 'severe') !== false) { return '⛈️'; }
        if (stripos($alert_lower, 'hurricane') !== false || stripos($alert_lower, 'tropical') !== false) { return '🌀'; }
        if (stripos($alert_lower, 'wind') !== false) { return '💨'; }
        return '⚠️';
    }
    
    private static function get_marine_alert_emoji($alert_text) {
        $alert_lower = strtolower($alert_text);
        if (stripos($alert_lower, 'small craft') !== false) { return '🚩'; }
        if (stripos($alert_lower, 'gale') !== false) { return '🚩🚩'; }
        if (stripos($alert_lower, 'storm warning') !== false) { return '⛔🚩'; }
        if (stripos($alert_lower, 'hurricane') !== false) { return '🌀🚩🚩'; }
        if (stripos($alert_lower, 'fog') !== false) { return '🌫️'; }
        if (stripos($alert_lower, 'tsunami') !== false) { return '🌊⚠️'; }
        if (stripos($alert_lower, 'special marine') !== false) { return '⚡🚩'; }
        if (stripos($alert_lower, 'thunderstorm') !== false || stripos($alert_lower, 'severe') !== false) { return '⛈️🚩'; }
        if (stripos($alert_lower, 'high seas') !== false) { return '🌊🚩'; }
        if (stripos($alert_lower, 'freezing') !== false) { return '🧊🚩'; }
        if (stripos($alert_lower, 'surf') !== false || stripos($alert_lower, 'beach') !== false || stripos($alert_lower, 'rip current') !== false) { return '🏖️⚠️'; }
        return '⚠️⛵';
    }
}