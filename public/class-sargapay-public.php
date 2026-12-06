<?php

/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://sargatxet.cloud/
 * @since      1.0.0
 *
 * @package    sargapay
 * @subpackage sargapay/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @since      1.0.0
 * @package    sargapay
 * @subpackage sargapay/Public
 * @author     trakadev <trakadev@protonmail.com>
 */
class Sargapay_Public
{

	/**
	 * The ID of this plugin.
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
	 * Unique ID for this class.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $id    The ID of this class.
	 */
	private $id;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of the plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $version)
	{

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
		$this->id     = $this->plugin_name . '-public';
	}

	/**
	 * Register the JavaScript and stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_public_resources()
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
		wp_enqueue_style($this->id,  SARGAPAY_URL . 'public/css/sargapay-public.css', array(), $this->version, 'all');
		wp_enqueue_script($this->id, SARGAPAY_URL . 'public/js/sargapay-public.js', array('jquery'), $this->version, false);
		if ((is_checkout() && !empty(is_wc_endpoint_url('order-received'))) || is_account_page()) {
			wp_enqueue_style('modals_thanks', SARGAPAY_URL . 'paymentGateway/cardano/assets/css/modal_thank_you.css', array(), $this->version);
			wp_enqueue_style('wallet_btn', SARGAPAY_URL . 'paymentGateway/cardano/assets/css/wallets_btns.css', array(), $this->version);
		}
	}

	// Enqueue lightweight CIP-30 wallet script ONLY on Order Received and My Account order pages
	public function load_gen_address()
	{
		$is_order_received = (function_exists('is_checkout') && is_checkout() && function_exists('is_wc_endpoint_url') && !empty(is_wc_endpoint_url('order-received')));
		$is_account        = (function_exists('is_account_page') && is_account_page());

		if (!$is_order_received && !$is_account) {
			return;
		}

		$gateways   = function_exists('WC') && WC()->payment_gateways ? WC()->payment_gateways->payment_gateways() : array();
		$gateway    = isset($gateways['sargapay_cardano']) ? $gateways['sargapay_cardano'] : null;
		$is_testnet = ($gateway && $gateway->testmode) ? 1 : 0;
		$network    = $is_testnet === 1 ? 0 : 1; // 1 = Mainnet, 0 = Preview Testnet

		$asset_file = SARGAPAY_PATH . 'build/frontend/wallets.asset.php';
		$deps       = array();
		$ver        = $this->version;
		if (file_exists($asset_file)) {
			$asset = require $asset_file;
			$deps  = isset($asset['dependencies']) ? $asset['dependencies'] : array();
			$ver   = isset($asset['version']) ? $asset['version'] : $this->version;
		}

		wp_enqueue_script(
			'sargapay-frontend-wallets',
			SARGAPAY_URL . 'build/frontend/wallets.js',
			$deps,
			$ver,
			true
		);

		wp_localize_script('sargapay-frontend-wallets', 'sargapayWalletsConfig', array(
			'rest_url'      => esc_url_raw(rest_url('sargapay/v1/')),
			'nonce'         => wp_create_nonce('wp_rest'),
			'network'       => $network,
			'i18n'          => array(
				'noWallet'      => esc_html__('No Cardano wallet extensions detected. Install Lace, Eternl, Vespr, Typhon, or Yoroi — or send manually using the address above.', 'sargapay'),
				'unknownError'  => esc_html__('Something went wrong while building the transaction.', 'sargapay'),
				'paid'          => esc_html__('Payment Submitted!', 'sargapay'),
				'wrongNetwork'  => esc_html__('Wrong network selected in your wallet. Please switch to the required Cardano network and try again.', 'sargapay'),
				'copied'        => esc_html__('Copied!', 'sargapay'),
				'building'      => esc_html__('Building transaction...', 'sargapay'),
				'signing'       => esc_html__('Waiting for wallet signature...', 'sargapay'),
				'submitting'    => esc_html__('Submitting transaction...', 'sargapay'),
				'viewExplorer'  => esc_html__('View on Explorer', 'sargapay'),
				'payWith'       => esc_html__('Pay with', 'sargapay'),
			),
		));

		if ($is_account) {
			wp_enqueue_script('wp_sarga_countDown', SARGAPAY_URL . 'paymentGateway/cardano/assets/js/countDown.js', array('jquery'), $this->version, true);
		}
	}
}
