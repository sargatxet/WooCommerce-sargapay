<?php
/*
    SargaPay. Cardano gateway plug-in for Woocommerce.
    Copyright (C) 2021  Sargatxet Pools

    This program is free software: you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.
*/

if (!defined('WPINC') && !defined('SARGAPAY_TESTING')) {
    die;
}

require_once __DIR__ . '/interface-sargapay-provider.php';

/**
 * Blockfrost / Blockfrost-compatible provider (works with hosted Blockfrost, Dolos, Yaci Store, or Blockfrost RYO).
 */
class Sargapay_Provider_Blockfrost implements Sargapay_Blockchain_Provider
{
    /** @var bool */
    private $is_testnet;

    /** @var string */
    private $api_key;

    /** @var string */
    private $base_url;

    /**
     * @param bool   $is_testnet True for Preview testnet, false for Mainnet.
     * @param string $api_key    Blockfrost project_id (optional when using a custom self-hosted URL).
     * @param string $custom_url Optional custom Blockfrost-compatible base URL.
     */
    public function __construct($is_testnet = false, $api_key = '', $custom_url = '')
    {
        $this->is_testnet = (bool) $is_testnet;
        $this->api_key    = trim((string) $api_key);

        if (!empty($custom_url)) {
            $this->base_url = rtrim(trim($custom_url), '/');
        } else {
            $this->base_url = $this->is_testnet
                ? 'https://cardano-preview.blockfrost.io/api/v0'
                : 'https://cardano-mainnet.blockfrost.io/api/v0';
        }
    }

    public function get_base_url()
    {
        return $this->base_url;
    }

    protected function request($method, $endpoint, $body = null, $content_type = 'application/json')
    {
        $url     = $this->base_url . '/' . ltrim($endpoint, '/');
        $headers = array(
            'Content-Type' => $content_type,
        );
        if ($this->api_key !== '') {
            $headers['project_id'] = $this->api_key;
        }

        $args = array(
            'method'      => $method,
            'timeout'     => 10,
            'redirection' => 5,
            'blocking'    => true,
            'headers'     => $headers,
        );

        if ($body !== null) {
            $args['body'] = $body;
        }

        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            return array(
                'code' => 0,
                'body' => null,
                'raw'  => '',
                'err'  => $response->get_error_message(),
            );
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $raw  = wp_remote_retrieve_body($response);
        $json = json_decode($raw);

        return array(
            'code' => $code,
            'body' => $json,
            'raw'  => $raw,
            'err'  => '',
        );
    }

    public function health_check()
    {
        $res = $this->request('GET', '');
        if ($res['code'] === 200 && isset($res['body']->version)) {
            return array('ok' => true, 'error' => '');
        }
        if (isset($res['body']->status_code)) {
            return array(
                'ok'    => false,
                'error' => sprintf(
                    'Code %s: %s (%s)',
                    $res['body']->status_code,
                    $res['body']->error ?? 'Error',
                    $res['body']->message ?? ''
                ),
            );
        }
        return array(
            'ok'    => false,
            'error' => !empty($res['err']) ? $res['err'] : ('Connection failed (HTTP ' . $res['code'] . ')'),
        );
    }

    /** Clock-skew tolerance (seconds) between store server clock and Cardano block_time. */
    const CLOCK_SKEW_GRACE_SECONDS = 60;

