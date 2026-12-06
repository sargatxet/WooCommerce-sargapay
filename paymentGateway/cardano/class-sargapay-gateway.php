<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://sargatxet.cloud/
 * @since      1.0.0
 *
 * @package    sargapay
 * @subpackage sargapay/paymentGateway
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    sargapay
 * @subpackage sargapay/paymentGateway
 * @author     trakadev <trakadev@protonmail.com>
 */

if (!defined('WPINC')) {
    die;
}

require_once __DIR__ . '/providers/class-sargapay-provider-koios.php';
require_once __DIR__ . '/providers/class-sargapay-provider-blockfrost.php';

class Sargapay_Cardano_Gateway extends WC_Payment_Gateway
{
    /**
     * Params for the payment request.
     *
     * @since    2.2.0
     */
    public $id;
    public $icon;
    public $has_fields;
    public $method_title;
    public $method_description;
    public $supports;
    public $provider;
    public $koios_token;
    public $koios_test_token;
    public $custom_api_url;
    public $custom_test_api_url;
    public $blockfrost_key;
    public $blockfrost_test_key;
    public $mpk;
    public $currency;
    public $confirmations;
    public $markup;
    public $time_wait;
    public $testmode;
    public $lightWallets;

    /**
     * Frontend Appearance settings.
     */
    public $ui_theme;
    public $ui_accent_color;
    public $ui_bg_color;
    public $ui_text_color;
    public $ui_border_radius;
    public $ui_show_qr;
    public $ui_show_countdown;
    public $ui_custom_heading;
    public $ui_custom_subtitle;


    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     */
    public function __construct()
    {

        $this->id = "sargapay_cardano";
        $this->icon = plugin_dir_url(__FILE__) . '/assets/img/ada_logo.png';
        $this->has_fields = true;
        $this->method_title = 'Sargapay Cardano Gateway';
        $this->method_description = __('Allow customers to pay using Cardano ADA', 'sargapay');
        $this->supports = array('products');
        $this->init_form_fields();
        // Load the settings.
        $this->init_settings();
        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');
        $this->enabled = $this->get_option('enabled');
        $this->testmode = 'yes' === $this->get_option('testmode');
        $this->lightWallets = 'yes' === $this->get_option('lightWallets');
        $this->mpk = $this->get_option('mpk');
        $this->currency = $this->get_option('currency');
        $this->blockfrost_key = $this->get_option('blockfrost_key');
        $this->blockfrost_test_key = $this->get_option('blockfrost_test_key');
        $this->koios_token = $this->get_option('koios_token', '');
        $this->koios_test_token = $this->get_option('koios_test_token', '');
        $this->custom_api_url = $this->get_option('custom_api_url', '');
        $this->custom_test_api_url = $this->get_option('custom_test_api_url', '');

        // Default to Koios (free, no token required). Preserve 'blockfrost' only for existing installs with a saved key.
        $saved_provider = $this->get_option('provider', '');
        if ($saved_provider === 'koios' || $saved_provider === 'blockfrost') {
            $this->provider = $saved_provider;
        } elseif (!empty($this->blockfrost_key) || !empty($this->blockfrost_test_key)) {
            $this->provider = 'blockfrost';
        } else {
            $this->provider = 'koios';
        }

        $this->confirmations = $this->get_option('confirmations', '10');
        $this->markup = $this->get_option('markup', '5');
        $this->time_wait = $this->get_option('time_wait', '24');

        // Frontend appearance defaults
        $this->ui_theme           = $this->get_option('ui_theme', 'light');
        $this->ui_accent_color    = $this->get_option('ui_accent_color', '#0052ff');
        $this->ui_bg_color        = $this->get_option('ui_bg_color', '#ffffff');
        $this->ui_text_color      = $this->get_option('ui_text_color', '#0f172a');
        $this->ui_border_radius   = $this->get_option('ui_border_radius', '12');
        $this->ui_show_qr         = 'no' !== $this->get_option('ui_show_qr', 'yes');
        $this->ui_show_countdown  = 'no' !== $this->get_option('ui_show_countdown', 'yes');
        $this->ui_custom_heading  = $this->get_option('ui_custom_heading', __('Complete your Cardano payment', 'sargapay'));
        $this->ui_custom_subtitle = $this->get_option('ui_custom_subtitle', __('Send the exact ADA amount below or pay instantly with your browser wallet.', 'sargapay'));

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        add_action('wp_enqueue_scripts', array($this, 'payment_scripts'));
    }

