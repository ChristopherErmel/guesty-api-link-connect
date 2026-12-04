<?php
/**
 * Plugin Name: Guesty API Link Connect - Unit Pages
 * Description: Add-on for Guesty API Link Connect. Automatically generates dedicated, SEO-friendly landing pages with real-time calendar validation for each imported unit.
 * Version: 4.36.2
 * Author: Christopher E
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Define the constant so the Main Plugin knows this Add-on is alive and active
define('GUESTY_ALC_UNIT_PAGES_ACTIVE', true);

class Guesty_ALC_Unit_Pages {

    public function __construct() {
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);

        add_action('init', [$this, 'add_rewrite_rules']);
        add_filter('query_vars', [$this, 'add_query_vars']);
        add_action('template_redirect', [$this, 'render_unit_page']);

        // Auto-flush rewrite rules whenever the URL slug setting changes
        add_action('update_option_guesty_unit_page_slug', [$this, 'flush_rewrites']);

        // Hook directly into the main plugin's admin interface
        add_action('guesty_alc_render_unit_pages_panel', [$this, 'render_admin_panel']);
        add_action('admin_init', [$this, 'register_settings']);

        // Live Calendar AJAX Endpoints for the Booking Widget
        add_action('wp_ajax_guesty_get_unit_calendar', [$this, 'ajax_get_unit_calendar']);
        add_action('wp_ajax_nopriv_guesty_get_unit_calendar', [$this, 'ajax_get_unit_calendar']);

        // Live Quote API for Dynamic Pricing Sidebar
        add_action('wp_ajax_guesty_get_unit_quote', [$this, 'ajax_get_unit_quote']);
        add_action('wp_ajax_nopriv_guesty_get_unit_quote', [$this, 'ajax_get_unit_quote']);
    }

    public function activate() {
        $this->add_rewrite_rules();
        flush_rewrite_rules();
    }

    public function deactivate() {
        flush_rewrite_rules();
    }

    public function flush_rewrites() {
        $this->add_rewrite_rules();
        flush_rewrite_rules();
    }

    public function register_settings() {
        // Base Configurations
        register_setting('guesty-settings-group', 'guesty_unit_page_slug', 'sanitize_title');
        register_setting('guesty-settings-group', 'guesty_unit_btn_color');
        register_setting('guesty-settings-group', 'guesty_unit_bg_color');
        register_setting('guesty-settings-group', 'guesty_unit_thumb_count');
        register_setting('guesty-settings-group', 'guesty_channel_markup');
        register_setting('guesty-settings-group', 'guesty_unit_checkout_url', 'sanitize_url');
        register_setting('guesty-settings-group', 'guesty_unit_additional_css');

        // Dynamic Display Visibility Toggles
        register_setting('guesty-settings-group', 'guesty_unit_show_description');
        register_setting('guesty-settings-group', 'guesty_unit_show_features');
        register_setting('guesty-settings-group', 'guesty_unit_show_property_type');
        register_setting('guesty-settings-group', 'guesty_unit_show_beds');
        register_setting('guesty-settings-group', 'guesty_unit_show_amenities');
        register_setting('guesty-settings-group', 'guesty_unit_show_times');
        register_setting('guesty-settings-group', 'guesty_unit_show_map');
        
        // Extended Text Fields
        register_setting('guesty-settings-group', 'guesty_unit_show_space');
        register_setting('guesty-settings-group', 'guesty_unit_show_access');
        register_setting('guesty-settings-group', 'guesty_unit_show_notes');
        register_setting('guesty-settings-group', 'guesty_unit_show_neighborhood');
        register_setting('guesty-settings-group', 'guesty_unit_show_transit');
        register_setting('guesty-settings-group', 'guesty_unit_show_directions');
        register_setting('guesty-settings-group', 'guesty_unit_show_house_rules');
        register_setting('guesty-settings-group', 'guesty_unit_show_interaction');
        
        // Policies & Custom Fields
        register_setting('guesty-settings-group', 'guesty_unit_show_min_max_nights');
        register_setting('guesty-settings-group', 'guesty_unit_show_cancellation_policy');
        register_setting('guesty-settings-group', 'guesty_unit_show_custom_fields');
        register_setting('guesty-settings-group', 'guesty_unit_show_full_calendar');
        
        // Calendar Colors
        register_setting('guesty-settings-group', 'guesty_cal_color_available');
        register_setting('guesty-settings-group', 'guesty_cal_color_unavailable');
        register_setting('guesty-settings-group', 'guesty_cal_color_turnday');
    }

    public function add_rewrite_rules() {
        $slug = get_option('guesty_unit_page_slug', 'property');
        add_rewrite_rule('^' . preg_quote($slug, '/') . '/([^/]+)/?$', 'index.php?guesty_unit=$matches[1]', 'top');
    }

    public function add_query_vars($vars) {
        $vars[] = 'guesty_unit';
        return $vars;
    }

    public function render_admin_panel() {
        ?>
        <div id="gvs-panel-unitpages" class="gvs-panel" style="display: none; background: #fff; padding: 25px; border: 1px solid #ccd0d4; border-radius: 8px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h3 style="margin:0;">Unit Pages Configuration</h3>
                <?php submit_button('Save Unit Settings', 'primary', 'submit', false); ?>
            </div>
            <p class="description" style="margin-top:-5px; margin-bottom: 20px;">This add-on safely intercepts requests and generates dynamic landing pages for each of your synced properties with real-time calendar checks.</p>
            
            <table class="form-table">
                <tr valign="top">
                    <th scope="row">Visible Content Sections</th>
                    <td>
                        <p class="description" style="margin-top: 0; margin-bottom: 15px;">Select which sections of the property listing should be displayed on the page. Extended details will be dynamically fetched directly from Guesty to save server memory.</p>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; max-width: 600px; background: #f9fafb; border: 1px solid #e5e7eb; padding: 15px; border-radius: 6px;">
                            <label><input type="checkbox" name="guesty_unit_show_description" value="yes" <?php checked(get_option('guesty_unit_show_description', 'yes'), 'yes'); ?> /> Main Description</label>
                            <label><input type="checkbox" name="guesty_unit_show_space" value="yes" <?php checked(get_option('guesty_unit_show_space', 'no'), 'yes'); ?> /> The Space Details</label>
                            <label><input type="checkbox" name="guesty_unit_show_access" value="yes" <?php checked(get_option('guesty_unit_show_access', 'no'), 'yes'); ?> /> Guest Access Details</label>
                            <label><input type="checkbox" name="guesty_unit_show_interaction" value="yes" <?php checked(get_option('guesty_unit_show_interaction', 'no'), 'yes'); ?> /> Guest Interaction</label>
                            <label><input type="checkbox" name="guesty_unit_show_notes" value="yes" <?php checked(get_option('guesty_unit_show_notes', 'no'), 'yes'); ?> /> Other Notes</label>
                            <label><input type="checkbox" name="guesty_unit_show_neighborhood" value="yes" <?php checked(get_option('guesty_unit_show_neighborhood', 'no'), 'yes'); ?> /> Neighborhood</label>
                            <label><input type="checkbox" name="guesty_unit_show_transit" value="yes" <?php checked(get_option('guesty_unit_show_transit', 'no'), 'yes'); ?> /> Transit</label>
                            <label><input type="checkbox" name="guesty_unit_show_directions" value="yes" <?php checked(get_option('guesty_unit_show_directions', 'no'), 'yes'); ?> /> Directions</label>
                            <label><input type="checkbox" name="guesty_unit_show_house_rules" value="yes" <?php checked(get_option('guesty_unit_show_house_rules', 'no'), 'yes'); ?> /> House Rules</label>
                            
                            <label><input type="checkbox" name="guesty_unit_show_features" value="yes" <?php checked(get_option('guesty_unit_show_features', 'yes'), 'yes'); ?> /> Bedrooms & Bathrooms</label>
                            <label><input type="checkbox" name="guesty_unit_show_beds" value="yes" <?php checked(get_option('guesty_unit_show_beds', 'yes'), 'yes'); ?> /> Number of Beds</label>
                            <label><input type="checkbox" name="guesty_unit_show_property_type" value="yes" <?php checked(get_option('guesty_unit_show_property_type', 'yes'), 'yes'); ?> /> Property Type</label>
                            <label><input type="checkbox" name="guesty_unit_show_amenities" value="yes" <?php checked(get_option('guesty_unit_show_amenities', 'yes'), 'yes'); ?> /> Amenities Grid</label>
                            <label><input type="checkbox" name="guesty_unit_show_times" value="yes" <?php checked(get_option('guesty_unit_show_times', 'yes'), 'yes'); ?> /> Check-in / out Times</label>
                            <label><input type="checkbox" name="guesty_unit_show_min_max_nights" value="yes" <?php checked(get_option('guesty_unit_show_min_max_nights', 'yes'), 'yes'); ?> /> Min / Max Nights</label>
                            <label><input type="checkbox" name="guesty_unit_show_cancellation_policy" value="yes" <?php checked(get_option('guesty_unit_show_cancellation_policy', 'yes'), 'yes'); ?> /> Cancellation Policy</label>
                            
                            <label><input type="checkbox" name="guesty_unit_show_custom_fields" value="yes" <?php checked(get_option('guesty_unit_show_custom_fields', 'no'), 'yes'); ?> /> Custom Fields Grid</label>
                            <label><input type="checkbox" name="guesty_unit_show_full_calendar" value="yes" <?php checked(get_option('guesty_unit_show_full_calendar', 'yes'), 'yes'); ?> /> Full Availability Calendar</label>
                            <label><input type="checkbox" name="guesty_unit_show_map" value="yes" <?php checked(get_option('guesty_unit_show_map', 'yes'), 'yes'); ?> /> Location Map</label>
                        </div>
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Base URL Slug</th>
                    <td>
                        <input type="text" name="guesty_unit_page_slug" value="<?php echo esc_attr(get_option('guesty_unit_page_slug', 'property')); ?>" style="width: 200px;" />
                        <p class="description">Example: "property" will create URLs like <code>/property/unit-name/</code>.</p>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">Booking Engine Base URL</th>
                    <td>
                        <input type="url" name="guesty_unit_checkout_url" value="<?php echo esc_url(get_option('guesty_unit_checkout_url', get_option('guesty_base_url'))); ?>" style="width: 450px;" placeholder="https://yourdomain.guestybookings.com/en/properties/" />
                        <p class="description">Used for checkout redirect. Example: <code>https://ocrvacations.guestybookings.com/en/properties/</code></p>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">Channel Markup (%)</th>
                    <td>
                        <input type="number" step="0.1" name="guesty_channel_markup" value="<?php echo esc_attr(get_option('guesty_channel_markup', '0')); ?>" style="width: 90px;" /> %
                        <p class="description">Optional markup percentage to apply to the nightly base rates calculated on the unit page.</p>
                    </td>
                </tr>
                
                <tr valign="top">
                    <th scope="row">Full Calendar Colors</th>
                    <td>
                        Available: <input type="color" name="guesty_cal_color_available" value="<?php echo esc_attr(get_option('guesty_cal_color_available', '#ffffff')); ?>" style="margin-right: 15px;" />
                        Not Available: <input type="color" name="guesty_cal_color_unavailable" value="<?php echo esc_attr(get_option('guesty_cal_color_unavailable', '#facc15')); ?>" style="margin-right: 15px;" />
                        Turn Day: <input type="color" name="guesty_cal_color_turnday" value="<?php echo esc_attr(get_option('guesty_cal_color_turnday', '#2563eb')); ?>" />
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Page Background Color</th>
                    <td>
                        <input type="color" name="guesty_unit_bg_color" value="<?php echo esc_attr(get_option('guesty_unit_bg_color', '#ffffff')); ?>" />
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">Page Button Color</th>
                    <td>
                        <input type="color" name="guesty_unit_btn_color" value="<?php echo esc_attr(get_option('guesty_unit_btn_color', '#0062ff')); ?>" />
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">Image Gallery Thumbnails</th>
                    <td>
                        <input type="number" name="guesty_unit_thumb_count" value="<?php echo esc_attr(get_option('guesty_unit_thumb_count', '8')); ?>" style="width: 80px;" min="1" max="30" />
                        <span class="description" style="margin-left: 8px;">Number of thumbnails to display visibly in the gallery track.</span>
                    </td>
                </tr>
            </table>
            
            <div style="margin-top:25px; display: flex; justify-content: flex-end;"><?php submit_button('Save Unit Settings', 'primary', 'submit', false); ?></div>
        </div>

        <div id="gvs-unit-css-injection" style="display:none;">
            <hr style="margin: 30px 0; border-top: 1px solid #ccd0d4;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <div style="display:flex; align-items:center; gap: 15px;">
                    <h3 style="margin:0;">Unit Pages CSS</h3>
                    <button type="button" class="button" onclick="gvsOpenUnitSelectorModal()">Useful Selectors</button>
                </div>
            </div>
            <p class="description" style="margin-top:-5px; margin-bottom:15px;">Add custom CSS rules here specifically for the dedicated Unit Pages.</p>
            <textarea name="guesty_unit_additional_css" rows="12" style="width: 100%; font-family: monospace; background: #fafafa; border: 1px solid #ccc; padding: 10px;"><?php echo esc_textarea(get_option('guesty_unit_additional_css', '')); ?></textarea>
        </div>

        <div id="gvs-unit-selector-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:99999; justify-content:center; align-items:center;">
            <div style="background:#fff; width:90%; max-width:800px; border-radius:8px; padding:25px; display:flex; flex-direction:column; max-height:85vh; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                    <h3 style="margin:0;">Useful Selectors: Unit Pages</h3>
                    <button type="button" class="button" onclick="document.getElementById('gvs-unit-selector-modal').style.display='none'">Close</button>
                </div>
                <input type="text" id="gvs-unit-selector-search" placeholder="Search selectors..." style="width:100%; padding:10px; margin-bottom:15px; font-size:16px;">
                <div id="gvs-unit-selector-list" style="display:flex; flex-direction:column; gap:10px; overflow-y:auto; flex-grow:1; padding-right:10px;"></div>
            </div>
        </div>

        <script>
            const gvsUnitSelectorsList = [
                { selector: '.gvs-unit-wrap', desc: 'The main outer wrapper container for the entire unit page.' },
                { selector: '.gvs-unit-slider-wrapper', desc: 'The container holding both the main image and thumbnail gallery.' },
                { selector: '.swiper-main', desc: 'The main large image slider at the top.' },
                { selector: '.swiper-thumbs', desc: 'The thumbnail slider track below the main image.' },
                { selector: '.gvs-unit-content-grid', desc: 'The 2-column grid holding the main content (left) and the booking sidebar (right).' },
                { selector: '.gvs-unit-breadcrumbs', desc: 'The breadcrumbs navigation path at the very top.' },
                { selector: '.gvs-unit-title', desc: 'The main H1 property title.' },
                { selector: '.gvs-unit-description-group', desc: 'The wrapper holding all extended text details (Space, Access, Notes, etc).' },
                { selector: '.gvs-unit-features', desc: 'The horizontal wrapper containing Bedrooms, Guests, Bathrooms.' },
                { selector: '.gvs-expandable-wrapper', desc: 'The animated container holding the entire amenities grid.' },
                { selector: '.gvs-amenities-masonry', desc: 'The multi-column layout container holding the categorized amenities grids.' },
                { selector: '.gvs-custom-fields-grid', desc: 'The grid holding custom field data elements.' },
                { selector: '.gvs-unit-full-width', desc: 'The full-width container below the sidebar holding the Calendar and Map.' },
                { selector: '.gvs-cal-group', desc: 'The wrappers for the individual 3-month calendar instances.' },
                { selector: '.gvs-booking-widget', desc: 'The sticky booking form contained in the right sidebar.' },
                { selector: '.gvs-bw-btn', desc: 'The main "Book" button in the widget.' },
                { selector: '#custom-turnaround-notice', desc: 'The high-season weekly turnaround cycle notice box inside the booking widget.' },
                { selector: '.gvs-quote-grid', desc: 'The 4-column breakdown grid (Check In, Out, Nights, Guests).' },
                { selector: '.gvs-quote-total', desc: 'The bold final Total row inside the quote breakdown.' }
            ];

            function gvsRenderUnitSelectorList(filter = '') {
                const listContainer = document.getElementById('gvs-unit-selector-list');
                if (!listContainer) return;
                listContainer.innerHTML = '';
                const searchStr = filter.toLowerCase();

                gvsUnitSelectorsList.forEach(item => {
                    if (item.selector.toLowerCase().includes(searchStr) || item.desc.toLowerCase().includes(searchStr)) {
                        const div = document.createElement('div');
                        div.style.cssText = 'background:#f9fafb; border:1px solid #e5e7eb; border-radius:6px; padding:12px; display:flex; justify-content:space-between; align-items:center; gap:15px;';
                        div.innerHTML = `
                            <div>
                                <code style="display:block; font-size:14px; color:#2563eb; font-weight:bold; margin-bottom:4px;">${item.selector}</code>
                                <span style="font-size:13px; color:#4b5563;">${item.desc}</span>
                            </div>
                            <button type="button" class="button button-small" onclick="navigator.clipboard.writeText('${item.selector}'); this.innerText='Copied!'; setTimeout(()=>this.innerText='Copy', 2000);">Copy</button>
                        `;
                        listContainer.appendChild(div);
                    }
                });
            }

            function gvsOpenUnitSelectorModal() {
                document.getElementById('gvs-unit-selector-modal').style.display = 'flex';
                gvsRenderUnitSelectorList('');
            }

            document.addEventListener('DOMContentLoaded', () => {
                const cssPanel = document.getElementById('gvs-panel-css');
                if (cssPanel) {
                    const injectionHTML = document.getElementById('gvs-unit-css-injection').innerHTML;
                    const submitBtns = cssPanel.querySelectorAll('div');
                    for (let div of submitBtns) {
                        if (div.style.justifyContent === 'flex-end') {
                            div.insertAdjacentHTML('beforebegin', injectionHTML);
                            break;
                        }
                    }
                    const wrapper = document.getElementById('gvs-unit-css-injection');
                    if (wrapper) wrapper.remove();
                }

                const unitModal = document.getElementById('gvs-unit-selector-modal');
                if (unitModal) document.body.appendChild(unitModal);

                const searchInput = document.getElementById('gvs-unit-selector-search');
                if (searchInput) {
                    searchInput.addEventListener('input', (e) => gvsRenderUnitSelectorList(e.target.value));
                }
            });
        </script>
        <?php
    }

    private function log($message, $type = 'ERROR') {
        $logs = get_option('guesty_vrbo_logs', []);
        if (!is_array($logs)) $logs = [];
        if (count($logs) > 100) array_shift($logs);
        $logs[] = [
            'time' => current_time('mysql'),
            'type' => $type,
            'message' => is_array($message) || is_object($message) ? print_r($message, true) : $message
        ];
        update_option('guesty_vrbo_logs', $logs, false);
    }

    private function get_access_token() {
        $token = get_transient('guesty_access_token');
        if ($token) return $token;

        $client_id = get_option('guesty_client_id');
        $client_secret = get_option('guesty_client_secret');
        if (!$client_id || !$client_secret) return false;

        $response = wp_remote_post('https://open-api.guesty.com/oauth2/token', [
            'headers' => [ 'Accept' => 'application/json', 'Content-Type' => 'application/x-www-form-urlencoded' ],
            'body' => [ 'grant_type' => 'client_credentials', 'client_id' => $client_id, 'client_secret' => $client_secret ]
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) != 200) return false;

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (is_array($body) && isset($body['access_token'])) {
            set_transient('guesty_access_token', $body['access_token'], 23 * HOUR_IN_SECONDS);
            return $body['access_token'];
        }
        return false;
    }

    // Dynamic Fetcher: Grabs full API data for advanced fields, cached 24h
    private function get_full_listing($unit_id) {
        $cache_key = 'guesty_full_unit_' . md5($unit_id);
        $cached = get_transient($cache_key);
        if ($cached) return $cached;

        $token = $this->get_access_token();
        if (!$token) return [];

        $url = "https://open-api.guesty.com/v1/listings/{$unit_id}";
        $response = wp_remote_get($url, [
            'headers' => [ 'Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json' ],
            'timeout' => 15
        ]);

        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) == 200) {
            $body = json_decode(wp_remote_retrieve_body($response), true);
            if (is_array($body)) {
                set_transient($cache_key, $body, 24 * HOUR_IN_SECONDS);
                return $body;
            }
        } else {
             set_transient($cache_key, [], 5 * MINUTE_IN_SECONDS);
        }
        return [];
    }

    private function evaluate_guesty_rules($snapshot, $days_array, $check_in, $check_out, $guests_count) {
        $quote_data = [
            'total' => 0, 'subtotal' => 0, 'currency' => 'CAD',
            'taxes' => 0, 'fees' => 0, 'taxes_list' => [], 'fees_list' => []
        ];

        $raw_subtotal = 0;
        if (is_array($days_array)) {
            foreach ($days_array as $day) {
                if (is_array($day) && isset($day['date']) && strpos($day['date'], $check_out) === false) {
                    $raw_subtotal += (float)($day['price'] ?? $day['basePrice'] ?? 0);
                    if (isset($day['currency'])) $quote_data['currency'] = $day['currency'];
                }
            }
        }
        if ($raw_subtotal <= 0) return false;

        $markup_pct = (float) get_option('guesty_channel_markup', 0);
        if ($markup_pct > 0) {
            $raw_subtotal = round($raw_subtotal * (1 + ($markup_pct / 100)), 2);
        }

        $checkin_ts = strtotime($check_in);
        $checkout_ts = strtotime($check_out);
        $nights = max(1, round(($checkout_ts - $checkin_ts) / DAY_IN_SECONDS));
        $guests = max(1, $guests_count);

        $bundled_total = 0;
        $unbundled_records = [];
        $all_fees_to_process = [];

        $cf = 0;
        if (isset($snapshot['cleaningFeeFormula']['value']['formula'])) {
            $cf = (float) $snapshot['cleaningFeeFormula']['value']['formula'];
        } elseif (isset($snapshot['cleaningFee'])) {
            $cf = (float) $snapshot['cleaningFee'];
        }
        
        if ($cf > 0) {
            $all_fees_to_process[] = [
                'name' => 'Cleaning fee',
                'type' => 'CLEANING',
                'isPercentage' => false,
                'value' => $cf,
                'isBundled' => false,
                'quantifier' => 'PER_STAY'
            ];
        }

        $add_fees = isset($snapshot['additionalFees']) ? $snapshot['additionalFees'] : ($snapshot['fees'] ?? []);
        if (is_array($add_fees)) {
            foreach ($add_fees as $f) {
                $name = $f['name'] ?? 'Fee';
                $type = strtoupper($f['type'] ?? 'FEE');
                $fee_value = (float)($f['value'] ?? $f['amount'] ?? $f['fee'] ?? 0);
                $is_pct = !empty($f['isPercentage']) || ((isset($f['units']) && strtoupper($f['units']) === 'PERCENTAGE'));
                $is_bundled = !empty($f['isBundled']);
                $quantifier = $f['quantifier'] ?? '';

                $is_enabled = !empty($f['allPlatforms']);
                $override_found = false;

                if (isset($f['channelConfigurations']) && is_array($f['channelConfigurations'])) {
                    foreach ($f['channelConfigurations'] as $cc) {
                        if (isset($cc['channel']) && in_array($cc['channel'], ['manual', 'manual_reservations', 'website', 'bookingEngine'])) {
                            $is_enabled = !empty($cc['isEnabled']);
                            if (isset($cc['value'])) $fee_value = (float)$cc['value'];
                            if (isset($cc['isPercentage'])) $is_pct = !empty($cc['isPercentage']);
                            if (isset($cc['isBundled'])) $is_bundled = !empty($cc['isBundled']);
                            $override_found = true;
                            if (in_array($cc['channel'], ['manual', 'manual_reservations'])) break;
                        }
                    }
                }

                if (!$override_found && isset($f['sourcesConfigurations']) && is_array($f['sourcesConfigurations'])) {
                    foreach ($f['sourcesConfigurations'] as $sc) {
                        if (isset($sc['sources']) && (in_array('manual', $sc['sources']) || in_array('website', $sc['sources']))) {
                            $is_enabled = !empty($sc['isEnabled']);
                            if (isset($sc['value'])) $fee_value = (float)$sc['value'];
                            if (isset($sc['isPercentage'])) $is_pct = !empty($sc['isPercentage']);
                            if (isset($sc['isBundled'])) $is_bundled = !empty($sc['isBundled']);
                            break;
                        }
                    }
                }

                if (!$is_enabled) continue;

                $all_fees_to_process[] = [
                    'name' => $name,
                    'type' => $type,
                    'isPercentage' => $is_pct,
                    'value' => $fee_value,
                    'isBundled' => $is_bundled,
                    'quantifier' => $quantifier
                ];
            }
        }

        foreach ($all_fees_to_process as $fee) {
            $calc_amt = 0;
            if ($fee['isPercentage']) {
                $calc_amt = round($raw_subtotal * ($fee['value'] / 100), 2);
            } else {
                $calc_amt = $fee['value'];
                if ($fee['quantifier'] === 'PER_NIGHT') $calc_amt *= $nights;
                if ($fee['quantifier'] === 'PER_GUEST') $calc_amt *= $guests;
            }

            if ($calc_amt > 0) {
                if ($fee['isBundled']) {
                    $bundled_total += $calc_amt;
                } else {
                    $unbundled_records[] = [
                        'name' => $fee['name'],
                        'type' => $fee['type'],
                        'amount' => $calc_amt,
                        'is_pct' => $fee['isPercentage'],
                        'pct_val' => $fee['value']
                    ];
                }
            }
        }

        $inflated_subtotal = $raw_subtotal + $bundled_total;
        $quote_data['subtotal'] = $inflated_subtotal;

        $unbundled_total = 0;
        $evaluated_unbundled_fees = [];

        foreach ($unbundled_records as $uf) {
            $calc_amt = $uf['is_pct'] ? round($inflated_subtotal * ($uf['pct_val'] / 100), 2) : $uf['amount'];
            if ($calc_amt > 0) {
                $unbundled_total += $calc_amt;
                $quote_data['fees'] += $calc_amt;
                $quote_data['fees_list'][] = ['name' => $uf['name'], 'amount' => $calc_amt];
                $evaluated_unbundled_fees[] = ['type' => $uf['type'], 'amount' => $calc_amt];
            }
        }

        $taxes_total = 0;
        $taxes = isset($snapshot['taxes']) && is_array($snapshot['taxes']) ? $snapshot['taxes'] : [];
        foreach ($taxes as $t) {
            $name = $t['name'] ?? 'Tax';
            $amt = (float)($t['amount'] ?? $t['value'] ?? 0);
            $is_pct = !empty($t['isPercentage']) || (($t['units'] ?? '') === 'PERCENTAGE');
            $appliedOn = $t['appliedOnFees'] ?? [];

            if ($is_pct) {
                $taxable_base = 0;
                if (empty($appliedOn) || in_array('AF', $appliedOn) || in_array('ACCOMMODATION_FARE', $appliedOn)) {
                    $taxable_base += $inflated_subtotal;
                }
                if (!empty($t['appliedToAllFees'])) {
                    $taxable_base += $unbundled_total;
                } elseif (!empty($appliedOn) && is_array($appliedOn)) {
                    foreach ($evaluated_unbundled_fees as $euf) {
                        $type = strtoupper($euf['type']);
                        if (in_array($type, $appliedOn) ||
                            ($type === 'CLEANING' && in_array('CF', $appliedOn)) ||
                            ($type === 'BOOKING_FEE' && in_array('BOOKING_FEE', $appliedOn)) ||
                            ($type === 'PET' && in_array('PET', $appliedOn)) ||
                            in_array('ADDITIONAL_CHARGE', $appliedOn)) {
                            $taxable_base += $euf['amount'];
                        }
                    }
                }
                $calc_amt = round($taxable_base * ($amt / 100), 2);
            } else {
                $calc_amt = $amt;
                if (($t['quantifier'] ?? '') === 'PER_NIGHT') $calc_amt *= $nights;
                if (($t['quantifier'] ?? '') === 'PER_GUEST') $calc_amt *= $guests;
            }

            if ($calc_amt > 0) {
                $taxes_total += $calc_amt;
                $quote_data['taxes'] += $calc_amt;
                $quote_data['taxes_list'][] = ['name' => $name, 'amount' => $calc_amt];
            }
        }

        $quote_data['total'] = $quote_data['subtotal'] + $quote_data['fees'] + $quote_data['taxes'];
        return $quote_data;
    }

    public function ajax_get_unit_quote() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'guesty_unit_ajax_nonce')) {
            wp_send_json_error(['message' => 'Unauthorized request']);
        }
        $unit_id = trim(sanitize_text_field($_POST['unit_id'] ?? ''));
        $check_in = sanitize_text_field($_POST['check_in'] ?? '');
        $check_out = sanitize_text_field($_POST['check_out'] ?? '');
        $guests = max(1, (int) ($_POST['guests'] ?? 1));
        $coupon = sanitize_text_field($_POST['coupon'] ?? '');

        if (empty($unit_id) || empty($check_in) || empty($check_out)) {
            wp_send_json_error(['message' => 'Missing required date parameters']);
        }

        $token = $this->get_access_token();
        if (!$token) wp_send_json_error(['message' => 'Invalid API credentials.']);

        $url = "https://open-api.guesty.com/v1/quotes";
        $body = [
            'listingId' => $unit_id,
            'checkInDate' => $check_in,
            'checkOutDate' => $check_out,
            'checkInDateLocalized' => $check_in,
            'checkOutDateLocalized' => $check_out,
            'guestsCount' => $guests,
            'source' => 'manual',
            'channel' => 'manual_reservations'
        ];
        if (!empty($coupon)) {
            $body['promotionCode'] = $coupon;
        }

        $response = wp_remote_post($url, [
            'headers' => [ 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json', 'Accept' => 'application/json' ],
            'body' => wp_json_encode($body),
            'timeout' => 15
        ]);

        if (!is_wp_error($response)) {
            $code = wp_remote_retrieve_response_code($response);
            $body_raw = wp_remote_retrieve_body($response);
            $data = json_decode($body_raw, true);

            if ($code >= 200 && $code < 300 && is_array($data)) {
                $snapshot = $data['rates']['ratePlans'][0]['money']['money']['settingsSnapshot'] ??
                            $data['results']['rates']['ratePlans'][0]['money']['money']['settingsSnapshot'] ??
                            $data['money']['settingsSnapshot'] ??
                            $data['settingsSnapshot'] ?? null;

                $days_array = $data['rates']['ratePlans'][0]['days'] ?? $data['results']['rates']['ratePlans'][0]['days'] ?? $data['days'] ?? [];

                if ($snapshot && !empty($days_array)) {
                    $evaluated_quote = $this->evaluate_guesty_rules($snapshot, $days_array, $check_in, $check_out, $guests);
                    if ($evaluated_quote && $evaluated_quote['total'] > 0) {
                        wp_send_json_success(['quote' => $evaluated_quote]);
                        return;
                    }
                }
            } else {
                $err_msg = is_array($data) ? ($data['message'] ?? ($data['error'] ?? '')) : (is_string($data) ? $data : $body_raw);
                if (!empty($err_msg)) {
                    if (stripos($err_msg, 'minimum') !== false) {
                        wp_send_json_error(['message' => "This property has a minimum night requirement for these dates."]);
                    } else {
                        wp_send_json_error(['message' => "Notice: " . $err_msg]);
                    }
                    return;
                }
            }
        }

        // Failsafe Fallback to Calendar Pricing
        $url_cal = "https://open-api.guesty.com/v1/listings/{$unit_id}/calendar?from={$check_in}&to={$check_out}&startDate={$check_in}&endDate={$check_out}";
        $res_cal = wp_remote_get($url_cal, [
            'headers' => [ 'Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json' ],
            'timeout' => 15
        ]);

        if (!is_wp_error($res_cal) && wp_remote_retrieve_response_code($res_cal) == 200) {
            $data = json_decode(wp_remote_retrieve_body($res_cal), true);
            $days = $data['days'] ?? ($data['data']['days'] ?? ($data['results'] ?? []));
            if (is_array($days)) {
                $subtotal = 0;
                foreach ($days as $day) {
                    if (is_array($day) && isset($day['date']) && strpos($day['date'], $check_out) === false) {
                        $subtotal += (float)($day['price'] ?? ($day['basePrice'] ?? 0));
                    }
                }
                if ($subtotal > 0) {
                    wp_send_json_success(['quote' => [
                        'total' => $subtotal, 'subtotal' => $subtotal, 'currency' => 'CAD',
                        'taxes' => 0, 'fees' => 0, 'taxes_list' => [], 'fees_list' => []
                    ]]);
                    return;
                }
            }
        }

        wp_send_json_error(['message' => 'Failed to calculate pricing for these dates. They may no longer be available.']);
    }

    public function ajax_get_unit_calendar() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'guesty_unit_ajax_nonce')) {
            wp_send_json_error(['message' => 'Unauthorized request']);
        }
        $unit_id = trim(sanitize_text_field($_POST['unit_id'] ?? ''));
        if (empty($unit_id)) wp_send_json_error(['message' => 'Missing Unit ID']);

        // Cache calendar blocks + daily prices for 15 minutes to eliminate Guesty 429 rate limits
        $markup_pct = (float) get_option('guesty_channel_markup', 0);
        $cache_key = 'guesty_cal_data_v5_' . md5($unit_id . '_' . $markup_pct);
        $cached_payload = get_transient($cache_key);
        if (false !== $cached_payload && is_array($cached_payload)) {
            wp_send_json_success($cached_payload);
            return;
        }

        $token = $this->get_access_token();
        if (!$token) wp_send_json_error(['message' => 'Invalid API credentials.']);

        $tz = wp_timezone();
        $today_dt = new DateTime('now', $tz);
        $today_str = $today_dt->format('Y-m-d');

        $r1_end = (clone $today_dt)->modify('+180 days')->format('Y-m-d');
        $r2_start = (clone $today_dt)->modify('+181 days')->format('Y-m-d');
        $r2_end = (clone $today_dt)->modify('+360 days')->format('Y-m-d');

        $blocked_dates = [];
        $daily_prices = [];
        $cal_currency = 'CAD';

        // Full Calendar Check synced with Last Minute & Live Search logic
        $ranges = [
            ['start' => $today_str, 'end' => $r1_end],
            ['start' => $r2_start,  'end' => $r2_end]
        ];

        foreach ($ranges as $range) {
            $url_cal = "https://open-api.guesty.com/v1/listings/{$unit_id}/calendar?from={$range['start']}&to={$range['end']}&startDate={$range['start']}&endDate={$range['end']}";
            $res_cal = wp_remote_get($url_cal, [
                'headers' => [ 'Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json' ],
                'timeout' => 15
            ]);

            if (!is_wp_error($res_cal) && wp_remote_retrieve_response_code($res_cal) == 200) {
                $body = json_decode(wp_remote_retrieve_body($res_cal), true);
                $days = $body['days'] ?? ($body['data']['days'] ?? ($body['results'] ?? (is_array($body) && isset($body[0]) ? $body : [])));

                if (is_array($days)) {
                    foreach ($days as $day) {
                        if (!is_array($day) || empty($day['date'])) continue;
                        $norm_date = substr($day['date'], 0, 10);
                        $is_blocked = false;
                        
                        // 1. Check explicit blocks array
                        if (isset($day['blocks']) && is_array($day['blocks'])) {
                            foreach ($day['blocks'] as $b_val) { 
                                if ($b_val === true || $b_val === 1 || $b_val === 'true') {
                                    $is_blocked = true;
                                    break;
                                } 
                            }
                        }

                        // 2. Check explicit isAvailable boolean
                        if (!$is_blocked && isset($day['isAvailable']) && $day['isAvailable'] === false) {
                            $is_blocked = true;
                        }

                        // 3. Check day status / allotment (matches Last Minute & Search engine logic)
                        if (!$is_blocked) {
                            if (isset($day['status']) && strtolower((string)$day['status']) !== 'available') {
                                $is_blocked = true;
                            } elseif (isset($day['allotment']) && is_numeric($day['allotment']) && (int)$day['allotment'] <= 0) {
                                $is_blocked = true;
                            }
                        }

                        if ($is_blocked) {
                            $blocked_dates[] = $norm_date;
                        }

                        // Capture daily rate from the same calendar payload (with optional channel markup)
                        $raw_price = isset($day['price']) ? (float)$day['price'] : (isset($day['basePrice']) ? (float)$day['basePrice'] : 0);
                        if ($raw_price > 0) {
                            if ($markup_pct > 0) {
                                $raw_price = round($raw_price * (1 + ($markup_pct / 100)), 2);
                            }
                            $daily_prices[$norm_date] = $raw_price;
                        }
                        if (!empty($day['currency'])) {
                            $cal_currency = (string)$day['currency'];
                        }
                    }
                }
            }
        }

        $blocked_dates = array_values(array_unique($blocked_dates));
        sort($blocked_dates);

        $payload = [
            'blocked_dates' => $blocked_dates,
            'daily_prices'  => $daily_prices,
            'currency'      => $cal_currency
        ];
        set_transient($cache_key, $payload, 15 * MINUTE_IN_SECONDS);
        wp_send_json_success($payload);
    }

    public function render_unit_page() {
        $unit_slug = get_query_var('guesty_unit');
        if (empty($unit_slug)) return;

        $listings = get_transient('guesty_listings_data');

        // Cold-cache failsafe: silently trigger cache population if missing
        if ((!is_array($listings) || empty($listings)) && class_exists('Guesty_ALC_API')) {
            $api_engine = new Guesty_ALC_API();
            $listings = $api_engine->get_listings();
        }

        $property = null;
        if (is_array($listings)) {
            foreach ($listings as $lst) {
                if (isset($lst['slug']) && $lst['slug'] === $unit_slug) {
                    $property = $lst;
                    break;
                }
            }
        }

        // Honor the main plugin's Hidden Listings list
        $hidden_listings = get_option('guesty_hidden_listings', []);
        if (!is_array($hidden_listings)) $hidden_listings = [];
        if ($property && in_array($property['id'], $hidden_listings)) {
            $property = null;
        }

        if (!$property) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
            include get_query_template('404');
            exit;
        }

        global $wp_query;
        $wp_query->is_404 = false;
        $wp_query->is_page = true;
        status_header(200);

        // Aggressive SEO Overrides (Universal support for Native WP, Yoast, and RankMath)
        $site_name = get_bloginfo('name');
        $browser_title = esc_html($property['title']) . ' - ' . esc_html($site_name);
        $clean_desc = !empty($property['description']) ? wp_strip_all_tags(wp_trim_words($property['description'], 30)) : "Book your stay at {$property['title']}.";

        add_filter('pre_get_document_title', function() use ($browser_title) { return $browser_title; }, 999);
        add_filter('wpseo_title', function() use ($browser_title) { return $browser_title; }, 999);
        add_filter('rank_math/frontend/title', function() use ($browser_title) { return $browser_title; }, 999);
        add_filter('wpseo_metadesc', function() use ($clean_desc) { return $clean_desc; }, 999);
        add_filter('rank_math/frontend/description', function() use ($clean_desc) { return $clean_desc; }, 999);

        get_header();
        $this->print_html_layout($property);
        get_footer();
        exit;
    }

    private function print_html_layout($property) {
        $btn_color = get_option('guesty_unit_btn_color', '#0062ff');
        $bg_color = get_option('guesty_unit_bg_color', '#ffffff');
        $thumb_count = (int) get_option('guesty_unit_thumb_count', 8);
        $unit_additional_css = get_option('guesty_unit_additional_css', '');

        // Custom Calendar Colors
        $cal_avail = get_option('guesty_cal_color_available', '#ffffff');
        $cal_unavail = get_option('guesty_cal_color_unavailable', '#facc15');
        $cal_turnday = get_option('guesty_cal_color_turnday', '#2563eb');

        // Gather all user visibility options
        $show_desc = get_option('guesty_unit_show_description', 'yes') === 'yes';
        $show_features = get_option('guesty_unit_show_features', 'yes') === 'yes';
        $show_property_type = get_option('guesty_unit_show_property_type', 'yes') === 'yes';
        $show_beds = get_option('guesty_unit_show_beds', 'yes') === 'yes';
        $show_amenities = get_option('guesty_unit_show_amenities', 'yes') === 'yes';
        $show_times = get_option('guesty_unit_show_times', 'yes') === 'yes';
        $show_map = get_option('guesty_unit_show_map', 'yes') === 'yes';
        
        $show_space = get_option('guesty_unit_show_space', 'no') === 'yes';
        $show_access = get_option('guesty_unit_show_access', 'no') === 'yes';
        $show_notes = get_option('guesty_unit_show_notes', 'no') === 'yes';
        $show_neighborhood = get_option('guesty_unit_show_neighborhood', 'no') === 'yes';
        $show_transit = get_option('guesty_unit_show_transit', 'no') === 'yes';
        $show_directions = get_option('guesty_unit_show_directions', 'no') === 'yes';
        $show_house_rules = get_option('guesty_unit_show_house_rules', 'no') === 'yes';
        $show_interaction = get_option('guesty_unit_show_interaction', 'no') === 'yes';
        
        $show_min_max_nights = get_option('guesty_unit_show_min_max_nights', 'yes') === 'yes';
        $show_cancel_policy = get_option('guesty_unit_show_cancellation_policy', 'yes') === 'yes';
        $show_custom_fields = get_option('guesty_unit_show_custom_fields', 'yes') === 'yes';
        $show_full_calendar = get_option('guesty_unit_show_full_calendar', 'yes') === 'yes';

        // Always load cached full listing data (24h transient) so custom fields & turnaround day are available immediately
        $full = $this->get_full_listing($property['id']);

        $public_desc = $full['publicDescription'] ?? [];
        $terms = $full['terms'] ?? [];
        $address = $full['address'] ?? [];
        
        // Data Mappings
        $directions = $address['directions'] ?? ($full['directions'] ?? '');
        $cancellation = $terms['cancellationPolicy']['description'] ?? (is_string($terms['cancellationPolicy'] ?? '') ? $terms['cancellationPolicy'] : '');
        $custom_fields = $full['customFields'] ?? [];
        $total_beds = $full['beds'] ?? ($property['beds'] ?? 0);
        $minNights = $terms['minNights'] ?? '';
        $maxNights = $terms['maxNights'] ?? '';

        // Extract High-Season Turnaround Day (primary: Guesty custom field ID 6a4e6a74b118f40015606e46 -> 0-6)
        $turnaround_field_id = '6a4e6a74b118f40015606e46';
        $days_by_index = [
            '0' => 'Sunday',
            '1' => 'Monday',
            '2' => 'Tuesday',
            '3' => 'Wednesday',
            '4' => 'Thursday',
            '5' => 'Friday',
            '6' => 'Saturday'
        ];
        $days_by_name = [
            'sunday' => 0, 'sun' => 0,
            'monday' => 1, 'mon' => 1,
            'tuesday' => 2, 'tue' => 2,
            'wednesday' => 3, 'wed' => 3,
            'thursday' => 4, 'thu' => 4,
            'friday' => 5, 'fri' => 5,
            'saturday' => 6, 'sat' => 6
        ];

        $turnday_val = '';
        $turnday_index = null;

        if (!empty($custom_fields) && is_array($custom_fields)) {
            // Pass 1: Match exact Guesty Turnaround Custom Field ID
            foreach ($custom_fields as $v) {
                if (is_array($v) && isset($v['fieldId']) && (string)$v['fieldId'] === $turnaround_field_id) {
                    $raw_val = isset($v['value']) ? trim((string)$v['value']) : '';
                    if ($raw_val !== '' && isset($days_by_index[$raw_val])) {
                        $turnday_index = (int) $raw_val;
                        $turnday_val = $days_by_index[$raw_val];
                    } elseif ($raw_val !== '' && isset($days_by_name[strtolower($raw_val)])) {
                        $turnday_index = $days_by_name[strtolower($raw_val)];
                        $turnday_val = $days_by_index[(string)$turnday_index];
                    }
                    break;
                }
            }

            // Pass 2: Fallback to matching by custom field name/key
            if ($turnday_index === null) {
                foreach ($custom_fields as $k => $v) {
                    if (is_array($v)) {
                        $name = strtolower(trim($v['name'] ?? ($v['title'] ?? '')));
                        $val = isset($v['value']) ? trim((string)$v['value']) : '';
                    } else {
                        $name = strtolower(trim((string)$k));
                        $val = trim((string)$v);
                    }

                    if ($val !== '' && (strpos($name, 'turn') !== false || strpos($name, 'check-in day') !== false || strpos($name, 'checkin day') !== false || strpos($name, 'changeover') !== false)) {
                        if (isset($days_by_index[$val])) {
                            $turnday_index = (int) $val;
                            $turnday_val = $days_by_index[$val];
                        } elseif (isset($days_by_name[strtolower($val)])) {
                            $turnday_index = $days_by_name[strtolower($val)];
                            $turnday_val = $days_by_index[(string)$turnday_index];
                        }
                        break;
                    }
                }
            }
        }

        // Amenities Categorization Engine
        $amenity_groups = [
            'Bathroom' => [],
            'Bedroom & Laundry' => [],
            'Entertainment' => [],
            'Family' => [],
            'Heating & Cooling' => [],
            'Internet & Office' => [],
            'Kitchen & Dining' => [],
            'Location Features' => [],
            'Outdoor' => [],
            'Parking & Facilities' => [],
            'Safety & Home' => [],
            'General' => []
        ];
        
        $category_keywords = [
            'Bathroom' => ['bath', 'tub', 'shower', 'shampoo', 'soap', 'conditioner', 'body wash', 'hot water', 'toilet'],
            'Bedroom & Laundry' => ['washer', 'dry', 'laundry', 'bed', 'linen', 'pillow', 'blanket', 'iron', 'hanger', 'clothing', 'closet', 'wardrobe', 'safe'],
            'Entertainment' => ['tv', 'television', 'cable', 'netflix', 'game', 'dice', 'ping pong', 'pool table', 'book', 'read', 'dvd', 'console', 'music', 'sound', 'speaker', 'bluetooth', 'movie'],
            'Family' => ['crib', 'cot', 'baby', 'child', 'high chair', 'kid', 'infant', 'pack n play', 'pack  n play', 'playpen'],
            'Heating & Cooling' => ['air condition', 'ac', 'heat', 'warm', 'fan', 'climate', 'fireplace', 'fire place'],
            'Internet & Office' => ['wifi', 'internet', 'web', 'desk', 'office', 'workspace', 'laptop', 'ethernet'],
            'Kitchen & Dining' => ['kitchen', 'cook', 'oven', 'stove', 'microwave', 'fridge', 'refrigerator', 'freezer', 'ice', 'coffee', 'keurig', 'espresso', 'dish', 'toaster', 'blender', 'kettle', 'bbq', 'grill', 'barbeque', 'bake', 'dining', 'wine', 'silverware', 'pans', 'pots'],
            'Location Features' => ['beach', 'lake', 'ocean', 'river', 'sea', 'water', 'boat', 'dock', 'kayak', 'canoe', 'view', 'resort', 'ski'],
            'Outdoor' => ['patio', 'balcony', 'deck', 'terrace', 'yard', 'garden', 'outdoor', 'fire pit', 'campfire', 'hammock', 'furniture'],
            'Parking & Facilities' => ['park', 'garage', 'driveway', 'gym', 'fit', 'pool', 'swim', 'hot tub', 'jacuzzi', 'sauna'],
            'Safety & Home' => ['carbon', 'smoke', 'detector', 'alarm', 'fire extinguisher', 'first aid', 'emergency', 'security', 'entrance', 'camera']
        ];

        // Filter out property rules that Guesty incorrectly lumps into the Amenities array
        $excluded_amenities = [
            'pets allowed',
            'smoking allowed',
            'events allowed',
            'long term stays allowed'
        ];

        if (!empty($property['raw_amenities'])) {
            foreach ($property['raw_amenities'] as $am) {
                $am_lower = strtolower(trim($am));
                
                // Aggressive block for suitability policies
                if (in_array($am_lower, $excluded_amenities) || 
                    strpos($am_lower, 'suitable for children') !== false || 
                    strpos($am_lower, 'suitable for infants') !== false) {
                    continue;
                }

                $assigned = false;
                foreach ($category_keywords as $cat => $keywords) {
                    foreach ($keywords as $kw) {
                        if (strpos($am_lower, $kw) !== false) {
                            $amenity_groups[$cat][] = $am;
                            $assigned = true;
                            break 2;
                        }
                    }
                }
                if (!$assigned) {
                    $amenity_groups['General'][] = $am;
                }
            }
            $amenity_groups = array_filter($amenity_groups);
        }

        $checkout_base_url = get_option('guesty_unit_checkout_url', get_option('guesty_base_url', ''));
        $checkout_link = $checkout_base_url ? (rtrim($checkout_base_url, '/') . '/' . $property['id'] . '/checkout') : '#';

        $images = !empty($property['pictures']) && is_array($property['pictures']) ? $property['pictures'] : (!empty($property['image']) ? [$property['image']] : []);
        $fallback_img = get_option('guesty_fallback_image', '');
        if (empty($images)) {
            $images = !empty($fallback_img) ? [$fallback_img] : ['https://via.placeholder.com/1200x800?text=No+Image+Available'];
        }

        $max_guests = isset($property['accommodates']) && (int)$property['accommodates'] > 0 ? (int)$property['accommodates'] : 1;
        $custom_icons = get_option('guesty_custom_icons', []);
        if (!is_array($custom_icons)) $custom_icons = [];
        $api_engine = class_exists('Guesty_ALC_API') ? new Guesty_ALC_API() : null;
        $currency_mode = get_option('guesty_currency_display', 'auto');

        ?>
        <script src="https://unpkg.com/@phosphor-icons/web"></script>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
        <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

        <style>
            .ast-archive-entry-banner, .ast-breadcrumbs-wrapper, .page-header { display: none !important; }
            
            /* Protect the Astra Masthead (Header) from being stretched */
            .site-content, #content { background-color: <?php echo esc_attr($bg_color); ?> !important; }
            @media (min-width: 922px) { 
                div#content .ast-container, 
                .site-content > .ast-container { max-width: 100% !important; padding: 0 !important; background-color: <?php echo esc_attr($bg_color); ?> !important; } 
            }

            /* Structural Constraints */
            .gvs-unit-wrap { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; max-width: 1240px; margin: 40px auto; padding: 0 20px; color: #1d2327; overflow: hidden; box-sizing: border-box; }
            .gvs-unit-slider-wrapper { margin-bottom: 40px; min-width: 0; width: 100%; overflow: hidden; }
            
            /* Expanded sidebar width to 420px */
            .gvs-unit-content-grid { display: grid; grid-template-columns: minmax(0, 1fr) 420px; gap: 60px; align-items: start; }
            .gvs-unit-main { min-width: 0; max-width: 100%; overflow: hidden; } 
            .gvs-unit-sidebar { min-width: 0; max-width: 100%; }
            @media(max-width: 950px) { .gvs-unit-content-grid { grid-template-columns: 1fr; gap: 40px; } }

            .swiper-main { width: 100%; height: 500px; border-radius: 12px; overflow: hidden; margin-bottom: 12px; }
            .swiper-main img { width: 100%; height: 100%; object-fit: cover; cursor: zoom-in; }
            .swiper-thumbs { width: 100%; height: 100px; box-sizing: border-box; padding: 0; }
            .swiper-thumbs .swiper-slide { height: 100%; opacity: 0.5; cursor: pointer; border-radius: 8px; overflow: hidden; transition: opacity 0.2s; }
            .swiper-thumbs .swiper-slide-thumb-active { opacity: 1; border: 2px solid <?php echo esc_attr($btn_color); ?>; }
            .swiper-thumbs .swiper-slide img { width: 100%; height: 100%; object-fit: cover; }
            .swiper-button-next, .swiper-button-prev { color: #fff !important; background: rgba(0,0,0,0.4); padding: 30px 20px; border-radius: 8px; }
            .swiper-button-next:hover, .swiper-button-prev:hover { background: rgba(0,0,0,0.7); }
            .swiper-button-next::after, .swiper-button-prev::after { font-size: 20px !important; font-weight: bold; }
            @media(max-width: 768px) { .swiper-main { height: 350px; } .swiper-thumbs { display: none; } }

            .gvs-lightbox { position: fixed; z-index: 999999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(15, 23, 42, 0.95); display: none; align-items: center; justify-content: center; backdrop-filter: blur(4px); }
            .gvs-lightbox.active { display: flex; }
            .gvs-lightbox-content { max-width: 85vw; max-height: 85vh; border-radius: 8px; box-shadow: 0 20px 25px rgba(0,0,0,0.3); object-fit: contain; }
            .gvs-lightbox-close { position: absolute; top: 20px; right: 30px; color: #cbd5e1; font-size: 40px; font-weight: bold; cursor: pointer; line-height: 1; z-index: 1000000; }
            .gvs-lightbox-nav { position: absolute; top: 50%; transform: translateY(-50%); color: #f8fafc; font-size: 40px; cursor: pointer; z-index: 1000000; padding: 20px; border-radius: 8px; }
            .gvs-lightbox-prev { left: 2vw; } .gvs-lightbox-next { right: 2vw; }

            .gvs-unit-breadcrumbs { font-size: 14px; color: #64748b; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
            .gvs-unit-breadcrumbs a { color: #64748b; text-decoration: none; }
            .gvs-unit-title { font-size: 36px; font-weight: 700; margin: 0 0 12px 0; color: #0f172a; line-height: 1.2; word-wrap: break-word; }
            .gvs-unit-section-title { font-size: 20px; font-weight: 600; margin: 30px 0 16px 0; color: #0f172a; }
            .gvs-unit-divider { height: 1px; background: #e2e8f0; width: 100%; margin: 30px 0; }

            .gvs-unit-description-group .gvs-unit-section-title { margin-top: 30px; }
            .gvs-unit-description-group .gvs-unit-section-title:first-child { margin-top: 15px; }

            .gvs-expandable-text { font-size: 16px; line-height: 1.6; color: #475569; white-space: pre-wrap; display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden; word-wrap: break-word; }
            .gvs-expandable-text.expanded { -webkit-line-clamp: initial; display: block; }
            
            .gvs-expandable-wrapper { max-height: 350px; overflow: hidden; transition: max-height 0.5s ease; position: relative; }
            .gvs-expandable-wrapper.expanded { max-height: 5000px; }
            
            .gvs-show-all-btn { background: transparent; color: <?php echo esc_attr($btn_color); ?>; border: none; font-weight: 600; font-size: 15px; cursor: pointer; padding: 0; margin-top: 15px; display: inline-flex; align-items: center; gap: 4px; }

            .gvs-unit-features { display: flex; flex-wrap: wrap; gap: 30px; margin-bottom: 30px; }
            .gvs-unit-feature-item { display: flex; flex-direction: column; align-items: flex-start; gap: 8px; }
            .gvs-unit-feature-item i { font-size: 28px; color: #475569; }
            .gvs-unit-feature-text { font-size: 15px; font-weight: 500; color: #0f172a; }
            
            /* Masonry Layout for Amenities */
            .gvs-amenities-masonry { column-count: 3; column-gap: 40px; margin-top: 15px; }
            .gvs-amenity-group-wrapper { break-inside: avoid-column; margin-bottom: 30px; }
            .gvs-amenity-group-items { display: flex; flex-direction: column; gap: 12px; }
            @media(max-width: 900px) { .gvs-amenities-masonry { column-count: 2; } }
            @media(max-width: 600px) { .gvs-amenities-masonry { column-count: 1; } }
            
            .gvs-unit-am-item { display: flex; align-items: center; gap: 12px; font-size: 15px; color: #334155; }
            .gvs-unit-am-item i { font-size: 24px; color: #64748b; }
            
            .gvs-custom-fields-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; font-size: 15px; color: #475569; word-wrap: break-word; }
            .gvs-cf-item strong { color: #0f172a; font-weight: 600; }
            @media(max-width: 600px) { .gvs-custom-fields-grid { grid-template-columns: 1fr; } }
            
            /* Full Width Sections below grid */
            .gvs-unit-full-width { width: 100%; max-width: 100%; margin-top: 40px; }
            .gvs-unit-map-wrapper { width: 100%; height: 400px; border-radius: 12px; overflow: hidden; margin-top: 15px; border: 1px solid #e2e8f0; }

            .gvs-booking-widget { position: sticky; top: 100px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
            .gvs-bw-input-wrap { border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 16px; overflow: hidden; }
            .gvs-bw-dates { display: flex; border-bottom: 1px solid #cbd5e1; }
            .gvs-bw-date-box { flex: 1; padding: 12px; cursor: pointer; min-width: 0; }
            .gvs-bw-date-box:first-child { border-right: 1px solid #cbd5e1; }
            .gvs-bw-label { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #0f172a; margin-bottom: 4px; display: block; }
            .gvs-bw-input { width: 100%; border: none; font-size: 15px; outline: none; background: transparent; padding: 0; color: #475569; cursor: pointer; height: 20px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .gvs-bw-guests { padding: 12px; }

            .gvs-quote-breakdown { display: none; margin-bottom: 20px; position: relative; }
            .gvs-quote-loader-overlay { position: absolute; top:0; left:0; width:100%; height:100%; background: rgba(255,255,255,0.7); z-index: 10; display: none; align-items: center; justify-content: center; border-radius: 8px; backdrop-filter: blur(2px); }
            .gvs-quote-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
            .gvs-quote-item { display: flex; flex-direction: column; }
            .gvs-quote-item span { font-size: 13px; color: #64748b; margin-bottom: 2px; }
            .gvs-quote-item strong { font-size: 14px; color: #0f172a; font-weight: 700; }
            .gvs-quote-divider { height: 1px; background: #e2e8f0; width: 100%; margin: 15px 0; }
            .gvs-coupon-header { display: flex; justify-content: space-between; align-items: center; cursor: pointer; color: #0f172a; font-weight: 600; font-size: 15px; }
            .gvs-coupon-header svg { width: 12px; height: 12px; transition: transform 0.2s; }
            .gvs-coupon-content { display: none; padding-top: 15px; }
            .gvs-coupon-input-wrap { display: flex; align-items: center; border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; }
            .gvs-coupon-input { flex-grow: 1; border: none; padding: 10px; outline: none; font-size: 14px; min-width: 0; }
            .gvs-coupon-btn { background: #f1f5f9; border: none; border-left: 1px solid #cbd5e1; padding: 10px 15px; font-weight: 600; cursor: pointer; color: #0f172a; }
            .gvs-quote-line { display: flex; justify-content: space-between; align-items: center; font-size: 14px; color: #334155; }
            .gvs-quote-total { display: flex; justify-content: space-between; align-items: center; font-size: 18px; font-weight: 700; color: #0f172a; margin-top: 5px; }

            .gvs-quote-accordion-content { display: none; padding-bottom: 8px; }
            .gvs-quote-accordion-wrapper.open .gvs-quote-accordion-content { display: block; }
            .gvs-quote-accordion-wrapper.open .gvs-quote-accordion-header svg { transform: rotate(180deg); }
            .gvs-quote-subline { display: flex; justify-content: space-between; font-size: 13px; color: #64748b; margin-top: 8px; padding-left: 10px; }

            .gvs-bw-btn { width: 100%; background: <?php echo esc_attr($btn_color); ?>; color: #fff; border: none; border-radius: 8px; padding: 14px; font-size: 16px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; }
            .gvs-bw-error { display: none; color: #dc2626; font-size: 13px; margin-bottom: 12px; text-align: center; font-weight: 500; }

            /* High-Season Weekly Turnaround Notice */
            #custom-turnaround-notice {
                border: 2px solid #00478e;
                background-color: rgba(0, 71, 142, 0.03);
                color: #00478e;
                padding: 14px 16px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 500;
                line-height: 1.4;
                margin-top: 16px;
                width: 100%;
                box-sizing: border-box;
                text-align: center;
                opacity: 0;
                animation: gvsNoticeFadeIn 0.8s ease-out forwards;
            }
            @keyframes gvsNoticeFadeIn {
                from { opacity: 0; transform: translateY(-10px); }
                to { opacity: 1; transform: translateY(0); }
            }

            /* Universal Calendar Reset & Variables */
            .flatpickr-calendar { font-family: inherit !important; border-radius: 12px !important; box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important; border: 1px solid #e2e8f0 !important; background: #fff !important; box-sizing: border-box !important; }
            .flatpickr-calendar:not(.inline) { width: max-content !important; padding: 24px 45px !important; }
            
            .flatpickr-innerContainer, .flatpickr-rContainer { box-sizing: border-box !important; }
            .flatpickr-calendar:not(.inline) .flatpickr-innerContainer, 
            .flatpickr-calendar:not(.inline) .flatpickr-rContainer { width: max-content !important; overflow: visible !important; }

            .flatpickr-months { margin-bottom: 20px !important; position: relative !important; display: flex !important; gap: 24px !important; align-items: center !important; justify-content: center !important; }
            .flatpickr-month { width: 290px !important; display: flex !important; align-items: center !important; justify-content: center !important; }
            .flatpickr-months .flatpickr-prev-month, .flatpickr-months .flatpickr-next-month { border: 1px solid #cbd5e1 !important; border-radius: 6px !important; height: 32px !important; width: 32px !important; top: 50% !important; transform: translateY(-50%) !important; display: flex !important; align-items: center !important; justify-content: center !important; padding: 0 !important; color: #475569 !important; fill: #475569 !important; position: absolute !important; z-index: 10; cursor: pointer !important; }
            .flatpickr-months .flatpickr-prev-month:hover, .flatpickr-months .flatpickr-next-month:hover { background: #f8fafc !important; }
            .flatpickr-months .flatpickr-prev-month { left: 10px !important; } 
            .flatpickr-months .flatpickr-next-month { right: 10px !important; }
            
            /* Lock Month/Year Dropdowns Globally */
            .flatpickr-current-month { pointer-events: none !important; font-size: 15px !important; font-weight: 600 !important; color: #1e293b !important; position: static !important; width: auto !important; padding: 0 !important; height: auto !important; display: inline-block !important; }
            .flatpickr-monthDropdown-months { appearance: none !important; -webkit-appearance: none !important; -moz-appearance: none !important; background: transparent !important; border: none !important; color: #0f172a !important; font-weight: 700 !important; pointer-events: none !important; }
            .numInputWrapper span.arrowUp, .numInputWrapper span.arrowDown { display: none !important; }
            
            /* Universal Base Grid Formatting for Pop-up & Bottom Calendars */
            .flatpickr-weekdays { display: flex !important; width: max-content !important; gap: 24px !important; }
            .flatpickr-days { display: flex !important; width: max-content !important; border: none !important; gap: 24px !important; }
            
            .flatpickr-weekdaycontainer { display: grid !important; grid-template-columns: repeat(7, 38px) !important; width: 290px !important; min-width: 290px !important; max-width: 290px !important; padding: 0 !important; gap: 4px !important; justify-content: stretch !important; margin-bottom: 8px !important; box-sizing: border-box !important; }
            .flatpickr-weekday { color: #64748b !important; font-weight: 600 !important; font-size: 13px !important; text-align: center !important; width: 100% !important; flex: none !important; margin: 0 !important; }
            .dayContainer { width: 290px !important; min-width: 290px !important; max-width: 290px !important; display: grid !important; grid-template-columns: repeat(7, 38px) !important; gap: 4px !important; box-shadow: none !important; padding: 0 !important; justify-content: stretch !important; box-sizing: border-box !important; }
            
            /* Global Day Cell Styles */
            .flatpickr-day { 
                width: 38px !important; max-width: 38px !important; height: 38px !important; min-height: 38px !important;
                border-radius: 3px !important; border: 1px solid #1d2327 !important; margin: 0 !important; box-sizing: border-box !important; 
                display: flex !important; align-items: center !important; justify-content: center !important; 
                color: #1d2327 !important; background: <?php echo esc_attr($cal_avail); ?> !important; font-weight: 500 !important;
            }
            
            .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange, .flatpickr-day.selected.inRange, .flatpickr-day.startRange.inRange, .flatpickr-day.endRange.inRange { background: var(--gvs-btn-color, <?php echo esc_attr($btn_color); ?>) !important; border-color: var(--gvs-btn-color, <?php echo esc_attr($btn_color); ?>) !important; color: #fff !important; box-shadow: none !important; }
            .flatpickr-day.inRange, .flatpickr-day.prevMonthDay.inRange, .flatpickr-day.nextMonthDay.inRange, .flatpickr-day.today.inRange { background: #f1f5f9 !important; border-color: #1d2327 !important; box-shadow: none !important; color: #1d2327 !important; }
            .flatpickr-day:hover:not(.flatpickr-disabled) { background: #e2e8f0 !important; color: #1e293b !important; }
            
            /* Global Blocked Styles */
            .flatpickr-day.flatpickr-disabled, .flatpickr-day.flatpickr-disabled:hover { 
                background: <?php echo esc_attr($cal_unavail); ?> !important; 
                color: #fff !important; 
                border-color: <?php echo esc_attr($cal_unavail); ?> !important; 
                cursor: not-allowed !important; 
                text-decoration: none !important; 
            }
            
            /* Global Turnday Highlight Styles (Inline Full Availability Calendar) */
            .flatpickr-day.gvs-turnday-cell { 
                box-shadow: inset 0 0 0 2px <?php echo esc_attr($cal_turnday); ?> !important; color: <?php echo esc_attr($cal_turnday); ?> !important; font-weight: 700 !important; z-index: 2; border-color: <?php echo esc_attr($cal_turnday); ?> !important;
            }
            .flatpickr-day.flatpickr-disabled.gvs-turnday-cell { 
                box-shadow: inset 0 0 0 2px <?php echo esc_attr($cal_turnday); ?> !important; color: #fff !important; border-color: <?php echo esc_attr($cal_turnday); ?> !important;
            }

            /* High-Season Turnaround Overlays (Sidebar Booking Picker: June 19 - Sept 6) */
            .flatpickr-day.gvs-turnaround-valid {
                box-shadow: inset 0 0 0 2px #00478e !important;
            }
            .flatpickr-day.gvs-turnaround-valid.flatpickr-disabled,
            .flatpickr-day.gvs-turnaround-valid.prevMonthDay,
            .flatpickr-day.gvs-turnaround-valid.nextMonthDay {
                box-shadow: inset 0 0 0 2px rgba(0, 71, 142, 0.4) !important;
            }
            /* Only apply faded strikethrough to AVAILABLE non-turnaround days so booked yellow dates stay readable */
            .flatpickr-day.gvs-turnaround-blocked:not(.flatpickr-disabled):not(.inRange):not(.selected):not(.startRange):not(.endRange) {
                text-decoration: line-through !important;
                opacity: 0.45 !important;
                cursor: not-allowed !important;
                background: transparent !important;
                border-color: transparent !important;
                color: #1d2327 !important;
            }
            .flatpickr-day.gvs-turnaround-blocked.flatpickr-disabled {
                cursor: not-allowed !important;
            }
            /* Turnover Day: Check-out allowed on the check-in day of the next booking */
            .flatpickr-day.gvs-checkout-only:not(.selected):not(.endRange) {
                background: linear-gradient(135deg, <?php echo esc_attr($cal_avail); ?> 50%, <?php echo esc_attr($cal_unavail); ?> 50%) !important;
                color: #1d2327 !important;
                border-color: #00478e !important;
                box-shadow: inset 0 0 0 2px #00478e !important;
                font-weight: 700 !important;
                cursor: pointer !important;
                opacity: 1 !important;
                text-decoration: none !important;
            }
            .flatpickr-day.gvs-checkout-only:not(.selected):not(.endRange):hover {
                filter: brightness(0.95);
            }

            /* Lower Inline Calendar: Strictly View-Only + Slight Fade on High-Season Restricted Days */
            .gvs-cal-group .flatpickr-day {
                cursor: default !important;
                user-select: none !important;
            }
            .gvs-cal-group .flatpickr-day:hover:not(.flatpickr-disabled) {
                background: <?php echo esc_attr($cal_avail); ?> !important;
                color: #1d2327 !important;
            }
            .gvs-cal-group .flatpickr-day.gvs-turnday-cell:hover:not(.flatpickr-disabled) {
                color: <?php echo esc_attr($cal_turnday); ?> !important;
            }
            .gvs-cal-group .flatpickr-day.gvs-inline-restricted:not(.flatpickr-disabled),
            .gvs-cal-group .flatpickr-day.gvs-inline-restricted:not(.flatpickr-disabled):hover {
                opacity: 0.58 !important;
                background: #f8fafc !important;
                border-color: #cbd5e1 !important;
                color: #64748b !important;
            }

            /* Floating Hover Tooltip (Always Stacked Above Flatpickr) */
            #gvs-turnaround-tooltip {
                position: fixed !important;
                transform: translate(-50%, -100%);
                background-color: #1f2937;
                color: #ffffff;
                padding: 8px 12px;
                border-radius: 6px;
                font-size: 13px;
                font-weight: 500;
                letter-spacing: 0.3px;
                white-space: nowrap;
                z-index: 2147483647 !important;
                pointer-events: none;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.15), 0 2px 4px rgba(0, 0, 0, 0.12);
                opacity: 0;
                visibility: hidden;
                transition: opacity 0.12s ease;
            }
            #gvs-turnaround-tooltip.visible {
                opacity: 1;
                visibility: visible;
            }
            #gvs-turnaround-tooltip::after {
                content: "";
                position: absolute;
                top: 100%;
                left: 50%;
                transform: translateX(-50%);
                border-width: 6px;
                border-style: solid;
                border-color: #1f2937 transparent transparent transparent;
            }
            #gvs-turnaround-tooltip.tooltip-below {
                transform: translate(-50%, 0);
            }
            #gvs-turnaround-tooltip.tooltip-below::after {
                top: auto;
                bottom: 100%;
                border-color: transparent transparent #1f2937 transparent;
            }
            
            /* Specific Gap Settings for Sidebar Pop-up vs Inline Calendars */
            .flatpickr-calendar:not(.inline) { width: max-content !important; max-width: 95vw !important; min-width: 660px !important; white-space: nowrap !important; }
            @media (max-width: 768px) {
                .flatpickr-calendar:not(.inline) { min-width: 0 !important; width: auto !important; }
            }
            .flatpickr-calendar:not(.inline) .flatpickr-months,
            .flatpickr-calendar:not(.inline) .flatpickr-weekdays,
            .flatpickr-calendar:not(.inline) .flatpickr-days { gap: 40px !important; justify-content: center !important; }
            
            /* Advanced 2-Instance Inline Calendar CSS */
            .gvs-cal-nav-row { display: flex; justify-content: space-between; align-items: center; width: 100%; position: relative; z-index: 10; margin-bottom: -35px; }
            .gvs-custom-cal-btn { background: #fff; border: 1px solid #cbd5e1; border-radius: 4px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #475569; transition: background 0.2s; }
            .gvs-custom-cal-btn:hover { background: #f8fafc; }
            .gvs-custom-cal-btn i { font-size: 16px; font-weight: bold; }
            
            .gvs-calendars-wrapper { display: flex; flex-direction: column; width: 100%; max-width: 100%; margin-top: 20px; }
            .gvs-cal-group { width: 100%; max-width: 100%; display: block; }
            
            /* Hide default arrows to prevent conflicts */
            .gvs-cal-group .flatpickr-prev-month, .gvs-cal-group .flatpickr-next-month { display: none !important; }
            
            /* Flatten Flatpickr nested wrappers for full-width grid control */
            .gvs-cal-group .flatpickr-calendar.inline { width: 100% !important; max-width: 100% !important; border: none !important; box-shadow: none !important; padding: 0 !important; background: transparent !important; }
            .gvs-cal-group .flatpickr-innerContainer, .gvs-cal-group .flatpickr-rContainer { display: block !important; width: 100% !important; max-width: 100% !important; overflow: hidden !important; }
            
            /* Force inline grids to wrap correctly based on screen size */
            .gvs-cal-group .flatpickr-months,
            .gvs-cal-group .flatpickr-weekdays,
            .gvs-cal-group .flatpickr-days {
                display: grid !important;
                grid-template-columns: repeat(1, 1fr) !important;
                gap: 40px !important;
                width: 100% !important;
                max-width: 100% !important;
                border: none !important;
            }
            .gvs-cal-group .flatpickr-months { margin-bottom: 5px !important; }
            
            @media (min-width: 600px) {
                .gvs-cal-group .flatpickr-months,
                .gvs-cal-group .flatpickr-weekdays,
                .gvs-cal-group .flatpickr-days { grid-template-columns: repeat(2, 1fr) !important; }
            }
            @media (min-width: 900px) {
                .gvs-cal-group .flatpickr-months,
                .gvs-cal-group .flatpickr-weekdays,
                .gvs-cal-group .flatpickr-days { grid-template-columns: repeat(3, 1fr) !important; }
            }
            
            /* Ensure children fill the grid cells */
            .gvs-cal-group .flatpickr-month,
            .gvs-cal-group .flatpickr-weekdaycontainer,
            .gvs-cal-group .dayContainer {
                width: 100% !important; max-width: 100% !important; min-width: 0 !important;
                box-sizing: border-box !important; padding: 0 !important;
            }
            
            .gvs-calendar-legend { display: flex; gap: 20px; justify-content: center; margin-top: 10px; font-size: 14px; font-weight: 600; color: #0f172a; flex-wrap: wrap; }
            .gvs-legend-item { display: flex; align-items: center; gap: 8px; }
            .gvs-legend-box { width: 16px; height: 16px; border-radius: 2px; }
            .gvs-legend-box.available { background: <?php echo esc_attr($cal_avail); ?>; border: 1px solid #1d2327; }
            .gvs-legend-box.unavailable { background: <?php echo esc_attr($cal_unavail); ?>; border: 1px solid <?php echo esc_attr($cal_unavail); ?>; }
            .gvs-legend-box.turnday { border: 2px solid <?php echo esc_attr($cal_turnday); ?>; background: <?php echo esc_attr($cal_avail); ?>; }

            @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
            <?php echo $unit_additional_css; ?>
        </style>

        <div class="gvs-unit-wrap">
            <div class="gvs-unit-slider-wrapper">
                <div class="swiper swiper-main">
                    <div class="swiper-wrapper">
                        <?php foreach($images as $img): ?>
                            <div class="swiper-slide"><img src="<?php echo esc_url($img); ?>" alt="Property Image" loading="lazy" /></div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($images) > 1): ?>
                        <div class="swiper-button-next"></div><div class="swiper-button-prev"></div>
                    <?php endif; ?>
                </div>

                <?php if (count($images) > 1): ?>
                <div class="swiper swiper-thumbs">
                    <div class="swiper-wrapper">
                        <?php foreach($images as $img): ?>
                            <div class="swiper-slide"><img src="<?php echo esc_url($img); ?>" alt="Thumbnail" loading="lazy" /></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="gvs-unit-content-grid">
                <div class="gvs-unit-main">
                    <div class="gvs-unit-breadcrumbs">
                        <a href="<?php echo esc_url(home_url('/')); ?>">Home</a> <i class="ph ph-caret-right"></i> <?php echo esc_html($property['title']); ?>
                    </div>
                    <h1 class="gvs-unit-title"><?php echo esc_html($property['title']); ?></h1>
                    
                    <?php 
                    $needs_divider = false;

                    // 1. DESCRIPTION & EXTENDED TEXT GROUP
                    echo '<div class="gvs-unit-description-group">';
                    if ($show_desc && !empty($property['description'])) {
                        echo '<h3 class="gvs-unit-section-title">Description</h3>';
                        echo '<div class="gvs-expandable-text" id="gvs-desc-content">' . esc_html($property['description']) . '</div>';
                        echo '<button class="gvs-show-all-btn" data-target="gvs-desc-content" onclick="toggleExpand(\'gvs-desc-content\', this)">Show all</button>';
                    }
                    if ($show_space && !empty($public_desc['space'])) {
                        echo '<h3 class="gvs-unit-section-title">The Space</h3>';
                        echo '<div class="gvs-expandable-text" id="gvs-space-content">' . esc_html($public_desc['space']) . '</div>';
                        echo '<button class="gvs-show-all-btn" data-target="gvs-space-content" onclick="toggleExpand(\'gvs-space-content\', this)">Show all</button>';
                    }
                    if ($show_access && !empty($public_desc['access'])) {
                        echo '<h3 class="gvs-unit-section-title">Guest Access</h3>';
                        echo '<div class="gvs-expandable-text" id="gvs-access-content">' . esc_html($public_desc['access']) . '</div>';
                        echo '<button class="gvs-show-all-btn" data-target="gvs-access-content" onclick="toggleExpand(\'gvs-access-content\', this)">Show all</button>';
                    }
                    if ($show_interaction && !empty($public_desc['interaction'])) {
                        echo '<h3 class="gvs-unit-section-title">Interaction with Guests</h3>';
                        echo '<div class="gvs-expandable-text" id="gvs-interaction-content">' . esc_html($public_desc['interaction']) . '</div>';
                        echo '<button class="gvs-show-all-btn" data-target="gvs-interaction-content" onclick="toggleExpand(\'gvs-interaction-content\', this)">Show all</button>';
                    }
                    if ($show_notes && !empty($public_desc['notes'])) {
                        echo '<h3 class="gvs-unit-section-title">Other Notes</h3>';
                        echo '<div class="gvs-expandable-text" id="gvs-notes-content">' . esc_html($public_desc['notes']) . '</div>';
                        echo '<button class="gvs-show-all-btn" data-target="gvs-notes-content" onclick="toggleExpand(\'gvs-notes-content\', this)">Show all</button>';
                    }
                    if ($show_neighborhood && !empty($public_desc['neighborhood'])) {
                        echo '<h3 class="gvs-unit-section-title">Neighborhood</h3>';
                        echo '<div class="gvs-expandable-text" id="gvs-neighborhood-content">' . esc_html($public_desc['neighborhood']) . '</div>';
                        echo '<button class="gvs-show-all-btn" data-target="gvs-neighborhood-content" onclick="toggleExpand(\'gvs-neighborhood-content\', this)">Show all</button>';
                    }
                    if ($show_transit && !empty($public_desc['transit'])) {
                        echo '<h3 class="gvs-unit-section-title">Transit</h3>';
                        echo '<div class="gvs-expandable-text" id="gvs-transit-content">' . esc_html($public_desc['transit']) . '</div>';
                        echo '<button class="gvs-show-all-btn" data-target="gvs-transit-content" onclick="toggleExpand(\'gvs-transit-content\', this)">Show all</button>';
                    }
                    if ($show_directions && !empty($directions)) {
                        echo '<h3 class="gvs-unit-section-title">Directions</h3>';
                        echo '<div class="gvs-expandable-text" id="gvs-directions-content">' . esc_html($directions) . '</div>';
                        echo '<button class="gvs-show-all-btn" data-target="gvs-directions-content" onclick="toggleExpand(\'gvs-directions-content\', this)">Show all</button>';
                    }
                    if ($show_house_rules && !empty($public_desc['houseRules'])) {
                        echo '<h3 class="gvs-unit-section-title">House Rules</h3>';
                        echo '<div class="gvs-expandable-text" id="gvs-rules-content">' . esc_html($public_desc['houseRules']) . '</div>';
                        echo '<button class="gvs-show-all-btn" data-target="gvs-rules-content" onclick="toggleExpand(\'gvs-rules-content\', this)">Show all</button>';
                    }
                    echo '</div>'; // End Description Group
                    
                    echo '<div class="gvs-unit-divider"></div>';

                    // 2. CHECK-IN TIMES
                    if ($show_times) {
                        $checkIn = isset($property['checkInTime']) ? esc_html($property['checkInTime']) : '04:00 PM';
                        $checkOut = isset($property['checkOutTime']) ? esc_html($property['checkOutTime']) : '10:00 AM';
                        echo '<div>';
                        echo '<h4 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 8px 0;">Check in and out</h4>';
                        echo '<div style="font-size: 15px; color: #475569; margin-bottom: 4px;">Check in: ' . $checkIn . '</div>';
                        echo '<div style="font-size: 15px; color: #475569;">Check out: ' . $checkOut . '</div>';
                        echo '</div>';
                        $needs_divider = true;
                    }

                    // 3. PROPERTY FEATURES (Beds, Baths, Guests, Type)
                    if ($show_features) {
                        if ($needs_divider) echo '<div class="gvs-unit-divider"></div>';
                        ?>
                        <h3 class="gvs-unit-section-title">Property Features</h3>
                        <div class="gvs-unit-features">
                            <div class="gvs-unit-feature-item"><i class="ph ph-users"></i><div class="gvs-unit-feature-text"><?php echo (int)$property['accommodates']; ?> Guests</div></div>
                            <div class="gvs-unit-feature-item"><i class="ph ph-bed"></i><div class="gvs-unit-feature-text"><?php echo (int)$property['bedrooms']; ?> Bedrooms</div></div>
                            <?php if ($show_beds && $total_beds > 0): ?>
                                <div class="gvs-unit-feature-item"><i class="ph ph-bed"></i><div class="gvs-unit-feature-text"><?php echo (int)$total_beds; ?> Beds</div></div>
                            <?php endif; ?>
                            <div class="gvs-unit-feature-item"><i class="ph ph-bathtub"></i><div class="gvs-unit-feature-text"><?php echo (float)$property['bathrooms']; ?> Bathrooms</div></div>
                            <?php if ($show_property_type && !empty($property['type'])): ?>
                                <div class="gvs-unit-feature-item"><i class="ph ph-house"></i><div class="gvs-unit-feature-text"><?php echo esc_html($property['type']); ?></div></div>
                            <?php endif; ?>
                        </div>
                        <?php
                        $needs_divider = true;
                    }

                    // 4. BOOKING POLICIES (Min/Max Nights & Cancellation)
                    if (($show_min_max_nights && ($minNights || $maxNights)) || ($show_cancel_policy && !empty($cancellation))) {
                        if ($needs_divider) echo '<div class="gvs-unit-divider"></div>';
                        echo '<h3 class="gvs-unit-section-title">Booking Policies</h3>';
                        
                        if ($show_min_max_nights && ($minNights || $maxNights)) {
                            echo '<div style="margin-bottom: 15px;">';
                            if ($minNights) echo '<div style="font-size: 15px; color: #475569; margin-bottom: 4px;"><strong>Minimum Stay:</strong> ' . esc_html($minNights) . ' nights</div>';
                            if ($maxNights) echo '<div style="font-size: 15px; color: #475569;"><strong>Maximum Stay:</strong> ' . esc_html($maxNights) . ' nights</div>';
                            echo '</div>';
                        }
                        
                        if ($show_cancel_policy && !empty($cancellation)) {
                            echo '<div style="font-size: 15px; color: #475569;"><strong>Cancellation Policy:</strong><br>';
                            echo '<div class="gvs-expandable-text" id="gvs-cancellation-content">' . esc_html($cancellation) . '</div>';
                            echo '<button class="gvs-show-all-btn" data-target="gvs-cancellation-content" onclick="toggleExpand(\'gvs-cancellation-content\', this)">Show all</button>';
                            echo '</div>';
                        }
                        $needs_divider = true;
                    }

                    // 5. AMENITIES (Categorized Grid)
                    if ($show_amenities && !empty($amenity_groups)) {
                        if ($needs_divider) echo '<div class="gvs-unit-divider"></div>';
                        echo '<h3 class="gvs-unit-section-title">Amenities</h3>';
                        
                        echo '<div class="gvs-expandable-wrapper" id="gvs-all-amenities-content">';
                        echo '<div class="gvs-amenities-masonry">';
                        
                        foreach ($amenity_groups as $cat_name => $am_items) {
                            echo '<div class="gvs-amenity-group-wrapper">';
                            echo '<h4 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 12px 0;">' . esc_html($cat_name) . '</h4>';
                            echo '<div class="gvs-amenity-group-items">';
                            foreach ($am_items as $am) {
                                $icon_class = !empty($custom_icons[$am]) ? $custom_icons[$am] : ($api_engine ? $api_engine->get_default_icon_class_for_amenity($am) : 'ph-star');
                                echo '<div class="gvs-unit-am-item"><i class="ph ' . esc_attr($icon_class) . '"></i> ' . esc_html($am) . '</div>';
                            }
                            echo '</div>';
                            echo '</div>';
                        }
                        
                        echo '</div>'; // End masonry
                        echo '</div>'; // End expandable wrapper
                        
                        echo '<button class="gvs-show-all-btn" data-target="gvs-all-amenities-content" onclick="toggleExpand(\'gvs-all-amenities-content\', this)">Show all</button>';
                        $needs_divider = true;
                    }
                    
                    // 6. CUSTOM FIELDS
                    if ($show_custom_fields && !empty($custom_fields) && is_array($custom_fields)) {
                        if ($needs_divider) echo '<div class="gvs-unit-divider"></div>';
                        echo '<h3 class="gvs-unit-section-title">Additional Details</h3>';
                        echo '<div class="gvs-expandable-wrapper" id="gvs-cf-grid-wrap">';
                        echo '<div class="gvs-custom-fields-grid">';
                        foreach($custom_fields as $cf) {
                            $name = $cf['name'] ?? ($cf['title'] ?? 'Detail');
                            $val = $cf['value'] ?? '';
                            if (empty($val) || is_array($val)) continue;
                            echo '<div class="gvs-cf-item"><strong>' . esc_html($name) . ':</strong> ' . esc_html($val) . '</div>';
                        }
                        echo '</div>';
                        echo '</div>';
                        echo '<button class="gvs-show-all-btn" data-target="gvs-cf-grid-wrap" onclick="toggleExpand(\'gvs-cf-grid-wrap\', this)">Show all</button>';
                        $needs_divider = true;
                    }
                    ?>
                </div>

                <div class="gvs-unit-sidebar">
                    <div class="gvs-booking-widget">
                        <div style="font-size: 22px; font-weight: 700; color: #0f172a; margin-bottom: 20px; line-height: 1.2;"><?php echo esc_html($property['title']); ?></div>
                        
                        <div class="gvs-bw-input-wrap">
                            <div class="gvs-bw-dates" id="gvs-unit-date-trigger">
                                <div class="gvs-bw-date-box"><span class="gvs-bw-label">Check-in</span><input type="text" id="gvs-unit-checkin" class="gvs-bw-input" placeholder="Add dates" readonly></div>
                                <div class="gvs-bw-date-box"><span class="gvs-bw-label">Check-out</span><input type="text" id="gvs-unit-checkout" class="gvs-bw-input" placeholder="Add dates" readonly></div>
                            </div>
                            <div class="gvs-bw-guests">
                                <span class="gvs-bw-label">Guests</span>
                                <select id="gvs-unit-guests" class="gvs-bw-input">
                                    <?php for($i=1; $i<=$max_guests; $i++) echo "<option value='$i'>$i " . ($i == 1 ? 'guest' : 'guests') . "</option>"; ?>
                                </select>
                            </div>
                        </div>

                        <div id="gvs-quote-breakdown" class="gvs-quote-breakdown">
                            <div class="gvs-quote-loader-overlay" id="gvs-quote-loader-overlay">
                                <svg class="gvs-bw-loader" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="<?php echo esc_attr($btn_color); ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="animation: spin 1s linear infinite;"><path d="M21 12a9 9 0 1 1-6.219-8.56"></path></svg>
                            </div>
                            <div class="gvs-quote-grid">
                                <div class="gvs-quote-item"><span>Check In</span><strong id="gvs-q-in">-</strong></div>
                                <div class="gvs-quote-item"><span>Check Out</span><strong id="gvs-q-out">-</strong></div>
                                <div class="gvs-quote-item"><span>Nights</span><strong id="gvs-q-nights">-</strong></div>
                                <div class="gvs-quote-item"><span>Guests</span><strong id="gvs-q-guests">1</strong></div>
                            </div>
                            <div class="gvs-quote-divider"></div>
                            <div>
                                <div class="gvs-coupon-header" id="gvs-coupon-trigger">I have a coupon <svg id="gvs-coupon-arrow" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg></div>
                                <div class="gvs-coupon-content" id="gvs-coupon-content">
                                    <div class="gvs-coupon-input-wrap">
                                        <input type="text" id="gvs-coupon-input" class="gvs-coupon-input" placeholder="Coupon code">
                                        <button type="button" id="gvs-coupon-apply" class="gvs-coupon-btn">Apply</button>
                                    </div>
                                </div>
                            </div>
                            <div class="gvs-quote-divider"></div>
                            <div class="gvs-quote-line" style="margin-bottom: 8px;"><span>Subtotal</span><strong id="gvs-q-sub">-</strong></div>
                            
                            <div class="gvs-quote-accordion-wrapper" id="gvs-q-fees-wrap" style="display:none;">
                                <div class="gvs-quote-line gvs-quote-accordion-header" onclick="this.parentElement.classList.toggle('open')">
                                    <span style="display:flex; align-items:center; cursor:pointer;">Fees <svg style="width:14px; margin-left:4px; transition:transform 0.2s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"></path></svg></span>
                                    <strong id="gvs-q-fees">-</strong>
                                </div>
                                <div class="gvs-quote-accordion-content" id="gvs-q-fees-list"></div>
                            </div>
                            
                            <div class="gvs-quote-line" id="gvs-q-pretax-row" style="margin-bottom: 8px;"><span>Subtotal before taxes</span><strong id="gvs-q-pretax">-</strong></div>
                            <div class="gvs-quote-divider" id="gvs-q-pretax-div"></div>
                            
                            <div class="gvs-quote-accordion-wrapper" id="gvs-q-taxes-wrap" style="display:none;">
                                <div class="gvs-quote-line gvs-quote-accordion-header" onclick="this.parentElement.classList.toggle('open')">
                                    <span style="display:flex; align-items:center; cursor:pointer;">Taxes <svg style="width:14px; margin-left:4px; transition:transform 0.2s;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"></path></svg></span>
                                    <strong id="gvs-q-taxes">-</strong>
                                </div>
                                <div class="gvs-quote-accordion-content" id="gvs-q-taxes-list"></div>
                            </div>
                            <div class="gvs-quote-divider" id="gvs-q-taxes-div"></div>
                            <div class="gvs-quote-total"><span>Total</span><strong id="gvs-q-tot">-</strong></div>
                        </div>
                        
                        <div id="gvs-bw-error" class="gvs-bw-error"></div>
                        <button type="button" id="gvs-unit-book-btn" class="gvs-bw-btn" disabled style="background: #cbd5e1; cursor: not-allowed;"><span class="gvs-bw-btn-text">Book</span></button>

                        <?php if ($turnday_index !== null && $turnday_val !== ''): ?>
                        <div id="custom-turnaround-notice">
                            This cottage has a weekly rental cycle of <strong style="margin: 0 4px;"><?php echo esc_html($turnday_val); ?> to <?php echo esc_html($turnday_val); ?></strong> during the high season.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div> <!-- End Main Content Grid -->
            
            <!-- Full Width Elements Container -->
            <div class="gvs-unit-full-width">
                <?php 
                // 7. FULL AVAILABILITY CALENDAR (Moved out of grid)
                if ($show_full_calendar) {
                    ?>
                    <div class="gvs-unit-divider" style="margin-top: 0;"></div>
                    <div class="gvs-cal-nav-row">
                        <h3 class="gvs-unit-section-title" style="margin: 0;">Availability</h3>
                        <div style="display: flex; gap: 10px;">
                            <button class="gvs-custom-cal-btn" id="gvs-cal-nav-prev" aria-label="Previous months"><i class="ph ph-caret-left"></i></button>
                            <button class="gvs-custom-cal-btn" id="gvs-cal-nav-next" aria-label="Next months"><i class="ph ph-caret-right"></i></button>
                        </div>
                    </div>
                    
                    <div class="gvs-calendars-wrapper">
                        <div class="gvs-cal-group" id="gvs-cal-part-1-wrap"><input type="text" id="gvs-cal-part-1" style="display:none;"></div>
                        <div class="gvs-cal-group" id="gvs-cal-part-2-wrap"><input type="text" id="gvs-cal-part-2" style="display:none;"></div>
                    </div>
                    
                    <div class="gvs-calendar-legend" id="gvs-calendar-legend">
                        <div class="gvs-legend-item"><span class="gvs-legend-box available"></span> Available</div>
                        <div class="gvs-legend-item"><span class="gvs-legend-box unavailable"></span> Not Available</div>
                        <?php if ($turnday_val): ?>
                        <div class="gvs-legend-item" id="gvs-legend-turnday"><span class="gvs-legend-box turnday"></span> <?php echo esc_html(substr($turnday_val, 0, 3) . ' - ' . substr($turnday_val, 0, 3)); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php
                }

                // 8. MAP (Moved out of grid)
                if ($show_map && !empty($property['city']) && !empty($property['country'])) {
                    echo '<div class="gvs-unit-divider"></div>';
                    ?>
                    <h3 class="gvs-unit-section-title">Location</h3>
                    <div class="gvs-unit-map-wrapper">
                        <iframe width="100%" height="100%" frameborder="0" scrolling="no" marginheight="0" marginwidth="0" src="https://maps.google.com/maps?q=<?php echo urlencode(trim($property['city']) . ', ' . trim($property['country'])); ?>&t=&z=13&ie=UTF8&iwloc=&output=embed"></iframe>
                    </div>
                    <?php
                }
                ?>
            </div> <!-- End Full Width Section -->
        </div> <!-- End Main Unit Wrap -->

        <div id="gvs-lightbox" class="gvs-lightbox">
            <span class="gvs-lightbox-close">&times;</span>
            <span class="gvs-lightbox-nav gvs-lightbox-prev"><i class="ph ph-caret-left"></i></span>
            <img class="gvs-lightbox-content" id="gvs-lightbox-img" src="" alt="Full Screen Property Image">
            <span class="gvs-lightbox-nav gvs-lightbox-next"><i class="ph ph-caret-right"></i></span>
        </div>

        <script>
            // Seamless Integration with the "For You" Recommendation Engine
            (function() {
                try {
                    const GVS_KEY = 'gvs_user_profile';
                    const data = localStorage.getItem(GVS_KEY);
                    const profile = data ? JSON.parse(data) : { searches: [], viewed_units: [] };
                    const currentId = <?php echo json_encode($property['id']); ?>;
                    profile.viewed_units = (profile.viewed_units || []).filter(id => id !== currentId);
                    profile.viewed_units.unshift(currentId);
                    if (profile.viewed_units.length > 20) profile.viewed_units.pop();
                    localStorage.setItem(GVS_KEY, JSON.stringify(profile));
                } catch(e) {}
            })();

            function toggleExpand(id, btn) {
                const el = document.getElementById(id);
                el.classList.toggle('expanded');
                btn.innerHTML = el.classList.contains('expanded') ? 'Show less' : 'Show all';
            }

            document.addEventListener('DOMContentLoaded', () => {
                const maxThumbs = <?php echo esc_js($thumb_count); ?>;
                const allGalleryImages = <?php echo json_encode($images); ?>;
                let currentLightboxIndex = 0;

                // Cleanup unused "Show All" buttons smoothly
                setTimeout(() => {
                    document.querySelectorAll('.gvs-show-all-btn').forEach(btn => {
                        const targetId = btn.getAttribute('data-target');
                        if (targetId) {
                            const el = document.getElementById(targetId);
                            if (el && el.scrollHeight <= el.clientHeight + 2) {
                                btn.style.display = 'none';
                            }
                        }
                    });
                }, 300);

                if (document.querySelector('.swiper-thumbs')) {
                    var swiperThumbs = new Swiper(".swiper-thumbs", {
                        spaceBetween: 10, slidesPerView: 4, freeMode: true, watchSlidesProgress: true,
                        breakpoints: { 640: { slidesPerView: 5 }, 1024: { slidesPerView: Math.min(6, maxThumbs) }, 1200: { slidesPerView: maxThumbs } }
                    });
                }
                var swiperMain = new Swiper(".swiper-main", {
                    spaceBetween: 10,
                    observer: true,
                    observeParents: true,
                    navigation: { nextEl: ".swiper-button-next", prevEl: ".swiper-button-prev" },
                    thumbs: { swiper: (typeof swiperThumbs !== 'undefined') ? swiperThumbs : null }
                });

                const lightbox = document.getElementById('gvs-lightbox');
                const lightboxImg = document.getElementById('gvs-lightbox-img');
                const closeBtn = document.querySelector('.gvs-lightbox-close');
                const prevBtn = document.querySelector('.gvs-lightbox-prev');
                const nextBtn = document.querySelector('.gvs-lightbox-next');

                function updateLightboxImage(index) {
                    if (index >= allGalleryImages.length) currentLightboxIndex = 0;
                    else if (index < 0) currentLightboxIndex = allGalleryImages.length - 1;
                    else currentLightboxIndex = index;
                    lightboxImg.src = allGalleryImages[currentLightboxIndex];
                }

                document.querySelectorAll('.swiper-main .swiper-slide img').forEach((img, index) => {
                    img.addEventListener('click', function() {
                        currentLightboxIndex = index;
                        updateLightboxImage(currentLightboxIndex);
                        lightbox.classList.add('active');
                        document.body.style.overflow = 'hidden'; 
                    });
                });

                function closeLightbox() {
                    lightbox.classList.remove('active');
                    setTimeout(() => lightboxImg.src = '', 300); 
                    document.body.style.overflow = '';
                }

                if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
                if (prevBtn) prevBtn.addEventListener('click', (e) => { e.stopPropagation(); updateLightboxImage(currentLightboxIndex - 1); });
                if (nextBtn) nextBtn.addEventListener('click', (e) => { e.stopPropagation(); updateLightboxImage(currentLightboxIndex + 1); });
                if (lightbox) lightbox.addEventListener('click', (e) => { if (e.target === lightbox) closeLightbox(); });
                document.addEventListener('keydown', (e) => {
                    if (!lightbox || !lightbox.classList.contains('active')) return;
                    if (e.key === 'Escape') closeLightbox();
                    if (e.key === 'ArrowLeft') updateLightboxImage(currentLightboxIndex - 1);
                    if (e.key === 'ArrowRight') updateLightboxImage(currentLightboxIndex + 1);
                });
            });

            function loadUnitFlatpickr(callback) {
                if (window.flatpickr) { callback(); return; }
                const link = document.createElement('link'); link.rel = 'stylesheet'; link.href = 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css'; document.head.appendChild(link);
                const script = document.createElement('script'); script.id = 'flatpickr-script'; script.src = 'https://cdn.jsdelivr.net/npm/flatpickr'; script.onload = callback; document.head.appendChild(script);
            }

            document.addEventListener('DOMContentLoaded', () => {
                const trigger = document.getElementById('gvs-unit-date-trigger');
                const checkin = document.getElementById('gvs-unit-checkin');
                const checkout = document.getElementById('gvs-unit-checkout');
                const guests = document.getElementById('gvs-unit-guests');
                
                const btn = document.getElementById('gvs-unit-book-btn');
                const errorMsg = document.getElementById('gvs-bw-error');
                const quoteBox = document.getElementById('gvs-quote-breakdown');
                const quoteLoader = document.getElementById('gvs-quote-loader-overlay');
                
                const qIn = document.getElementById('gvs-q-in');
                const qOut = document.getElementById('gvs-q-out');
                const qNights = document.getElementById('gvs-q-nights');
                const qGuests = document.getElementById('gvs-q-guests');
                const qSub = document.getElementById('gvs-q-sub');
                const qPretax = document.getElementById('gvs-q-pretax');
                const qTotal = document.getElementById('gvs-q-tot');

                const couponTrigger = document.getElementById('gvs-coupon-trigger');
                const couponContent = document.getElementById('gvs-coupon-content');
                const couponArrow = document.getElementById('gvs-coupon-arrow');
                const couponInput = document.getElementById('gvs-coupon-input');
                const couponApply = document.getElementById('gvs-coupon-apply');

                const primaryBtnColor = '<?php echo esc_js($btn_color); ?>';
                const currencySetting = '<?php echo esc_js($currency_mode); ?>';
                const ajaxUrl = <?php echo json_encode(admin_url('admin-ajax.php')); ?>;
                const unitId = <?php echo json_encode($property['id']); ?>;

                const urlParams = new URLSearchParams(window.location.search);
                const preCheckin = urlParams.get('gvs_checkin');
                const preCheckout = urlParams.get('gvs_checkout');
                const preGuests = urlParams.get('gvs_guests');

                if (preGuests && guests.querySelector(`option[value="${preGuests}"]`)) {
                    guests.value = preGuests;
                }

                let fp = null;
                const fpAnchor = document.createElement('input');
                fpAnchor.type = 'text'; fpAnchor.style.position = 'absolute'; fpAnchor.style.visibility = 'hidden'; fpAnchor.style.width = '0'; fpAnchor.style.height = '0';
                checkin.parentNode.appendChild(fpAnchor);
                
                // Expose turnaround day state so both sidebar and inline calendars stay in sync
                let fpInline1 = null;
                let fpInline2 = null;
                const fpInlineAnchor1 = document.getElementById('gvs-cal-part-1');
                const fpInlineAnchor2 = document.getElementById('gvs-cal-part-2');

                const turnaroundFieldId = '6a4e6a74b118f40015606e46';
                const turnaroundDaysByIndex = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                let targetDay = <?php echo ($turnday_index !== null) ? (int) $turnday_index : 'null'; ?>;
                let mappedTurnaroundDay = <?php echo ($turnday_index !== null && $turnday_val !== '') ? json_encode($turnday_val) : 'null'; ?>;

                // Shared live calendar state (blocked nights + daily nightly prices)
                let blockedSet = new Set();
                let sortedBlocked = [];
                let dailyPrices = {};
                let calCurrency = 'CAD';

                function toYMD(date) {
                    if (!(date instanceof Date) || isNaN(date)) return '';
                    const y = date.getFullYear();
                    const m = String(date.getMonth() + 1).padStart(2, '0');
                    const d = String(date.getDate()).padStart(2, '0');
                    return `${y}-${m}-${d}`;
                }

                function isHighSeason(date) {
                    if (!(date instanceof Date) || isNaN(date)) return false;
                    const month = date.getMonth() + 1; // 1–12
                    const day = date.getDate();        // 1–31
                    return (month === 6 && day >= 19)
                        || month === 7
                        || month === 8
                        || (month === 9 && day <= 6);
                }

                function getNextBlockedAfter(startYmd) {
                    if (!startYmd || !sortedBlocked.length) return null;
                    for (let i = 0; i < sortedBlocked.length; i++) {
                        if (sortedBlocked[i] > startYmd) return sortedBlocked[i];
                    }
                    return null;
                }

                function formatNightlyPrice(amount, curr) {
                    let c = (currencySetting !== 'auto' && currencySetting !== 'hidden') ? currencySetting : (curr || 'CAD');
                    const isWhole = Math.abs(amount - Math.round(amount)) < 0.005;
                    return new Intl.NumberFormat(undefined, {
                        style: 'currency',
                        currency: c,
                        minimumFractionDigits: isWhole ? 0 : 2,
                        maximumFractionDigits: 2
                    }).format(amount);
                }

                // Always bind calendar hover tooltips + click locks (works for both sidebar & lower inline calendar)
                (function bindCalendarInteractions() {
                    let tooltip = document.getElementById('gvs-turnaround-tooltip');
                    if (!tooltip) {
                        tooltip = document.createElement('div');
                        tooltip.id = 'gvs-turnaround-tooltip';
                        document.body.appendChild(tooltip);
                    }

                    const hideTooltip = () => {
                        tooltip.classList.remove('visible', 'tooltip-below');
                    };

                    const showTooltipFor = (el, text) => {
                        // Always keep tooltip as the final child of <body> so it stacks above Flatpickr
                        if (document.body.lastElementChild !== tooltip) {
                            document.body.appendChild(tooltip);
                        }
                        tooltip.style.zIndex = '2147483647';
                        tooltip.textContent = text;

                        const rect = el.getBoundingClientRect();
                        tooltip.style.left = `${rect.left + rect.width / 2}px`;

                        if (rect.top < 48) {
                            tooltip.classList.add('tooltip-below');
                            tooltip.style.top = `${rect.bottom + 8}px`;
                        } else {
                            tooltip.classList.remove('tooltip-below');
                            tooltip.style.top = `${rect.top - 8}px`;
                        }
                        tooltip.classList.add('visible');
                    };

                    const onBlockInteract = (event) => {
                        // 1. Lower full availability calendar days are strictly view-only
                        const inlineDay = event.target.closest('.gvs-cal-group .flatpickr-day');
                        if (inlineDay) {
                            event.preventDefault();
                            event.stopPropagation();
                            event.stopImmediatePropagation();
                            return;
                        }

                        // 2. Sidebar picker: block non-turnaround days in high season
                        const blockedDay = event.target.closest('.flatpickr-calendar:not(.inline) .flatpickr-day.gvs-turnaround-blocked:not(.gvs-checkout-only)');
                        if (blockedDay) {
                            event.preventDefault();
                            event.stopPropagation();
                            event.stopImmediatePropagation();
                        }
                    };

                    const onMouseOver = (event) => {
                        const dayEl = event.target.closest('.flatpickr-day');
                        if (!dayEl) return;

                        // Case A: Lower inline view-only calendar -> show daily price on available dates
                        if (dayEl.closest('.gvs-cal-group')) {
                            if (dayEl.classList.contains('flatpickr-disabled') || currencySetting === 'hidden') {
                                hideTooltip();
                                return;
                            }
                            const ymd = toYMD(dayEl.dateObj);
                            const price = ymd ? dailyPrices[ymd] : null;
                            if (typeof price === 'number' && price > 0) {
                                showTooltipFor(dayEl, `${formatNightlyPrice(price, calCurrency)} / night`);
                            } else {
                                hideTooltip();
                            }
                            return;
                        }

                        // Case B: Sidebar booking picker -> checkout-only turnover day tooltip
                        if (dayEl.classList.contains('gvs-checkout-only')) {
                            showTooltipFor(dayEl, 'Check-out available');
                            return;
                        }

                        // Case C: Sidebar booking picker -> high-season non-turnaround restriction tooltip
                        if (dayEl.classList.contains('gvs-turnaround-blocked') && !dayEl.classList.contains('flatpickr-disabled') && mappedTurnaroundDay) {
                            const calendar = dayEl.closest('.flatpickr-calendar');
                            const hasSelection = calendar && calendar.querySelector('.flatpickr-day.selected, .flatpickr-day.startRange');
                            if (hasSelection) {
                                hideTooltip();
                                return;
                            }
                            showTooltipFor(dayEl, `Check in must start on a ${mappedTurnaroundDay}`);
                            return;
                        }

                        hideTooltip();
                    };

                    const onMouseOut = (event) => {
                        if (event.target.closest('.flatpickr-day')) {
                            hideTooltip();
                        }
                    };

                    document.addEventListener('pointerdown', onBlockInteract, true);
                    document.addEventListener('mousedown', onBlockInteract, true);
                    document.addEventListener('touchstart', onBlockInteract, true);
                    document.addEventListener('click', onBlockInteract, true);
                    document.addEventListener('mouseover', onMouseOver, true);
                    document.addEventListener('mouseout', onMouseOut, true);
                    document.addEventListener('keydown', hideTooltip, true);
                    window.addEventListener('scroll', hideTooltip, true);
                })();

                function renderTurnaroundUI() {
                    if (targetDay === null || !mappedTurnaroundDay) return;

                    // Ensure the weekly turnaround notice banner is present inside the booking widget
                    const widgetContainer = document.querySelector('.gvs-booking-widget');
                    if (widgetContainer && !document.getElementById('custom-turnaround-notice')) {
                        const noticeBlock = document.createElement('div');
                        noticeBlock.id = 'custom-turnaround-notice';
                        noticeBlock.innerHTML = `This cottage has a weekly rental cycle of <strong style="margin: 0 4px;">${mappedTurnaroundDay} to ${mappedTurnaroundDay}</strong> during the high season.`;
                        widgetContainer.appendChild(noticeBlock);
                    }

                    // Ensure the inline availability calendar legend includes the turnaround day item
                    const legendEl = document.getElementById('gvs-calendar-legend');
                    if (legendEl && !document.getElementById('gvs-legend-turnday')) {
                        const shortDay = mappedTurnaroundDay.slice(0, 3);
                        const item = document.createElement('div');
                        item.className = 'gvs-legend-item';
                        item.id = 'gvs-legend-turnday';
                        item.innerHTML = `<span class="gvs-legend-box turnday"></span> ${shortDay} - ${shortDay}`;
                        legendEl.appendChild(item);
                    }

                    if (fp) fp.redraw();
                    if (fpInline1) fpInline1.redraw();
                    if (fpInline2) fpInline2.redraw();
                }

                // Fallback to the WordPress custom fields proxy if PHP did not resolve the turnaround day
                if (targetDay === null || !mappedTurnaroundDay) {
                    fetch(`${ajaxUrl}?action=guesty_proxy_custom_fields&id=${encodeURIComponent(unitId)}`)
                        .then(res => res.json())
                        .then(data => {
                            if (!data || !data.success || !Array.isArray(data.customFields)) return;
                            const field = data.customFields.find(f => f.fieldId === turnaroundFieldId);
                            if (!field || field.value === undefined || field.value === null) return;

                            const idx = parseInt(String(field.value).trim(), 10);
                            if (!Number.isNaN(idx) && turnaroundDaysByIndex[idx]) {
                                targetDay = idx;
                                mappedTurnaroundDay = turnaroundDaysByIndex[idx];
                                renderTurnaroundUI();
                            }
                        })
                        .catch(() => console.warn('Could not fetch turnaround custom field from proxy.'));
                }

                function formatDateStr(dStr) {
                    const d = new Date(dStr + 'T00:00:00'); 
                    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
                }

                function formatMoney(amount, curr) {
                    let c = (currencySetting !== 'auto' && currencySetting !== 'hidden') ? currencySetting : (curr || 'CAD');
                    return new Intl.NumberFormat(undefined, { style: 'currency', currency: c, minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(amount);
                }
                
                function buildSubline(name, amt, curr) {
                    return `<div class="gvs-quote-subline"><span>${name}</span><span>${formatMoney(amt, curr)}</span></div>`;
                }

                function disableBookBtn() {
                    btn.disabled = true;
                    btn.style.background = '#cbd5e1';
                    btn.style.cursor = 'not-allowed';
                    quoteBox.style.display = 'none';
                }

                const fetchQuoteData = async () => {
                    if (!checkin.value || !checkout.value) { disableBookBtn(); return; }

                    const d1 = new Date(checkin.value + 'T00:00:00');
                    const d2 = new Date(checkout.value + 'T00:00:00');
                    const nights = Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
                    if (nights <= 0) { disableBookBtn(); return; }

                    qIn.innerText = formatDateStr(checkin.value);
                    qOut.innerText = formatDateStr(checkout.value);
                    qNights.innerText = nights + (nights === 1 ? ' Night' : ' Nights');
                    qGuests.innerText = guests.value;

                    quoteBox.style.display = 'block';
                    quoteLoader.style.display = 'flex';
                    errorMsg.style.display = 'none';
                    
                    btn.disabled = true;
                    btn.style.background = '#cbd5e1';
                    btn.style.cursor = 'not-allowed';

                    const formData = new URLSearchParams();
                    formData.append('action', 'guesty_get_unit_quote');
                    formData.append('nonce', '<?php echo wp_create_nonce("guesty_unit_ajax_nonce"); ?>');
                    formData.append('unit_id', unitId);
                    formData.append('check_in', checkin.value);
                    formData.append('check_out', checkout.value);
                    formData.append('guests', guests.value);
                    if (couponInput.value.trim() !== '') formData.append('coupon', couponInput.value.trim());

                    try {
                        const response = await fetch(ajaxUrl, { method: 'POST', body: formData, headers: { 'Content-Type': 'application/x-www-form-urlencoded' } });
                        const result = await response.json();
                        
                        if (result.success && result.data && result.data.quote) {
                            const q = result.data.quote;
                            const curr = q.currency;
                            
                            qSub.innerText = formatMoney(q.subtotal, curr);
                            
                            if (q.fees > 0) {
                                document.getElementById('gvs-q-fees-wrap').style.display = 'block';
                                document.getElementById('gvs-q-fees').innerText = formatMoney(q.fees, curr);
                                let feeHTML = '';
                                if (q.fees_list && q.fees_list.length > 0) {
                                    q.fees_list.forEach(f => { feeHTML += buildSubline(f.name, f.amount, curr); });
                                }
                                document.getElementById('gvs-q-fees-list').innerHTML = feeHTML;
                            } else {
                                document.getElementById('gvs-q-fees-wrap').style.display = 'none';
                            }
                            
                            if (q.taxes > 0) {
                                document.getElementById('gvs-q-pretax-row').style.display = 'flex';
                                document.getElementById('gvs-q-pretax-div').style.display = 'block';
                                document.getElementById('gvs-q-taxes-wrap').style.display = 'block';
                                document.getElementById('gvs-q-taxes-div').style.display = 'block';
                                
                                qPretax.innerText = formatMoney(q.subtotal + q.fees, curr);
                                document.getElementById('gvs-q-taxes').innerText = formatMoney(q.taxes, curr);
                                
                                let taxHTML = '';
                                if (q.taxes_list && q.taxes_list.length > 0) {
                                    q.taxes_list.forEach(t => { taxHTML += buildSubline(t.name, t.amount, curr); });
                                }
                                document.getElementById('gvs-q-taxes-list').innerHTML = taxHTML;
                            } else {
                                document.getElementById('gvs-q-pretax-row').style.display = 'none';
                                document.getElementById('gvs-q-pretax-div').style.display = 'none';
                                document.getElementById('gvs-q-taxes-wrap').style.display = 'none';
                                document.getElementById('gvs-q-taxes-div').style.display = 'none';
                            }
                            
                            qTotal.innerText = formatMoney(q.total, curr);

                            btn.disabled = false;
                            btn.style.background = primaryBtnColor;
                            btn.style.cursor = 'pointer';
                        } else {
                            disableBookBtn();
                            let errMsg = (result.data && result.data.message) ? result.data.message : "Selected dates are no longer available.";
                            errorMsg.innerText = errMsg;
                            errorMsg.style.display = 'block';
                        }
                    } catch (e) {
                        console.error('Quote AJAX Engine Error:', e);
                        disableBookBtn();
                    } finally {
                        quoteLoader.style.display = 'none';
                    }
                };

                // Initialize Flatpickr immediately for instant responsiveness
                loadUnitFlatpickr(() => {
                    // Dynamic disable rule for the Sidebar Booking Picker:
                    // Allows selecting the first booked night after check-in as a same-day check-out date
                    const sidebarDisableFn = function(date) {
                        const ymd = toYMD(date);
                        const isBooked = blockedSet.has(ymd);

                        if (fp && fp.selectedDates && fp.selectedDates.length === 1) {
                            const startYmd = toYMD(fp.selectedDates[0]);
                            const nextBlocked = getNextBlockedAfter(startYmd);
                            if (nextBlocked) {
                                // Allow checking out on the check-in day of the next booking (unless restricted by high-season turnaround)
                                if (ymd === nextBlocked) {
                                    if (targetDay !== null && isHighSeason(date) && date.getDay() !== targetDay) {
                                        return true;
                                    }
                                    return false;
                                }
                                // Disallow selecting a check-out past an intervening booked week
                                if (ymd > nextBlocked) return true;
                            }
                        } else if (fp && fp.selectedDates && fp.selectedDates.length === 2) {
                            const startYmd = toYMD(fp.selectedDates[0]);
                            const endYmd = toYMD(fp.selectedDates[1]);
                            const nextBlocked = getNextBlockedAfter(startYmd);
                            if (nextBlocked && ymd === nextBlocked && endYmd === nextBlocked) {
                                return false;
                            }
                        }

                        return isBooked;
                    };

                    // 1. Sidebar Booking Picker
                    fp = flatpickr(fpAnchor, {
                        mode: "range",
                        minDate: "today",
                        showMonths: window.innerWidth > 768 ? 2 : 1,
                        dateFormat: "Y-m-d",
                        disableMobile: true,
                        positionElement: trigger,
                        position: "auto right",
                        disable: [sidebarDisableFn],
                        onChange: function(selectedDates, dateStr, instance) {
                            errorMsg.style.display = 'none';
                            if (selectedDates.length === 1) {
                                const startYmd = instance.formatDate(selectedDates[0], "Y-m-d");
                                // Safety guard: never allow starting a new check-in on an already-booked night
                                if (blockedSet.has(startYmd)) {
                                    instance.clear();
                                    return;
                                }
                                checkin.value = startYmd;
                                checkout.value = '';
                                disableBookBtn();
                                instance.redraw();
                            } else if (selectedDates.length === 2) {
                                checkin.value = instance.formatDate(selectedDates[0], "Y-m-d");
                                checkout.value = instance.formatDate(selectedDates[1], "Y-m-d");
                                instance.redraw();
                                fetchQuoteData();
                            } else {
                                checkin.value = '';
                                checkout.value = '';
                                disableBookBtn();
                                instance.redraw();
                            }
                        },
                        onClose: function() {
                            const tip = document.getElementById('gvs-turnaround-tooltip');
                            if (tip) tip.classList.remove('visible', 'tooltip-below');
                        },
                        onDayCreate: function(dObj, dStr, fpInst, dayElem) {
                            const date = dayElem.dateObj;
                            const ymd = toYMD(date);

                            // Highlight checkout-eligible turnover day when a check-in date is actively selected
                            if (fpInst.selectedDates && fpInst.selectedDates.length === 1) {
                                const startYmd = toYMD(fpInst.selectedDates[0]);
                                const nextBlocked = getNextBlockedAfter(startYmd);
                                if (nextBlocked && ymd === nextBlocked) {
                                    const restrictedCheckout = (targetDay !== null && isHighSeason(date) && date.getDay() !== targetDay);
                                    if (!restrictedCheckout) {
                                        dayElem.classList.add('gvs-checkout-only');
                                    }
                                }
                            }

                            if (targetDay !== null && isHighSeason(date)) {
                                if (date.getDay() === targetDay) {
                                    dayElem.classList.add('gvs-turnaround-valid');
                                } else {
                                    dayElem.classList.add('gvs-turnaround-blocked');
                                }
                            }
                        }
                    });

                    // 2. Full Dual 6-Month Display Calendar (View-Only)
                    if (fpInlineAnchor1 && fpInlineAnchor2) {
                        const monthsPerInstance = window.innerWidth > 900 ? 3 : (window.innerWidth > 600 ? 2 : 1);
                        
                        let d2 = new Date();
                        // Advance calendar 2 by exactly the number of months shown in calendar 1
                        d2.setMonth(d2.getMonth() + monthsPerInstance);
                        // Prevent jumping past short months (e.g. Jan 31 + 1 month = Mar 3)
                        d2.setDate(1);

                        const commonConfig = {
                            inline: true,
                            mode: "multiple",
                            showMonths: monthsPerInstance,
                            disable: [],
                            onChange: function(selectedDates, dateStr, instance) { instance.clear(); },
                            onDayCreate: function(dObj, dStr, fpInst, dayElem) {
                                if (targetDay !== null && isHighSeason(dayElem.dateObj)) {
                                    if (dayElem.dateObj.getDay() === targetDay) {
                                        dayElem.classList.add('gvs-turnday-cell');
                                    } else {
                                        dayElem.classList.add('gvs-inline-restricted');
                                    }
                                }
                            }
                        };

                        fpInline1 = flatpickr(fpInlineAnchor1, Object.assign({}, commonConfig, { minDate: "today" }));
                        fpInline2 = flatpickr(fpInlineAnchor2, Object.assign({}, commonConfig, { minDate: d2 }));
                        
                        // Bind Custom Nav Arrows to Sync Both Instances
                        const btnPrev = document.getElementById('gvs-cal-nav-prev');
                        const btnNext = document.getElementById('gvs-cal-nav-next');
                        
                        if (btnPrev) btnPrev.addEventListener('click', () => { 
                            fpInline1.changeMonth(-1); fpInline2.changeMonth(-1); 
                        });
                        if (btnNext) btnNext.addEventListener('click', () => { 
                            fpInline1.changeMonth(1); fpInline2.changeMonth(1); 
                        });
                    }

                    if (preCheckin && preCheckout) {
                        fp.setDate([preCheckin, preCheckout]);
                        checkin.value = preCheckin;
                        checkout.value = preCheckout;
                        fetchQuoteData();
                    } else if (preCheckin) {
                        fp.setDate(preCheckin);
                        checkin.value = preCheckin;
                    }

                    trigger.addEventListener('click', () => { if (!fp.isOpen) fp.open(); });

                    // Silently stream in blocked dates + daily prices from cached endpoint and apply to both calendars
                    const calFormData = new URLSearchParams();
                    calFormData.append('action', 'guesty_get_unit_calendar');
                    calFormData.append('nonce', '<?php echo wp_create_nonce("guesty_unit_ajax_nonce"); ?>');
                    calFormData.append('unit_id', unitId);

                    fetch(ajaxUrl, { method: 'POST', body: calFormData, headers: { 'Content-Type': 'application/x-www-form-urlencoded' } })
                        .then(res => res.json())
                        .then(res => {
                            if (res.success && res.data) {
                                const blocks = Array.isArray(res.data.blocked_dates) ? res.data.blocked_dates : [];
                                blockedSet = new Set(blocks);
                                sortedBlocked = blocks.slice().sort();

                                if (res.data.daily_prices && typeof res.data.daily_prices === 'object') {
                                    dailyPrices = res.data.daily_prices;
                                }
                                if (res.data.currency) {
                                    calCurrency = res.data.currency;
                                }

                                if (fp) fp.redraw();
                                if (fpInline1) fpInline1.set('disable', blocks);
                                if (fpInline2) fpInline2.set('disable', blocks);
                            }
                        })
                        .catch(() => console.warn('Could not refresh live calendar blocks.'));
                });

                guests.addEventListener('change', () => { if (checkin.value && checkout.value) fetchQuoteData(); });

                couponTrigger.addEventListener('click', () => {
                    const isClosed = couponContent.style.display === 'none' || couponContent.style.display === '';
                    couponContent.style.display = isClosed ? 'block' : 'none';
                    couponArrow.style.transform = isClosed ? 'rotate(180deg)' : 'rotate(0deg)';
                });

                couponApply.addEventListener('click', () => { if (checkin.value && checkout.value) fetchQuoteData(); });

                btn.addEventListener('click', () => {
                    if (btn.disabled) return;
                    
                    const baseCheckoutUrl = <?php echo json_encode($checkout_link); ?>;
                    if (baseCheckoutUrl === '#') { 
                        alert('Please configure the Booking Engine Base URL in the Unit Pages settings tab.'); 
                        return; 
                    }
                    
                    const params = new URLSearchParams();
                    if (guests.value) {
                        params.append('minOccupancy', guests.value);
                        params.append('guests', guests.value);
                    }
                    params.append('checkIn', checkin.value);
                    params.append('checkOut', checkout.value);
                    if (couponInput.value.trim() !== '') {
                        params.append('promotionCode', couponInput.value.trim()); 
                    }
                    
                    window.location.href = baseCheckoutUrl + (params.toString() ? '?' + params.toString() : '');
                });
            });
        </script>
        <?php
    }
}

new Guesty_ALC_Unit_Pages();
