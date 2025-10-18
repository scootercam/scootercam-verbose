<?php
/**
 * Plugin Name:       ScooterCam Weather Verbose
 * Plugin URI:        https://scootercam.net/plugins/weather-verbose
 * Description:       Automated NOAA weather forecast parser with smart caching, alert detection, and flexible display options. Parses miz071.txt (standard) and lmz845.txt (marine) forecasts with emoji-enhanced alerts.
 
 * Author: Rick Xaver, genius
 */

if (!defined('WPINC')) {
    die;
}

define('SCOOTERCAM_VERBOSE_VERSION', '1.0.0');
define('SCOOTERCAM_VERBOSE_DIR', plugin_dir_path(__FILE__));

class ScooterCam_Verbose_Plugin {
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        require_once SCOOTERCAM_VERBOSE_DIR . 'includes/class-noaa-parser.php';
        require_once SCOOTERCAM_VERBOSE_DIR . 'includes/class-shortcodes.php';
        
        add_action('init', array('ScooterCam_Verbose_Shortcodes', 'register'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        add_action('scootercam_download_forecasts', array($this, 'download_forecasts'));
        if (!wp_next_scheduled('scootercam_download_forecasts')) {
            wp_schedule_event(time(), 'hourly', 'scootercam_download_forecasts');
        }
    }
    
    public function download_forecasts() {
        ScooterCam_NOAA_Parser::download_and_parse_forecasts();
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Weather Verbose',
            'Weather Verbose',
            'manage_options',
            'scootercam-verbose',
            array($this, 'admin_page'),
            'dashicons-cloud'
        );
    }
    
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>ScooterCam Weather Verbose</h1>
            <p>Version <?php echo SCOOTERCAM_VERBOSE_VERSION; ?></p>
            
            <h2>NOAA Forecast Parser</h2>
            <p>This plugin downloads and parses weather forecasts from NOAA.</p>
            
            <h3>Data Sources:</h3>
            <ul>
                <li><strong>Standard Forecast:</strong> miz071.txt</li>
                <li><strong>Marine Forecast:</strong> lmz845.txt</li>
            </ul>
            
            <h3>Manual Update:</h3>
            <form method="post">
                <?php wp_nonce_field('scootercam_update_forecasts'); ?>
                <input type="hidden" name="action" value="update_forecasts">
                <?php submit_button('Download & Parse Forecasts Now'); ?>
            </form>
            
            <?php
            if (isset($_POST['action']) && $_POST['action'] === 'update_forecasts' && check_admin_referer('scootercam_update_forecasts')) {
                ScooterCam_NOAA_Parser::download_and_parse_forecasts();
                echo '<div class="notice notice-success"><p>Forecasts updated successfully!</p></div>';
            }
            ?>
            
            <h3>Available Shortcodes:</h3>
            <h4>Individual Periods:</h4>
            <p><code>[weather_verbose index="0"]</code> - Display specific forecast period</p>
            <p><code>[weather_marine index="0"]</code> - Display specific marine forecast period</p>
            
            <h4>All Forecasts:</h4>
            <p><code>[weather_verbose_all]</code> - Display all standard forecasts</p>
            <p><code>[weather_verbose_all format="table"]</code> - Table format</p>
            <p><code>[weather_verbose_all format="simple"]</code> - Simple format</p>
            <p><code>[weather_marine_all]</code> - Display all marine forecasts</p>
            
            <h4>Alerts:</h4>
            <p><code>[weather_alerts]</code> - Display weather alerts (if any)</p>
            <p><code>[marine_alerts]</code> - Display marine alerts (if any)</p>
            
            <h3>Current Forecast Data:</h3>
            <?php
            $verbose_file = WP_CONTENT_DIR . '/wx/extracted_verbose.php';
            $marine_file = WP_CONTENT_DIR . '/wx/extracted_marine.php';
            
            if (file_exists($verbose_file)) {
                echo '<p style="color: green;">✓ Standard forecast data exists</p>';
                echo '<p><small>Last modified: ' . date('Y-m-d H:i:s', filemtime($verbose_file)) . '</small></p>';
                $count = ScooterCam_NOAA_Parser::get_forecast_count('standard');
                echo '<p><small>Periods available: ' . $count . '</small></p>';
            } else {
                echo '<p style="color: red;">✗ Standard forecast data not found</p>';
            }
            
            if (file_exists($marine_file)) {
                echo '<p style="color: green;">✓ Marine forecast data exists</p>';
                echo '<p><small>Last modified: ' . date('Y-m-d H:i:s', filemtime($marine_file)) . '</small></p>';
                $count = ScooterCam_NOAA_Parser::get_forecast_count('marine');
                echo '<p><small>Periods available: ' . $count . '</small></p>';
            } else {
                echo '<p style="color: red;">✗ Marine forecast data not found</p>';
            }
            ?>
        </div>
        <?php
    }
}

register_deactivation_hook(__FILE__, function() {
    wp_clear_scheduled_hook('scootercam_download_forecasts');
});

add_action('plugins_loaded', array('ScooterCam_Verbose_Plugin', 'get_instance'));