    /**
     * Returns the configured blockchain provider instance.
     * Falls back to Koios (no token required) if Blockfrost is selected without credentials/custom URL.
     *
     * @param bool|null $is_testnet Override testnet mode (null uses gateway setting).
     * @return Sargapay_Blockchain_Provider
     */
    public function get_provider($is_testnet = null)
    {
        $testnet = ($is_testnet === null) ? (bool) $this->testmode : (bool) $is_testnet;
        $custom_url = $testnet ? $this->custom_test_api_url : $this->custom_api_url;

        if ($this->provider === 'blockfrost') {
            $bf_key = $testnet ? $this->blockfrost_test_key : $this->blockfrost_key;
            if (!empty($bf_key) || !empty($custom_url)) {
                return new Sargapay_Provider_Blockfrost($testnet, $bf_key, $custom_url);
            }
            // Fallback to free Koios without token if Blockfrost credentials are missing.
            return new Sargapay_Provider_Koios($testnet, '', '');
        }

        $koios_token = $testnet ? $this->koios_test_token : $this->koios_token;
        return new Sargapay_Provider_Koios($testnet, $koios_token, $custom_url);
    }

    /**
     * Plugin options
     */
    public function init_form_fields()
    {
        $this->form_fields = array(
            'enabled' => array(
                'title'       => __('Enable/Disable', 'sargapay'),
                'label'       => __('Enable Sargapay Gateway', 'sargapay'),
                'type'        => 'checkbox',
                'description' => '',
                'default'     => __('no', 'sargapay'),
            ),
            'title' => array(
                'title'       => __('Title', 'sargapay'),
                'type'        => 'text',
                'description' => __('This controls the title which the user sees during checkout.', 'sargapay'),
                'default'     => __('Pay with Cardano ADA', 'sargapay'),
                'desc_tip'    => true,
            ),
            'description' => array(
                'title'       => __('Description', 'sargapay'),
                'type'        => 'textarea',
                'description' => __('This controls the description which the user sees during checkout.', 'sargapay'),
                'default'     => __('Pay using Cardano ADA via our super-cool payment gateway.', 'sargapay'),
            ),
            'testmode' => array(
                'title'       => __('Test mode', 'sargapay'),
                'label'       => __('Enable Test Mode', 'sargapay'),
                'type'        => 'checkbox',
                'description' => __('Place the payment gateway in test mode to use TESTNET.', 'sargapay'),
                'default'     => __('yes', 'sargapay'),
                'desc_tip'    => true,
            ),
            'lightWallets' => array(
                'title'       => __('Light Wallets', 'sargapay'),
                'label'       => __('Enable Light Wallets Buttons', 'sargapay'),
                'type'        => 'checkbox',
                'description' => __('Enable light wallets buttons to pay', 'sargapay'),
                'default'     => __('yes', 'sargapay'),
                'desc_tip'    => true,
            ),
            'mpk' => array(
                'title'       => __('Public Address Key for Cardano', 'sargapay'),
                'type'        => 'password',
                'description' => __('Place the Public Address Key to generate Payment Addresses.', 'sargapay'),
            ),
            'confirmations' => array(
                'title'       => __('Confirmations', 'sargapay'),
                'type'        => 'select',
                'default' => '10',
                'description' => __('Confirmations needed to accept a transaction as valid.', 'sargapay'),
                'options' => array(
                    '1' => '1',
                    '2' => '2',
                    '3' => '3',
                    '4' => '4',
                    '5' => '5',
                    '6' => '6',
                    '7' => '7',
                    '8' => '8',
                    '9' => '9',
                    '10' => '10',
                    '20' => '20',
                    '30' => '30',
                    '40' => '40',
                    '50' => '50',
                ),
                'desc_tip'    => true,
            ),
            'blockfrost_key' => array(
                'title'       => '<a href="https://blockfrost.io/">' . __('Blockfrost API Key for Mainnet', 'sargapay') . '</a>',
                'type'        => 'password',
                'description' => __('Place the API KEY to use BlockFrost to verify transactions on Mainnet.', 'sargapay'),
                'desc_tip'    => true,
            ),
            'blockfrost_test_key' => array(
                'title'       => '<a href="https://blockfrost.io/">' . __('Blockfrost API Key for Preview.', 'sargapay') . '</a>',
                'type'        => 'password',
                'description' => __('Place the API KEY to use BlockFrost to verify transactions on Preview.', 'sargapay'),
                'desc_tip'    => true,
            ),
            'currency' => array(
                'title'       => __('Currency', 'sargapay'),
                'type'        => 'select',
                'description' => __('Currency used in case default currency is not supported.', 'sargapay'),
                'default'     => 'USD',
                'options' => array(
                    'EUR' => 'EUR',
                    'USD' => 'USD',
                ),
                'desc_tip'    => true,
            ),
            'markup' => array(
                'title'       => __('Markup', 'sargapay'),
                'type'        => 'text',
                'description' => __('Add a premium to price calculation', 'sargapay'),
                'default'     => '5',
                'desc_tip'    => true,
            ),
            'time_wait' => array(
                'title'       => __('# of hours of waiting for payment', 'sargapay'),
                'type'        => 'text',
                'description' => __('Select the max number of hours to wait for payments', 'sargapay'),
                'default'     => '24',
                'desc_tip'    => true,
            ),
        );
    }