    public function get_confirmations($payment_address, $payment_amount, $order_created_ts)
    {
        $result                    = new stdClass();
        $result->error             = 0;
        $result->error_msg         = '';
        $result->confirmations     = 0;
        $result->tx_hash           = '';
        $result->received_lovelace = 0;

        $addr_res = $this->request('GET', 'addresses/' . rawurlencode($payment_address));
        if ($addr_res['code'] === 404 || (isset($addr_res['body']->status_code) && (int) $addr_res['body']->status_code === 404)) {
            $result->error     = 404;
            $result->error_msg = isset($addr_res['body']->message) ? $addr_res['body']->message : 'Address not found on chain';
            return $result;
        }

        if ($addr_res['code'] !== 200 || !isset($addr_res['body']->amount)) {
            $result->error     = $addr_res['code'] ?: 500;
            $result->error_msg = !empty($addr_res['err']) ? $addr_res['err'] : 'Blockfrost address request failed';
            return $result;
        }

        $txs_res = $this->request('GET', 'addresses/' . rawurlencode($payment_address) . '/transactions?order=desc');
        if ($txs_res['code'] !== 200 || !is_array($txs_res['body'])) {
            $result->error     = $txs_res['code'] ?: 500;
            $result->error_msg = !empty($txs_res['err']) ? $txs_res['err'] : 'Blockfrost transactions request failed';
            return $result;
        }

        $expected_lovelace    = (int) round((float) $payment_amount * 1000000);
        $min_allowed_ts       = max(0, (int) $order_created_ts - self::CLOCK_SKEW_GRACE_SECONDS);
        $accumulated_lovelace = 0;
        $min_confirmations    = null;
        $matched_tx_hash      = '';

        foreach ($txs_res['body'] as $tx_item) {
            if (empty($tx_item->tx_hash)) {
                continue;
            }
            $tx_res = $this->request('GET', 'txs/' . rawurlencode($tx_item->tx_hash));
            if ($tx_res['code'] !== 200 || empty($tx_res['body']->block)) {
                continue;
            }

            $block_res = $this->request('GET', 'blocks/' . rawurlencode($tx_res['body']->block));
            if ($block_res['code'] !== 200 || !isset($block_res['body']->time, $block_res['body']->confirmations)) {
                continue;
            }

            if ((int) $block_res['body']->time < $min_allowed_ts) {
                continue;
            }

            $utxo_res = $this->request('GET', 'txs/' . rawurlencode($tx_item->tx_hash) . '/utxos');
            if ($utxo_res['code'] !== 200 || !isset($utxo_res['body']->inputs, $utxo_res['body']->outputs)) {
                continue;
            }

            $internal = false;
            foreach ($utxo_res['body']->inputs as $input) {
                if (isset($input->address) && $input->address === $payment_address) {
                    $internal = true;
                    break;
                }
            }
            if ($internal) {
                continue;
            }

            $tx_lovelace = 0;
            foreach ($utxo_res['body']->outputs as $output) {
                if (isset($output->address) && $output->address === $payment_address && !empty($output->amount)) {
                    foreach ($output->amount as $asset) {
                        if (isset($asset->unit, $asset->quantity) && $asset->unit === 'lovelace') {
                            $tx_lovelace += (int) $asset->quantity;
                        }
                    }
                }
            }

            if ($tx_lovelace > 0) {
                $accumulated_lovelace += $tx_lovelace;
                $matched_tx_hash = (string) $tx_item->tx_hash;
                $tx_confs = (int) $block_res['body']->confirmations;
                if ($min_confirmations === null || $tx_confs < $min_confirmations) {
                    $min_confirmations = $tx_confs;
                }
                if ($accumulated_lovelace >= $expected_lovelace) {
                    $result->confirmations     = $min_confirmations;
                    $result->tx_hash           = $matched_tx_hash;
                    $result->received_lovelace = $accumulated_lovelace;
                    return $result;
                }
            }
        }

        $result->tx_hash           = $matched_tx_hash;
        $result->received_lovelace = $accumulated_lovelace;
        return $result;
    }

    public function get_protocol_parameters()
    {
        $block_res = $this->request('GET', 'blocks/latest');
        if ($block_res['code'] !== 200 || !isset($block_res['body']->slot, $block_res['body']->epoch)) {
            return array('ok' => false, 'error' => 'Unable to fetch latest block from Blockfrost');
        }

        $current_slot = (int) $block_res['body']->slot;
        $epoch_no     = (int) $block_res['body']->epoch;

        $cache_key = 'sargapay_bf_params_' . ($this->is_testnet ? 'preview_' : 'mainnet_') . $epoch_no;
        $cached    = function_exists('get_transient') ? get_transient($cache_key) : false;

        if (is_array($cached)) {
            return array(
                'ok'           => true,
                'params'       => $cached,
                'current_slot' => $current_slot,
            );
        }

        $params_res = $this->request('GET', 'epochs/latest/parameters');
        if ($params_res['code'] !== 200 || empty($params_res['body'])) {
            return array('ok' => false, 'error' => 'Unable to fetch protocol parameters from Blockfrost');
        }

        $p = $params_res['body'];
        $normalized = array(
            'minFeeA'             => (int) ($p->min_fee_a ?? 44),
            'minFeeB'             => (int) ($p->min_fee_b ?? 155381),
            'stakeKeyDeposit'     => (int) ($p->key_deposit ?? 2000000),
            'lovelacePerUtxoWord' => (int) ($p->coins_per_utxo_size ?? 4310),
            'coinsPerUtxoByte'    => (int) ($p->coins_per_utxo_size ?? 4310),
            'collateralPercent'   => (int) ($p->collateral_percent ?? 150),
            'priceSteps'          => (float) ($p->price_step ?? 0.0000721),
            'priceMem'            => (float) ($p->price_mem ?? 0.0577),
            'maxTxSize'           => (int) ($p->max_tx_size ?? 16384),
            'maxValueSize'        => (int) ($p->max_val_size ?? 5000),
            'minFeeRefScriptCostPerByte' => (float) ($p->min_fee_ref_script_cost_per_byte ?? 15),
        );

        if (function_exists('set_transient')) {
            set_transient($cache_key, $normalized, HOUR_IN_SECONDS * 6);
        }

        return array(
            'ok'           => true,
            'params'       => $normalized,
            'current_slot' => $current_slot,
        );
    }

    public function submit_tx($cbor_hex)
    {
        $binary = @hex2bin(trim($cbor_hex));
        if ($binary === false) {
            return array('ok' => false, 'error' => 'Invalid CBOR hex payload');
        }

        $res = $this->request('POST', 'tx/submit', $binary, 'application/cbor');
        if ($res['code'] === 200 || $res['code'] === 202) {
            $tx_hash = is_string($res['body']) ? $res['body'] : trim($res['raw'], "\" \n\r");
            return array('ok' => true, 'tx_hash' => $tx_hash);
        }

        return array(
            'ok'    => false,
            'error' => !empty($res['raw']) ? $res['raw'] : ('Blockfrost submit failed with HTTP ' . $res['code']),
        );
    }
}
