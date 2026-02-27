<?php
/**
 * Plugin Name: California Legislator Lookup
 * Plugin URI: https://example.com
 * Description: Allows users to find their California State Assemblymember and State Senator by entering their address. Uses California's official Open Data.
 * Version: 3.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * Text Domain: ca-legislator-lookup
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class CA_Legislator_Lookup {
    
    // California's official ArcGIS FeatureServer endpoints
    const ASSEMBLY_LAYER_URL = 'https://services3.arcgis.com/fdvHcZVgB2QSRNkL/arcgis/rest/services/Legislative/FeatureServer/0/query';
    const SENATE_LAYER_URL = 'https://services3.arcgis.com/fdvHcZVgB2QSRNkL/arcgis/rest/services/Legislative/FeatureServer/1/query';
    
    public function __construct() {
        // Add shortcode
        add_shortcode('ca_legislator_lookup', array($this, 'render_lookup_form'));
        
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        
        // AJAX handler
        add_action('wp_ajax_lookup_legislators', array($this, 'ajax_lookup_legislators'));
        add_action('wp_ajax_nopriv_lookup_legislators', array($this, 'ajax_lookup_legislators'));
    }
    
    /**
     * Enqueue CSS and JavaScript
     */
    public function enqueue_assets() {
        wp_enqueue_style(
            'ca-legislator-lookup-css',
            plugin_dir_url(__FILE__) . 'assets/style.css',
            array(),
            '3.0.0'
        );
        
        wp_enqueue_script(
            'ca-legislator-lookup-js',
            plugin_dir_url(__FILE__) . 'assets/script.js',
            array('jquery'),
            '3.0.0',
            true
        );
        
        // Pass AJAX URL to JavaScript
        wp_localize_script('ca-legislator-lookup-js', 'caLegislatorLookup', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ca_legislator_lookup_nonce')
        ));
    }
    
    /**
     * Render the lookup form
     */
    public function render_lookup_form($atts) {
        ob_start();
        ?>
        <div class="ca-legislator-lookup-container">
            <h3>Find Your California Assembly and Senate Districts</h3>
            <p>Enter your address to find your State Assembly and State Senate district.</p>
            
            <form id="ca-legislator-form" class="ca-legislator-form">
                <div class="form-group">
                    <label for="ca-address">Street Address</label>
                    <input type="text" id="ca-address" name="address" required placeholder="123 Main St">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="ca-city">City</label>
                        <input type="text" id="ca-city" name="city" required placeholder="Sacramento">
                    </div>
                    
                    <div class="form-group">
                        <label for="ca-zip">ZIP Code</label>
                        <input type="text" id="ca-zip" name="zip" required placeholder="95814" pattern="[0-9]{5}">
                    </div>
                </div>
                
                <button type="submit" class="ca-lookup-button">Find My Districts</button>
            </form>
            
            <div id="ca-legislator-loading" class="ca-loading" style="display: none;">
                <p>Looking up your districts...</p>
            </div>
            
            <div id="ca-legislator-error" class="ca-error" style="display: none;"></div>
            
            <div id="ca-legislator-results" class="ca-results" style="display: none;">
                <h4>Your California Legislative Districts</h4>
                <div id="ca-results-content"></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * AJAX handler for legislator lookup
     */
    public function ajax_lookup_legislators() {
        // Verify nonce
        check_ajax_referer('ca_legislator_lookup_nonce', 'nonce');
        
        // Get and sanitize input
        $address = sanitize_text_field($_POST['address']);
        $city = sanitize_text_field($_POST['city']);
        $zip = sanitize_text_field($_POST['zip']);
        
        // Build full address
        $full_address = $address . ', ' . $city . ', CA ' . $zip;
        
        // Geocode the address to get coordinates
        $geocode_data = $this->geocode_address($full_address);
        
        if (!$geocode_data) {
            wp_send_json_error(array(
                'message' => 'Could not find this address. Please verify the address is correct and in California.'
            ));
            return;
        }
        
        // Query California's official data for districts
        $assembly_district = $this->query_district(self::ASSEMBLY_LAYER_URL, $geocode_data['lat'], $geocode_data['lng']);
        $senate_district = $this->query_district(self::SENATE_LAYER_URL, $geocode_data['lat'], $geocode_data['lng']);
        
        $legislators = array();
        
        if ($assembly_district) {
            $legislators['assembly'] = $this->format_legislator($assembly_district, 'assembly');
        }
        
        if ($senate_district) {
            $legislators['senate'] = $this->format_legislator($senate_district, 'senate');
        }
        
        if (empty($legislators)) {
            wp_send_json_error(array(
                'message' => 'Could not find legislative districts for this address. Please verify the address is in California.'
            ));
            return;
        }
        
        wp_send_json_success(array(
            'legislators' => $legislators
        ));
    }
    
    /**
     * Geocode address using Nominatim (OpenStreetMap)
     */
    private function geocode_address($address) {
        $geocode_url = add_query_arg(array(
            'q' => urlencode($address),
            'format' => 'json',
            'limit' => 1,
            'countrycodes' => 'us'
        ), 'https://nominatim.openstreetmap.org/search');
        
        $response = wp_remote_get($geocode_url, array(
            'timeout' => 15,
            'headers' => array(
                'User-Agent' => 'WordPress-CA-Legislator-Lookup/3.0'
            )
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (empty($data) || !isset($data[0]['lat']) || !isset($data[0]['lon'])) {
            return false;
        }
        
        return array(
            'lat' => floatval($data[0]['lat']),
            'lng' => floatval($data[0]['lon'])
        );
    }
    
    /**
     * Query ArcGIS FeatureServer to find which district contains the point
     */
    private function query_district($layer_url, $lat, $lng) {
        // ArcGIS expects coordinates in Web Mercator (EPSG:3857)
        // But we can pass lat/lng (EPSG:4326) and specify the input spatial reference
        
        $geometry = json_encode(array(
            'x' => $lng,
            'y' => $lat,
            'spatialReference' => array('wkid' => 4326)
        ));
        
        $query_params = array(
            'geometry' => $geometry,
            'geometryType' => 'esriGeometryPoint',
            'inSR' => '4326',
            'spatialRel' => 'esriSpatialRelIntersects',
            'outFields' => '*',
            'returnGeometry' => 'false',
            'f' => 'json'
        );
        
        $query_url = add_query_arg($query_params, $layer_url);
        
        $response = wp_remote_get($query_url, array(
            'timeout' => 15
        ));
        
        if (is_wp_error($response)) {
            error_log('ArcGIS query error: ' . $response->get_error_message());
            return null;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!isset($data['features']) || empty($data['features'])) {
            error_log('No district found in ArcGIS response: ' . substr($body, 0, 500));
            return null;
        }
        
        // Return the first (and should be only) feature's attributes
        return $data['features'][0]['attributes'];
    }
    
    /**
     * Format district data into legislator information
     */
    private function format_legislator($district_data, $type) {
        // Extract district number from GEOID field
        $district_num = isset($district_data['GEOID']) ? $district_data['GEOID'] : 'Unknown';
        
        // Get the full district name
        if ($type === 'assembly') {
            $district_name = isset($district_data['AssemblyDistrictName']) ? 
                            $district_data['AssemblyDistrictName'] : 
                            'Assembly District ' . $district_num;
        } else {
            $district_name = isset($district_data['SenateDistrictName']) ? 
                            $district_data['SenateDistrictName'] : 
                            'Senate District ' . $district_num;
        }
        
        return array(
            'name' => '',
            'party' => '',
            'office' => $district_name,
            'phone' => '',
            'email' => '',
            'photo' => '',
            'urls' => array(),
            'address' => '',
            'district' => $district_num
        );
    }
}

// Initialize the plugin
new CA_Legislator_Lookup();

// Add settings page (simple info page, no API key needed)
add_action('admin_menu', 'ca_legislator_settings_menu');

function ca_legislator_settings_menu() {
    add_options_page(
        'CA Legislator Lookup Settings',
        'CA Legislator Lookup',
        'manage_options',
        'ca-legislator-lookup',
        'ca_legislator_settings_page'
    );
}

function ca_legislator_settings_page() {
    ?>
    <div class="wrap">
        <h1>California Legislator Lookup Settings</h1>
        
        <div class="card">
            <h2>How to Use</h2>
            <p>Add the following shortcode to any page or post where you want the legislator lookup form to appear:</p>
            <code>[ca_legislator_lookup]</code>
            
            <h3 style="margin-top: 20px;">About the Data</h3>
            <p>This plugin uses <strong>California's official Open Data</strong> from the California Department of Education's GIS services. The legislative district boundaries are maintained by the California Citizens Redistricting Commission.</p>
            
            <p><strong>No API key required</strong> - this plugin works out of the box!</p>
            
            <h3 style="margin-top: 20px;">Data Sources</h3>
            <ul>
                <li><a href="https://lab.data.ca.gov/dataset/legislative-districts-in-california" target="_blank">Legislative Districts in California (CA Open Data)</a></li>
                <li><a href="https://gis.data.ca.gov/maps/CDEGIS::legislative-districts-in-california-2" target="_blank">Interactive Map</a></li>
            </ul>
            
            <h3 style="margin-top: 20px;">Version History</h3>
            <p><strong>Version 3.0</strong> - Now uses California's official ArcGIS FeatureServer data directly. No third-party APIs required!</p>
        </div>
    </div>
    <?php
}