    public function admin_options()
    {
        global $hide_save_button;
        $hide_save_button = true;
        require SARGAPAY_PATH . 'admin/partials/sargapay-admin-display.php';
    }


    function process_admin_options()
    {

        parent::process_admin_options();
        $errors = 0;
        if (empty($_POST['woocommerce_sargapay_mpk'])) {
            WC_Admin_Settings::add_error(__('Error: You require a Master Public Key to generate  payment addresses.', 'sargapay'));
            $errors = 1;
        }
        if (!preg_match("/^[A-Za-z0-9_]+$/", $_POST['woocommerce_sargapay_mpk'])) {
            WC_Admin_Settings::add_error(__('Error: Invalid Character in Public Key.', 'sargapay'));
            $errors = 1;
        }
        if (empty($_POST['woocommerce_sargapay_testmode'])) {
            if (!preg_match("/^[A-Za-z0-9]+$/", $_POST['woocommerce_sargapay_blockfrost_key'])) {
                WC_Admin_Settings::add_error(__('Error: Invalid Character in BLOCKFROST API KEY for MAINNET.', 'sargapay'));
                $errors = 2;
            }
            if (empty($_POST['woocommerce_sargapay_blockfrost_key'])) {
                WC_Admin_Settings::add_error(__('Error: You need a BLOCKFROST API KEY for MAINNET to validate transactions.', 'sargapay'));
                $errors = 1;
            }
            $errors = $this->check_API_KEY(0, $_POST['woocommerce_sargapay_blockfrost_key']);
        } else if ($_POST['woocommerce_sargapay_testmode'] == 1) {
            if (!preg_match("/^[A-Za-z0-9]+$/", $_POST['woocommerce_sargapay_blockfrost_test_key'])) {
                WC_Admin_Settings::add_error(__('Error: Invalid Character in BLOCKFROST API KEY for Preview.', 'sargapay'));
                $errors = 1;
            }
            if (empty($_POST['woocommerce_sargapay_blockfrost_test_key'])) {
                WC_Admin_Settings::add_error(__('Error: You need a BLOCKFROST API KEY for Preview to validate transactions.', 'sargapay'));
                $errors = 1;
            }
            $errors = $this->check_API_KEY($_POST['woocommerce_sargapay_testmode'], $_POST['woocommerce_sargapay_blockfrost_test_key']);
        }
        return $errors === 0;
    }

    public function check_API_KEY($testmode, $apikey = '', $provider = 'blockfrost', $custom_url = '')
    {
        $is_testnet = ($testmode == 1 || $testmode === true || $testmode === 'yes');
        if ($provider === 'koios') {
            $client = new Sargapay_Provider_Koios($is_testnet, $apikey, $custom_url);
        } else {
            $client = new Sargapay_Provider_Blockfrost($is_testnet, $apikey, $custom_url);
        }

        $health = $client->health_check();
        if (empty($health['ok'])) {
            if (class_exists('WC_Admin_Settings')) {
                WC_Admin_Settings::add_error(
                    __('Error: Provider connection failed — ', 'sargapay') . esc_html($health['error'])
                );
            }
            return 1;
        }
        return 0;
    }

