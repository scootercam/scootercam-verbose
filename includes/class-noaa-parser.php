<?php
/**
 * NOAA Weather Forecast Parser
 * Version: 1.0.0
 */

if (!defined('WPINC')) {
    die;
}

class ScooterCam_NOAA_Parser {
    
    public static function download_and_parse_forecasts() {
        self::download_forecasts();
        self::parse_standard_forecast();
        self::parse_marine_forecast();
    }
    
    private static function download_forecasts() {
        $wx_dir = WP_CONTENT_DIR . '/wx';
        
        if (!file_exists($wx_dir)) {
            wp_mkdir_p($wx_dir);
        }
        
        $lmz845_content = @file_get_contents("ftp://tgftp.nws.noaa.gov/data/forecasts/marine/near_shore/lm/lmz845.txt");
        if ($lmz845_content !== false) {
            @file_put_contents($wx_dir . '/lmz845.txt', $lmz845_content);
        } else {
            error_log("ScooterCam: Could not download lmz845.txt from NOAA FTP");
        }
        
        $miz071_content = @file_get_contents("ftp://tgftp.nws.noaa.gov/data/forecasts/zone/mi/miz071.txt");
        if ($miz071_content !== false) {
            @file_put_contents($wx_dir . '/miz071.txt', $miz071_content);
        } else {
            error_log("ScooterCam: Could not download miz071.txt from NOAA FTP");
        }
    }
    
    private static function parse_standard_forecast() {
        $file_path = WP_CONTENT_DIR . '/wx/miz071.txt';
        
        if (!file_exists($file_path)) {
            error_log("ScooterCam: miz071.txt not found for parsing");
            return;
        }
        
        $forecasts = self::parse_forecast_file($file_path);
        
        $indexed_forecasts = array();
        foreach ($forecasts as $period => $forecast) {
            $indexed_forecasts[] = strtoupper($period);
            $indexed_forecasts[] = $forecast;
        }
        
        $output = "<?php\n";
        $output .= "// Weather forecast data extracted on " . date('Y-m-d H:i:s T') . "\n";
        $output .= "// Source: miz071.txt\n";
        $output .= "// Array format: [0] = period, [1] = forecast, [2] = next period, [3] = next forecast, etc.\n\n";
        $output .= "\$weather_forecasts = " . var_export($indexed_forecasts, true) . ";\n\n";
        $output .= "?>\n";
        
        @file_put_contents(WP_CONTENT_DIR . '/wx/extracted_verbose.php', $output);
    }
    
    private static function parse_marine_forecast() {
        $file_path = WP_CONTENT_DIR . '/wx/lmz845.txt';
        
        if (!file_exists($file_path)) {
            error_log("ScooterCam: lmz845.txt not found for parsing");
            return;
        }
        
        $forecasts = self::parse_forecast_file($file_path);
        
        $indexed_forecasts = array();
        foreach ($forecasts as $period => $forecast) {
            $indexed_forecasts[] = strtoupper($period);
            $indexed_forecasts[] = $forecast;
        }
        
        $output = "<?php\n";
        $output .= "// Marine weather forecast data extracted on " . date('Y-m-d H:i:s T') . "\n";
        $output .= "// Source: lmz845.txt\n";
        $output .= "// Array format: [0] = period, [1] = forecast, [2] = next period, [3] = next forecast, etc.\n\n";
        $output .= "\$marine_forecasts = " . var_export($indexed_forecasts, true) . ";\n\n";
        $output .= "?>\n";
        
        @file_put_contents(WP_CONTENT_DIR . '/wx/extracted_marine.php', $output);
    }
    
    private static function parse_forecast_file($file_path) {
        $content = @file_get_contents($file_path);
        
        if ($content === false) {
            return array();
        }
        
        $lines = preg_split('/\r\n|\r|\n/', $content);
        
        $header_lines = array_slice($lines, 0, 14);
        $alerts = self::extract_alerts($header_lines);
        
        $forecast_lines = array_slice($lines, 14);
        $forecast_text = implode(' ', $forecast_lines);
        $forecast_text = preg_replace('/\s+/', ' ', trim($forecast_text));
        
        $forecasts = array();
        
        if (!empty($alerts)) {
            $forecasts['ALERTS'] = $alerts;
        }
        
        $pattern = '/\b(TODAY|TONIGHT|MONDAY|TUESDAY|WEDNESDAY|THURSDAY|FRIDAY|SATURDAY|SUNDAY)(\s+NIGHT)?\s*\.\.\.([^.]*(?:\.[^A-Z][^.]*)*)/i';
        
        preg_match_all($pattern, $forecast_text, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $period = trim($match[1] . (isset($match[2]) ? $match[2] : ''));
            $forecast = trim($match[3]);
            
            $forecast = preg_replace('/\s+/', ' ', $forecast);
            $forecast = trim($forecast, ' .');
            
            if (!empty($forecast)) {
                $forecasts[$period] = $forecast;
            }
        }
        
        if (empty($forecasts) || count($forecasts) <= 1) {
            $periods = preg_split('/\b(?=(?:TODAY|TONIGHT|MONDAY|TUESDAY|WEDNESDAY|THURSDAY|FRIDAY|SATURDAY|SUNDAY)(?:\s+NIGHT)?\s*\.\.\.)/i', $forecast_text);
            
            foreach ($periods as $section) {
                $section = trim($section);
                if (empty($section)) continue;
                
                if (preg_match('/^((?:TODAY|TONIGHT|MONDAY|TUESDAY|WEDNESDAY|THURSDAY|FRIDAY|SATURDAY|SUNDAY)(?:\s+NIGHT)?)\s*\.\.\.(.+)$/i', $section, $match)) {
                    $period = trim($match[1]);
                    $forecast = trim($match[2]);
                    
                    $forecast = preg_replace('/\s+/', ' ', $forecast);
                    $forecast = trim($forecast, ' .');
                    
                    if (!empty($forecast)) {
                        $forecasts[$period] = $forecast;
                    }
                }
            }
        }
        
        return $forecasts;
    }
    
