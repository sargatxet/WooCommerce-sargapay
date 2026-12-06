<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://sargatxet.cloud/
 * @since      1.0.0
 *
 * @package    sargapay
 * @subpackage sargapay/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    sargapay
 * @subpackage sargapay/includes
 * @author     trakadev <trakadev@protonmail.com>
 */
class Sargapay_Admin
{

    /**
     * The ID of this plugin.
     * Used on slug of plugin menu.
     * Used on Root Div ID for React too.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $plugin_name    The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $version    The current version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param      string $plugin_name       The name of this plugin.
     * @param      string $version    The version of this plugin.
     */
    public function __construct($plugin_name, $version)
    {

        $this->plugin_name = $plugin_name;
        $this->version     = $version;
    }

    /**
     * Add Admin Page Menu page.
     *
     * @since    1.0.0
     */
    public function add_admin_menu()
    {

        add_menu_page(
            esc_html__('Sargapay', 'sargapay'),
            esc_html__('Sargapay', 'sargapay'),
            'manage_options',
            $this->plugin_name,
            array($this, 'add_setting_root_div')
        );
    }

    /**
     * Add Root Div For React.
     *
     * @since    1.0.0
     */
    public function add_setting_root_div()
    {
        echo '<div id="' . $this->plugin_name . '"></div>';
    }