    private function getCurrency()
    {
        $result = new stdClass();

        if (strtolower(get_woocommerce_currency()) === "sargacardano") {
            $result->currency = "ADA";
            $result->symbol = get_woocommerce_currency_symbol();
            return $result;
        }

        // Cache supported CoinGecko currencies for 24 hours
        $supported_currencies = get_transient('sargapay_coingecko_currencies');
        if (!is_array($supported_currencies)) {
            $resp = wp_remote_get('https://api.coingecko.com/api/v3/simple/supported_vs_currencies', array('timeout' => 8));
            if (!is_wp_error($resp)) {
                $decoded = json_decode(wp_remote_retrieve_body($resp), true);
                if (is_array($decoded)) {
                    $supported_currencies = $decoded;
                    set_transient('sargapay_coingecko_currencies', $supported_currencies, DAY_IN_SECONDS);
                }
            }
        }

        if (is_array($supported_currencies) && in_array(strtolower(get_woocommerce_currency()), $supported_currencies, true)) {
            $result->currency = get_woocommerce_currency();
            $result->symbol = get_woocommerce_currency_symbol();
        } else {
            $result->currency = $this->currency ?: 'USD';
            switch ($result->currency) {
                case "ADA":
                    $result->symbol = "₳";
                    break;
                case "EUR":
                    $result->symbol = "€";
                    break;
                default:
                    $result->symbol = "$";
                    break;
            }
        }

        return $result;
    }

    /**
     * Fetch ADA price in the given currency with a 2-minute transient cache.
     *
     * @param string $currency
     * @return float|null
     */
    private function get_ada_price($currency)
    {
        if (strtoupper($currency) === 'ADA') {
            return 1.0;
        }

        $code      = strtolower($currency);
        $cache_key = 'sargapay_ada_price_' . $code;
        $cached    = get_transient($cache_key);
        if ($cached !== false && is_numeric($cached) && (float) $cached > 0) {
            return (float) $cached;
        }

        $resp = wp_remote_get(
            'https://api.coingecko.com/api/v3/simple/price?ids=cardano&vs_currencies=' . rawurlencode($code),
            array('timeout' => 8)
        );
        if (!is_wp_error($resp)) {
            $data = json_decode(wp_remote_retrieve_body($resp), true);
            if (isset($data['cardano'][$code]) && is_numeric($data['cardano'][$code]) && (float) $data['cardano'][$code] > 0) {
                $price = (float) $data['cardano'][$code];
                set_transient($cache_key, $price, 2 * MINUTE_IN_SECONDS);
                return $price;
            }
        }

        return null;
    }

    public function payment_fields()
    {
        $currencyObj = $this->getCurrency();
        $currency = $currencyObj->currency;
        $symbol = $currencyObj->symbol;
        $fiat = $this->get_ada_price($currency);

        if ($fiat !== null && $fiat > 0) {
            if ($this->testmode) {
        ?>
                <div style='text-align:center; background:#fef2f2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:6px 12px; font-weight:600; font-size:0.85rem; margin-bottom:10px;'>
                    <?php echo esc_html__("TESTNET MODE (Preview)", 'sargapay'); ?>
                </div>
            <?php
            }
            $instrucciones = $this->description;
            $cryptoMarkupPercent = $this->markup;
            if (!is_numeric($cryptoMarkupPercent)) {
                $cryptoMarkupPercent = 0.0;
            }
            $cryptoMarkup = $cryptoMarkupPercent / 100.0;
            $cryptoPriceRatio = 1.0 + $cryptoMarkup;

            global $wp;
            if (isset($wp->query_vars['order-pay'])) {
                $order_id = $wp->query_vars['order-pay'];
                $order = new WC_Order($order_id);
                $fiat_total_order = (float) $order->get_total();
            } else {
                $fiat_total_order = (float) WC()->cart->get_totals()["total"];
            }
            $cryptoTotalPreMarkup = round($fiat_total_order / $fiat, 6, PHP_ROUND_HALF_UP);
            $total_ada = number_format((float)($cryptoTotalPreMarkup * $cryptoPriceRatio), 6, '.', '');
            ?>
            <p><?php echo esc_html($instrucciones); ?></p>
            <div style='background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px; margin:8px 0;'>
                <?php if ($currency !== "ADA") { ?>
                    <p style='margin:4px 0; display:flex; justify-content:space-between;'>
                        <span><?php echo esc_html__("Currency", 'sargapay'); ?></span>
                        <strong><?php echo esc_html($currency); ?></strong>
                    </p>
                    <p style='margin:4px 0; display:flex; justify-content:space-between;'>
                        <span><?php echo esc_html__("ADA Price", 'sargapay'); ?></span>
                        <strong><?php echo esc_html($symbol) . " " . esc_html($fiat); ?></strong>
                    </p>
                <?php } ?>
                <p style='margin:4px 0; display:flex; justify-content:space-between; font-size:1.05em;'>
                    <span><?php echo esc_html__("ADA Total", 'sargapay'); ?></span>
                    <strong><?php echo esc_html($total_ada); ?> ₳*</strong>
                </p>
            </div>
            <p style='text-align: center; font-size:0.85rem; color:#64748b; margin-top:6px;'>
                <?php echo "* " . esc_html__("ADA exchange rate is locked when your order is placed.", 'sargapay'); ?>
            </p>
        <?php
        } else {
        ?>
            <p><?php echo esc_html__("Unable to fetch the current ADA exchange rate. Please try again in a moment.", 'sargapay'); ?></p>
<?php
        }
    }