    private static function extract_alerts($header_lines) {
        $alerts = array();
        
        $alert_keywords = array(
            'WARNING', 'WATCH', 'ADVISORY', 'STATEMENT',
            'SMALL CRAFT', 'GALE', 'STORM', 'HURRICANE',
            'TORNADO', 'SEVERE THUNDERSTORM', 'FLASH FLOOD',
            'WINTER STORM', 'BLIZZARD', 'ICE STORM',
            'DENSE FOG', 'FREEZE', 'FROST', 'HEAT',
            'WIND CHILL', 'EXCESSIVE HEAT', 'FIRE WEATHER'
        );
        
        foreach ($header_lines as $line) {
            $line = trim($line);
            
            if (empty($line) || 
                stripos($line, 'National Weather Service') !== false ||
                stripos($line, 'Issued at') !== false ||
                preg_match('/^\d{3,4}\s+(AM|PM)/', $line)) {
                continue;
            }
            
            foreach ($alert_keywords as $keyword) {
                if (stripos($line, $keyword) !== false) {
                    $alert = preg_replace('/\s+/', ' ', $line);
                    $alert = trim($alert);
                    $alert = rtrim($alert, '.');
                    
                    if (!in_array($alert, $alerts)) {
                        $alerts[] = $alert;
                    }
                    break;
                }
            }
        }
        
        return !empty($alerts) ? implode(' | ', $alerts) : '';
    }
    
    public static function get_weather_report($index = 0) {
        $file = WP_CONTENT_DIR . '/wx/extracted_verbose.php';
        
        if (!file_exists($file)) {
            return 'Weather data not available';
        }
        
        include $file;
        
        if (!isset($weather_forecasts) || !is_array($weather_forecasts)) {
            return 'Weather data not available';
        }
        
        if (isset($weather_forecasts[$index])) {
            return $weather_forecasts[$index];
        }
        
        return 'Weather data not available for index ' . $index;
    }
    
    public static function get_marine_report($index = 0) {
        $file = WP_CONTENT_DIR . '/wx/extracted_marine.php';
        
        if (!file_exists($file)) {
            return 'Marine weather data not available';
        }
        
        include $file;
        
        if (!isset($marine_forecasts) || !is_array($marine_forecasts)) {
            return 'Marine weather data not available';
        }
        
        if (isset($marine_forecasts[$index])) {
            return $marine_forecasts[$index];
        }
        
        return 'Marine weather data not available for index ' . $index;
    }
    
    public static function get_alerts($type = 'standard') {
        $file = ($type === 'marine') 
            ? WP_CONTENT_DIR . '/wx/extracted_marine.php'
            : WP_CONTENT_DIR . '/wx/extracted_verbose.php';
        
        if (!file_exists($file)) {
            return '';
        }
        
        if ($type === 'marine') {
            include $file;
            $forecasts = isset($marine_forecasts) ? $marine_forecasts : array();
        } else {
            include $file;
            $forecasts = isset($weather_forecasts) ? $weather_forecasts : array();
        }
        
        if (isset($forecasts[0]) && $forecasts[0] === 'ALERTS' && isset($forecasts[1])) {
            return $forecasts[1];
        }
        
        return '';
    }
    
    public static function get_forecast_count($type = 'standard') {
        $file = ($type === 'marine') 
            ? WP_CONTENT_DIR . '/wx/extracted_marine.php'
            : WP_CONTENT_DIR . '/wx/extracted_verbose.php';
        
        if (!file_exists($file)) {
            return 0;
        }
        
        if ($type === 'marine') {
            include $file;
            $forecasts = isset($marine_forecasts) ? $marine_forecasts : array();
        } else {
            include $file;
            $forecasts = isset($weather_forecasts) ? $weather_forecasts : array();
        }
        
        $count = count($forecasts);
        
        if (isset($forecasts[0]) && $forecasts[0] === 'ALERTS') {
            $count -= 2;
        }
        
        return floor($count / 2);
    }
    
    public static function get_all_periods($type = 'standard') {
        $file = ($type === 'marine') 
            ? WP_CONTENT_DIR . '/wx/extracted_marine.php'
            : WP_CONTENT_DIR . '/wx/extracted_verbose.php';
        
        if (!file_exists($file)) {
            return array();
        }
        
        if ($type === 'marine') {
            include $file;
            $forecasts = isset($marine_forecasts) ? $marine_forecasts : array();
        } else {
            include $file;
            $forecasts = isset($weather_forecasts) ? $weather_forecasts : array();
        }
        
        $periods = array();
        $start = 0;
        
        if (isset($forecasts[0]) && $forecasts[0] === 'ALERTS') {
            $start = 2;
        }
        
        for ($i = $start; $i < count($forecasts); $i += 2) {
            $periods[] = $forecasts[$i];
        }
        
        return $periods;
    }
}