    /**
     * Register the CSS/JavaScript Resources for the admin area.
     *
     * Use Condition to Load it Only When it is Necessary
     *
     * @since    1.0.0
     */
    public function enqueue_resources()
    {

        /**
         * This function is provided for demonstration purposes only.
         *
         * An instance of this class should be passed to the run() function
         * defined in Wp_React_Plugin_Boilerplate_Loader as all of the hooks are defined
         * in that particular class.
         *
         * The Wp_React_Plugin_Boilerplate_Loader will then create the relationship
         * between the defined hooks and the functions defined in this
         * class.
         */

        $screen              = get_current_screen();
        $admin_scripts_bases = array('toplevel_page_' . $this->plugin_name);
        if (!(isset($screen->base) && in_array($screen->base, $admin_scripts_bases)) && !str_contains($screen->base, "woocommerce_page_wc-settings")) {
            return;
        }

        wp_enqueue_style('at-grid', SARGAPAY_URL . 'assets/library/at-grid/at-grid.min.css', array(), $this->version);

        $at_grid_css_var = "
            :root{
                --at-container-sm: 540px;
                --at-container-md: 720px;
                --at-container-lg: 960px;
                --at-container-xl: 1140px;
                --at-gutter:15px;
            }
        ";
        wp_add_inline_style('at-grid', $at_grid_css_var);

        $version = $this->version;
        
        wp_enqueue_script($this->plugin_name);
        wp_enqueue_style($this->plugin_name, SARGAPAY_URL . 'build/admin/style-settings.css', array('wp-components'), $version);

        $localize = array(
            'version' => $this->version,
            'root_id' => $this->plugin_name,
        );        
        wp_localize_script($this->plugin_name, 'wpSargapayPluginBuild', $localize);
        wp_localize_script('jquery', 'wp_ajax_sargapay_save_address', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('sargapay_admin_nonce'),
        ));
    }

    public function register_admin_resources(){
         /*Scripts dependency files*/
         $deps_file = SARGAPAY_PATH . 'build/admin/settings.asset.php';

         /*Fallback dependency array*/
         $dependency = [];
         $version = $this->version;
 
         /*Set dependency and version*/
         if (file_exists($deps_file)) {
             $deps_file  = require($deps_file);
             $dependency = $deps_file['dependencies'];
             $version    = $deps_file['version'];
         }
         wp_register_script($this->plugin_name, SARGAPAY_URL . 'build/admin/settings.js', $dependency, $version, false);
    }

    public function add_translation_json(){
        wp_set_script_translations($this->plugin_name, $this->plugin_name, plugin_dir_path( dirname(__FILE__) ) . 'languages/');
    }

    public function check_permission()
    {
        return current_user_can('manage_woocommerce');
    }

    public function sargapay_api()
    {
        $namespace = 'sargapay/v1';

        register_rest_route(
            $namespace,
            '/admin-settings',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'get_admin_settings'],
                'permission_callback' => [$this, 'check_permission'],
            )
        );
        register_rest_route(
            $namespace,
            '/admin-settings',
            array(
                'methods'             => WP_REST_Server::EDITABLE,
                'callback'            => [$this, 'save_admin_settings'],
                'permission_callback' => [$this, 'check_permission'],
            )
        );
        register_rest_route(
            $namespace,
            '/test-mpk',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'test_mpk_address'],
                'permission_callback' => [$this, 'check_permission'],
            )
        );
    }

    /**
     * Derive a Mainnet + Preview address preview in pure PHP for the Admin "Test Public Key" button.
     */
    public function test_mpk_address(WP_REST_Request $request)
    {
        $mpk   = trim((string) $request->get_param('mpk'));
        $index = max(0, (int) $request->get_param('index'));

        require_once SARGAPAY_PATH . 'paymentGateway/cardano/class-sargapay-cardano-address.php';
        try {
            $mainnet = Sargapay_Cardano_Address::derive_base_address($mpk, $index, false);
            $testnet = Sargapay_Cardano_Address::derive_base_address($mpk, $index, true);
            return new WP_REST_Response(
                array(
                    'ok'      => true,
                    'mainnet' => $mainnet,
                    'testnet' => $testnet,
                ),
                200
            );
        } catch (Exception $e) {
            return new WP_REST_Response(
                array(
                    'ok'    => false,
                    'error' => $e->getMessage(),
                ),
                400
            );
        }
    }

    /**
     * Show an admin notice when hosted Blockfrost is active without a custom self-hosted URL.
     */
    public function show_blockfrost_migration_notice()
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        $gateways = WC()->payment_gateways->payment_gateways();
        if (empty($gateways['sargapay_cardano'])) {
            return;
        }
        $gateway = $gateways['sargapay_cardano'];
        if ($gateway->provider !== 'blockfrost') {
            return;
        }
        $custom_url = $gateway->testmode ? $gateway->custom_test_api_url : $gateway->custom_api_url;
        if (!empty($custom_url)) {
            return;
        }

        $settings_url = esc_url(admin_url('admin.php?page=sargapay#/keys'));
        echo '<div class="notice notice-warning is-dismissible"><p>';
        echo '<strong>' . esc_html__('SargaPay: Blockfrost Migration Recommended', 'sargapay') . '</strong> — ';
        echo esc_html__('Hosted Blockfrost services are winding down. Switch to Koios (free, decentralized, no API key required) or configure a self-hosted Blockfrost-compatible URL (Dolos, Yaci Store, or Blockfrost RYO).', 'sargapay') . ' ';
        echo '<a href="' . $settings_url . '">' . esc_html__('Update Provider Settings →', 'sargapay') . '</a>';
        echo '</p></div>';
    }

    public function get_admin_settings()
    {
        # Get Settings from Payment Gateway
        $gateway  = WC()->payment_gateways->payment_gateways()['sargapay_cardano'];
        $settings = is_array($gateway->settings) ? $gateway->settings : array();

        // Merge defaults for new provider and appearance settings
        $defaults = array(
            'provider'            => $gateway->provider,
            'koios_token'         => $gateway->koios_token,
            'koios_test_token'    => $gateway->koios_test_token,
            'custom_api_url'      => $gateway->custom_api_url,
            'custom_test_api_url' => $gateway->custom_test_api_url,
            'ui_theme'            => $gateway->ui_theme,
            'ui_accent_color'     => $gateway->ui_accent_color,
            'ui_bg_color'         => $gateway->ui_bg_color,
            'ui_text_color'       => $gateway->ui_text_color,
            'ui_border_radius'    => $gateway->ui_border_radius,
            'ui_show_qr'          => $gateway->ui_show_qr ? 'yes' : 'no',
            'ui_show_countdown'   => $gateway->ui_show_countdown ? 'yes' : 'no',
            'ui_custom_heading'   => $gateway->ui_custom_heading,
            'ui_custom_subtitle'  => $gateway->ui_custom_subtitle,
        );
        $settings = array_merge($defaults, $settings);
        $settings['provider'] = $gateway->provider;

        $orders = [];

        # Get recent orders made with sargapay
        $orders_ids = wc_get_orders(array('limit' => 200, 'orderby' => 'date', 'order' => 'DESC', 'payment_method' => 'sargapay_cardano'));
        foreach ($orders_ids as $order) {

            $order_id = $order->get_id();
            $order_status = $order->get_status();
            $created = $order->get_date_created();
            $order_date = $created ? $created->date('d-m-Y') : '';
            $sargapay_order_details = $this->get_sargapay_order_details($order_id);
            $order_total_ada = $sargapay_order_details->total;
            $order_payment_addr = $sargapay_order_details->payment_addr;
            $order_ada_prcie = $sargapay_order_details->ada_price;
            $order_currency = $sargapay_order_details->currency;

            array_push(
                $orders,
                [
                    "id" => $order_id,
                    "status" => $order_status,
                    "date" => $order_date,
                    "total" => $order_total_ada,
                    "addr" => $order_payment_addr,
                    "currency" => $order_currency,
                    "price" => $order_ada_prcie,
                ]
            );
        }

        $url = get_site_url();

        $addrs_count = $this->get_count_addresses();

        $settings = array_merge($settings, ["orders" => $orders]);

        $settings = array_merge($settings, ["url" => $url]);

        $settings = array_merge($settings, ["addrs_count" => $addrs_count]);

        return $settings;
    }

    private function get_count_addresses()
    {
        global $wpdb;
        $mpk =  WC()->payment_gateways->payment_gateways()['sargapay_cardano']->mpk;
        $mainnet_addr = 0;
        $testnet_addr = 0;
        $wpdb->get_results(
            $wpdb->prepare(
                "SELECT address_index FROM {$wpdb->prefix}wc_sargapay_address WHERE testnet=0 AND status_order='unused' AND mpk = %s",
                $mpk
            )
        );
        $mainnet_addr = $wpdb->num_rows;
        
        $wpdb->get_results(
            $wpdb->prepare(
                "SELECT address_index FROM {$wpdb->prefix}wc_sargapay_address WHERE testnet=1 AND status_order='unused' AND mpk = %s",
                $mpk
            )
        );
        $testnet_addr = $wpdb->num_rows;

        return ["mainnet" => $mainnet_addr, "testnet" => $testnet_addr];
    }

    private function get_sargapay_order_details($order_id)
    {
        global $wpdb;
        $resp = new stdClass;
        $resp->total = "Error";
        $resp->payment_addr = "Error";
        $resp->currency = "Error";
        $resp->ada_price = "Error";
        $query_result =
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT order_amount, pay_address, ada_price, currency FROM {$wpdb->prefix}wc_sargapay_address WHERE order_id=%d",
                    $order_id
                )
            );
        if ($wpdb->last_error === "" && count($query_result) > 0) {
            $resp->total = $query_result[0]->order_amount;
            $resp->payment_addr = $query_result[0]->pay_address;
            $resp->ada_price = $query_result[0]->ada_price;
            $resp->currency = $query_result[0]->currency;
        }

        return $resp;
    }

    public function validate_admin_settings(WP_REST_Request $request, WC_Payment_Gateway $gateway)
    {
        $testmode_param       = $request->get_param('testmode');
        $is_sargapay_testmode = ($testmode_param === true || $testmode_param === 'yes' || $testmode_param === 1 || $testmode_param === '1');
        $provider             = $request->get_param('provider');
        $provider             = ($provider === 'blockfrost') ? 'blockfrost' : 'koios';

        # Check mpk
        if (empty($request->get_param('mpk'))) {
            return __("Error: master public key can't be empty", 'sargapay');
        } elseif (!preg_match("/^[A-Za-z0-9_]+$/", $request->get_param('mpk'))) {
            return __("Error: master public key has invalid characters", 'sargapay');
        }

        $custom_url = $is_sargapay_testmode
            ? trim((string) $request->get_param('custom_test_api_url'))
            : trim((string) $request->get_param('custom_api_url'));

        if ($custom_url !== '' && !filter_var($custom_url, FILTER_VALIDATE_URL)) {
            return __('Error: custom API base URL is invalid', 'sargapay');
        }

        if ($provider === 'koios') {
            $koios_token = $is_sargapay_testmode
                ? trim((string) $request->get_param('koios_test_token'))
                : trim((string) $request->get_param('koios_token'));
            $api_call = $gateway->check_API_KEY($is_sargapay_testmode ? 1 : 0, $koios_token, 'koios', $custom_url);
            if ($api_call === 1) {
                return __('Error: Koios API connection failed. Check your custom URL or optional token.', 'sargapay');
            }
        } else {
            if ($is_sargapay_testmode) {
                $blockfrost_test_key = trim((string) $request->get_param('blockfrost_test_key'));
                if (empty($blockfrost_test_key) && empty($custom_url)) {
                    return __('Error: Blockfrost Preview API key or a Custom API URL is required', 'sargapay');
                }
                $api_call = $gateway->check_API_KEY(1, $blockfrost_test_key, 'blockfrost', $custom_url);
                if ($api_call === 1) {
                    return __('Error: Blockfrost Preview API call failed', 'sargapay');
                }
            } else {
                $blockfrost_key = trim((string) $request->get_param('blockfrost_key'));
                if (empty($blockfrost_key) && empty($custom_url)) {
                    return __('Error: Blockfrost Mainnet API key or a Custom API URL is required', 'sargapay');
                }
                $api_call = $gateway->check_API_KEY(0, $blockfrost_key, 'blockfrost', $custom_url);
                if ($api_call === 1) {
                    return __('Error: Blockfrost Mainnet API call failed', 'sargapay');
                }
            }
        }

        if (empty($request->get_param('confirmations'))) {
            return __('Error: confirmations can\'t be empty', 'sargapay');
        } elseif (!is_numeric($request->get_param('confirmations'))) {
            return __('Error: confirmations is not a number', 'sargapay');
        } elseif ($request->get_param('confirmations') < 1) {
            return __('Error: confirmations should be 1 or more', 'sargapay');
        }

        $currency = $request->get_param('currency');
        if (empty($currency)) {
            return __('Error: currency can\'t be empty', 'sargapay');
        } elseif (!($currency === 'USD' || $currency === 'EUR' || $currency === 'ADA')) {
            return __('Error: currency is not supported select USD, EUR or ADA', 'sargapay');
        }

        $markup = $request->get_param('markup');
        if (!is_numeric($markup)) {
            return __('Error: markup is not a number', 'sargapay');
        }

        $time_wait = $request->get_param('time_wait');
        if (empty($time_wait)) {
            return __('Error: time to wait can\'t be empty', 'sargapay');
        } elseif (!is_numeric($time_wait)) {
            return __('Error: time to wait is not a number', 'sargapay');
        }

        return 0;
    }

    public function save_admin_settings(WP_REST_Request $request)
    {
        $payment_gateway_id = 'sargapay_cardano';

        # Get an instance of the WC_Payment_Gateways object
        $payment_gateways   = WC_Payment_Gateways::instance();

        $payment_gateway    = $payment_gateways->payment_gateways()[$payment_gateway_id];

        # Validate New Settings
        $validated = $this->validate_admin_settings($request, $payment_gateway);

        if ($validated === 0) {

            # Settings > General
            $this->update_is_sargapay_enabled($request, $payment_gateway);
            $this->update_is_testmode_enabled($request, $payment_gateway);
            $this->update_is_light_wallets_enabled($request, $payment_gateway);
            $this->update_title($request, $payment_gateway);
            $this->update_description($request, $payment_gateway);
            $this->update_confirmations($request, $payment_gateway);
            $this->update_currency($request, $payment_gateway);

            # Settings > Keys & Provider
            $this->update_mpk($request, $payment_gateway);
            $this->update_provider_settings($request, $payment_gateway);
            $this->update_blockfrost_key($request, $payment_gateway);
            $this->update_blockfrost_test_key($request, $payment_gateway);

            # Settings > Advanced
            $this->update_markup($request, $payment_gateway);
            $this->update_time_wait($request, $payment_gateway);

            # Settings > Appearance
            $this->update_appearance_settings($request, $payment_gateway);

            return new WP_REST_Response($this->get_admin_settings(), 200);
        } else {

            return new WP_REST_Response(array_merge($this->get_admin_settings(), ["error_msg" => $validated]), 200);
        }
    }

    private function update_provider_settings(WP_REST_Request $request, WC_Payment_Gateway $gateway)
    {
        $provider = $request->get_param('provider');
        $provider = ($provider === 'blockfrost') ? 'blockfrost' : 'koios';
        $gateway->update_option('provider', $provider);

        $koios_token = sanitize_text_field((string) $request->get_param('koios_token'));
        $gateway->update_option('koios_token', $koios_token);

        $koios_test_token = sanitize_text_field((string) $request->get_param('koios_test_token'));
        $gateway->update_option('koios_test_token', $koios_test_token);

        $custom_api_url = esc_url_raw(trim((string) $request->get_param('custom_api_url')));
        $gateway->update_option('custom_api_url', $custom_api_url);

        $custom_test_api_url = esc_url_raw(trim((string) $request->get_param('custom_test_api_url')));
        $gateway->update_option('custom_test_api_url', $custom_test_api_url);
    }

    private function update_appearance_settings(WP_REST_Request $request, WC_Payment_Gateway $gateway)
    {
        $theme = $request->get_param('ui_theme');
        if (in_array($theme, array('light', 'dark', 'auto'), true)) {
            $gateway->update_option('ui_theme', $theme);
        }

        $accent = sanitize_hex_color((string) $request->get_param('ui_accent_color'));
        if ($accent) {
            $gateway->update_option('ui_accent_color', $accent);
        }

        $bg = sanitize_hex_color((string) $request->get_param('ui_bg_color'));
        if ($bg) {
            $gateway->update_option('ui_bg_color', $bg);
        }

        $text = sanitize_hex_color((string) $request->get_param('ui_text_color'));
        if ($text) {
            $gateway->update_option('ui_text_color', $text);
        }

        $radius = $request->get_param('ui_border_radius');
        if (is_numeric($radius)) {
            $clamped = max(0, min(28, (int) $radius));
            $gateway->update_option('ui_border_radius', (string) $clamped);
        }

        $show_qr = $request->get_param('ui_show_qr');
        if ($show_qr !== null) {
            $gateway->update_option('ui_show_qr', ($show_qr === true || $show_qr === 'yes' || $show_qr === 1) ? 'yes' : 'no');
        }

        $show_countdown = $request->get_param('ui_show_countdown');
        if ($show_countdown !== null) {
            $gateway->update_option('ui_show_countdown', ($show_countdown === true || $show_countdown === 'yes' || $show_countdown === 1) ? 'yes' : 'no');
        }

        $heading = $request->get_param('ui_custom_heading');
        if ($heading !== null) {
            $gateway->update_option('ui_custom_heading', sanitize_text_field((string) $heading));
        }

        $subtitle = $request->get_param('ui_custom_subtitle');
        if ($subtitle !== null) {
            $gateway->update_option('ui_custom_subtitle', sanitize_text_field((string) $subtitle));
        }
    }

    /**
     * Updates Sargapay enabled status.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_is_sargapay_enabled(WP_REST_Request $request, WC_Payment_Gateway $gateway)
    {
        $is_sargapay_enabled = $request->get_param('enabled');

        if (null === $is_sargapay_enabled) {
            return;
        }

        $gateway->update_option('enabled', $is_sargapay_enabled ? 'yes' : 'no');
    }

    /**
     * Updates Sargapay testmode status.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_is_testmode_enabled(WP_REST_Request $request, WC_Payment_Gateway $gateway)
    {
        $is_testmode_enabled = $request->get_param('testmode');
        $gateway->update_option('testmode', $is_testmode_enabled ? 'yes' : 'no');
    }

    /**
     * Updates Sargapay light Wallets status.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_is_light_wallets_enabled(WP_REST_Request $request, WC_Payment_Gateway $gateway)
    {
        $is_light_wallets_enabled = $request->get_param('lightWallets');
        $gateway->update_option('lightWallets', $is_light_wallets_enabled ? 'yes' : 'no');
    }

    /**
     * Updates Sargapay title status.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_title(WP_REST_Request $request, WC_Payment_Gateway $gateway)
    {
        $title = $request->get_param('title');
        $gateway->update_option('title', $title);
    }

    /**
     * Updates descriptions.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_description(WP_REST_Request $request,  WC_Payment_Gateway $gateway)
    {
        $description = $request->get_param('description');
        $gateway->update_option('description', $description);
    }
    /**
     * Updates confirmations needed to validate a payment.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_confirmations(WP_REST_Request $request,  WC_Payment_Gateway $gateway)
    {
        $confirmations = $request->get_param('confirmations');
        $gateway->update_option('confirmations', $confirmations);
    }
    /**
     * Updates confirmations needed to validate a payment.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_currency(WP_REST_Request $request,  WC_Payment_Gateway $gateway)
    {
        $currency = $request->get_param('currency');
        $gateway->update_option('currency', $currency);
    }
    /**
     * Updates master public key.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_mpk(WP_REST_Request $request,  WC_Payment_Gateway $gateway)
    {
        $mpk = $request->get_param('mpk');

        if (empty($mpk) || !preg_match("/^[A-Za-z0-9_]+$/", $mpk)) {
            return false;
        }

        $gateway->update_option('mpk', $mpk);

        return true;
    }
    /**
     * Updates blockfrost key.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     * @return bool 
     */
    private function update_blockfrost_key(WP_REST_Request $request,  WC_Payment_Gateway $gateway)
    {
        $blockfrost_key = $request->get_param('blockfrost_key');

        if (empty($blockfrost_key)) {
            return false;
        }

        $api_call = $gateway->check_API_KEY(0, $blockfrost_key);

        if ($api_call === 1) {
            return false;
        }

        $gateway->update_option('blockfrost_key', $blockfrost_key);

        return true;
    }
    /**
     * Updates blockfrost testnet key.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_blockfrost_test_key(WP_REST_Request $request,  WC_Payment_Gateway $gateway)
    {
        $blockfrost_test_key = $request->get_param('blockfrost_test_key');


        if (empty($blockfrost_test_key)) {
            return false;
        }

        $api_call = $gateway->check_API_KEY(1, $blockfrost_test_key);

        if ($api_call === 1) {
            return false;
        }

        $gateway->update_option('blockfrost_test_key', $blockfrost_test_key);

        return true;
    }

    /**
     * Updates markup.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_markup(WP_REST_Request $request,  WC_Payment_Gateway $gateway)
    {
        $markup = $request->get_param('markup');
        $gateway->update_option('markup', $markup);
    }

    /**
     * Updates time wait.
     *
     * @param WP_REST_Request $request Request object.
     * @param WC_Payment_Gateway $gateway WC Payment Gateway object.
     */
    private function update_time_wait(WP_REST_Request $request,  WC_Payment_Gateway $gateway)
    {
        $time_wait = $request->get_param('time_wait');
        $gateway->update_option('time_wait', $time_wait);
    }

    // Load JS fallback to generate Cardano addresses ONLY on Sargapay admin page when pure-PHP derivation is unavailable
    public function load_gen_addressjs()
    {
        $screen = get_current_screen();
        if (!$screen || !isset($screen->base)) {
            return;
        }
        $admin_scripts_bases = array('toplevel_page_' . $this->plugin_name);
        if (!in_array($screen->base, $admin_scripts_bases, true) && !str_contains($screen->base, 'woocommerce_page_wc-settings')) {
            return;
        }

        require_once SARGAPAY_PATH . 'paymentGateway/cardano/class-sargapay-cardano-address.php';
        if (Sargapay_Cardano_Address::is_supported()) {
            // Pure-PHP derivation handles address generation server-side; avoid loading heavy asm.js.
            return;
        }

        wp_print_script_tag(
            array(
                'id' => 'cardano_lib_bg',
                'src' => esc_url(SARGAPAY_URL . 'paymentGateway/cardano/assets/js/cardano-serialization-lib-asmjs/cardano_serialization_lib_bg.js'),
                'defer' => true,
                'type' => 'module'
            )
        );

        wp_print_script_tag(
            array(
                'id' => 'cardano_asm',
                'src' => esc_url(SARGAPAY_URL . 'paymentGateway/cardano/assets/js/cardano-serialization-lib-asmjs/cardano_serialization_lib.asm.js'),
                'defer' => true,
                'type' => 'module'
            )
        );

        wp_print_script_tag(
            array(
                'id' => 'cardano_serialization_lib',
                'src' => esc_url(SARGAPAY_URL . 'paymentGateway/cardano/assets/js/cardano-serialization-lib-asmjs/cardano_serialization_lib.js'),
                'defer' => true,
                'type' => 'module'
            )
        );

        wp_print_script_tag(
            array(
                'id' => 'bech32',
                'src' => esc_url(SARGAPAY_URL . 'paymentGateway/cardano/assets/js/bech32.js'),
                'defer' => true,
                'type' => 'module'
            )
        );

        wp_print_script_tag(
            array(
                'id' => 'gen_address',
                'src' => esc_url(SARGAPAY_URL . 'paymentGateway/cardano/assets/js/main.js'),
                'defer' => true,
                'type' => 'module'
            )
        );

        wp_localize_script('jquery', 'wp_ajax_sargapay_save_address', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('sargapay_admin_nonce'),
        ));
    }
}