    public function payment_scripts()
    {
    }

    public function validate_fields()
    {
        return true;
    }

    /**
     * Atomically claim an unused address from the DB pool, or derive one on-demand in pure PHP.
     *
     * @param WC_Order $order
     * @param string   $total_ada
     * @param float    $fiat
     * @param string   $currency
     * @return bool
     */
    private function claim_or_derive_address($order, $total_ada, $fiat, $currency)
    {
        global $wpdb;
        $table      = $wpdb->prefix . 'wc_sargapay_address';
        $mpk        = $this->mpk;
        $is_testnet = (bool) $this->testmode;
        $testnet    = $is_testnet ? 1 : 0;
        $order_id   = $order->get_id();
        $created    = $order->get_date_created();
        $assigned   = $created ? $created->getTimestamp() : time();

        // 1. Try up to 3 times to atomically claim an existing 'unused' address from the pool.
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $candidate = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT id FROM {$table} WHERE testnet = %d AND status_order = %s AND mpk = %s ORDER BY id ASC LIMIT 1",
                    $testnet,
                    'unused',
                    $mpk
                )
            );

            if (!$candidate) {
                break;
            }

            $updated = $wpdb->query(
                $wpdb->prepare(
                    "UPDATE {$table}
                     SET status_order = 'on-hold', last_checked = 0, assigned_at = %d, order_id = %d, order_amount = %f, ada_price = %f, currency = %s
                     WHERE id = %d AND status_order = 'unused'",
                    $assigned,
                    $order_id,
                    (float) $total_ada,
                    (float) $fiat,
                    $currency,
                    (int) $candidate->id
                )
            );

            if ($updated === 1) {
                return true;
            }
        }

        // 2. Pool is empty — derive the next address on-demand using pure PHP (Sargapay_Cardano_Address).
        require_once __DIR__ . '/class-sargapay-cardano-address.php';
        if (empty($mpk) || !Sargapay_Cardano_Address::is_supported()) {
            return false;
        }

        $max_index = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT MAX(address_index) FROM {$table} WHERE testnet = %d AND mpk = %s",
                $testnet,
                $mpk
            )
        );
        $next_index = ($max_index === null) ? 0 : ((int) $max_index + 1);

        try {
            $pay_address = Sargapay_Cardano_Address::derive_base_address($mpk, $next_index, $is_testnet);
        } catch (Exception $e) {
            sargapay_plugin_log('Pure-PHP address derivation failed: ' . $e->getMessage(), 'error');
            return false;
        }

        $inserted = $wpdb->insert(
            $table,
            array(
                'mpk'           => $mpk,
                'address_index' => $next_index,
                'pay_address'   => $pay_address,
                'status_order'  => 'on-hold',
                'last_checked'  => 0,
                'assigned_at'   => $assigned,
                'order_id'      => $order_id,
                'order_amount'  => (float) $total_ada,
                'ada_price'     => (float) $fiat,
                'currency'      => $currency,
                'testnet'       => $testnet,
            ),
            array('%s', '%d', '%s', '%s', '%d', '%d', '%d', '%f', '%f', '%s', '%d')
        );

        if ($inserted === false) {
            sargapay_plugin_log('ERROR INSERT DERIVED ADDRESS::' . $wpdb->last_error, 'error');
            return false;
        }

        return true;
    }

    /**
     * Refill the unused address pool in PHP up to $target addresses (called by cron).
     *
     * @param int $target
     * @return int Number of new addresses generated.
     */
    public function refill_address_pool($target = 20)
    {
        require_once __DIR__ . '/class-sargapay-cardano-address.php';
        if (empty($this->mpk) || !Sargapay_Cardano_Address::is_supported()) {
            return 0;
        }

        global $wpdb;
        $table      = $wpdb->prefix . 'wc_sargapay_address';
        $is_testnet = (bool) $this->testmode;
        $testnet    = $is_testnet ? 1 : 0;

        $unused_count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE testnet = %d AND status_order = 'unused' AND mpk = %s",
                $testnet,
                $this->mpk
            )
        );

        $needed = max(0, (int) $target - $unused_count);
        if ($needed === 0) {
            return 0;
        }

        $max_index = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT MAX(address_index) FROM {$table} WHERE testnet = %d AND mpk = %s",
                $testnet,
                $this->mpk
            )
        );
        $next_index = ($max_index === null) ? 0 : ((int) $max_index + 1);
        $generated  = 0;

        for ($i = 0; $i < $needed; $i++) {
            try {
                $addr = Sargapay_Cardano_Address::derive_base_address($this->mpk, $next_index, $is_testnet);
            } catch (Exception $e) {
                sargapay_plugin_log('Pool refill derivation failed: ' . $e->getMessage(), 'error');
                break;
            }

            $ok = $wpdb->insert(
                $table,
                array(
                    'mpk'           => $this->mpk,
                    'address_index' => $next_index,
                    'pay_address'   => $addr,
                    'status_order'  => 'unused',
                    'last_checked'  => 0,
                    'assigned_at'   => 0,
                    'order_id'      => 0,
                    'order_amount'  => 0.00,
                    'ada_price'     => 0.00,
                    'currency'      => '',
                    'testnet'       => $testnet,
                ),
                array('%s', '%d', '%s', '%s', '%d', '%d', '%d', '%f', '%f', '%s', '%d')
            );
            if ($ok !== false) {
                $generated++;
            }
            $next_index++;
        }

        return $generated;
    }

    public function process_payment($order_id)
    {
        global $woocommerce;
        $order = wc_get_order($order_id);
        $order->update_status('on-hold', __('Awaiting valid Cardano payment', 'sargapay'));

        $currencyObj = $this->getCurrency();
        $currency    = $currencyObj->currency;
        $fiat        = $this->get_ada_price($currency);

        if ($fiat !== null && $fiat > 0) {
            $cryptoMarkupPercent = is_numeric($this->markup) ? (float) $this->markup : 0.0;
            $cryptoPriceRatio    = 1.0 + ($cryptoMarkupPercent / 100.0);
            $fiat_total_order    = (float) $order->get_total();
            $cryptoTotalPreMarkup = round($fiat_total_order / $fiat, 6, PHP_ROUND_HALF_UP);
            $total_ada           = number_format((float) ($cryptoTotalPreMarkup * $cryptoPriceRatio), 6, '.', '');

            if ($this->claim_or_derive_address($order, $total_ada, $fiat, $currency)) {
                if ($woocommerce && $woocommerce->cart) {
                    $woocommerce->cart->empty_cart();
                }
                return array(
                    'result'   => 'success',
                    'redirect' => $this->get_return_url($order),
                );
            }
        }

        $error_msg = __('Unable to generate a Cardano payment address. Please contact the store administrator.', 'sargapay');
        $order->update_status('failed', __('Payment error: ', 'sargapay') . $error_msg);
        wc_add_notice($error_msg, 'error');
        return array(
            'result'   => 'failure',
            'redirect' => wc_get_checkout_url(),
        );
    }

    public function webhook()
    {
    }
}
