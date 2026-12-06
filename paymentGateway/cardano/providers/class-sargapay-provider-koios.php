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
 * Koios REST API v1 provider (free decentralized default; optional bearer token or custom self-hosted URL).
 */
class Sargapay_Provider_Koios implements Sargapay_Blockchain_Provider
{
    /** @var bool */
    private $is_testnet;

    /** @var string */
    private $token;

    /** @var string */
    private $base_url;

    /**
     * @param bool   $is_testnet True for Preview testnet, false for Mainnet.
     * @param string $token      Optional Koios Bearer token.
     * @param string $custom_url Optional custom Koios base URL (e.g. https://koios.mydomain.com/api/v1).
     */
    public function __construct($is_testnet = false, $token = '', $custom_url = '')
    {
        $this->is_testnet = (bool) $is_testnet;
        $this->token      = trim((string) $token);

        if (!empty($custom_url)) {
            $this->base_url = rtrim(trim($custom_url), '/');
        } else {
            $this->base_url = $this->is_testnet
                ? 'https://preview.koios.rest/api/v1'
                : 'https://api.koios.rest/api/v1';
        }
    }

    public function get_base_url()
    {
        return $this->base_url;
    }

    private function build_headers($content_type = 'application/json')
    {
        $headers = array(
            'Accept'       => 'application/json',
            'Content-Type' => $content_type,
        );
        if ($this->token !== '') {
            $headers['Authorization'] = 'Bearer ' . $this->token;
        }
        return $headers;
    }

    protected function request($method, $endpoint, $body = null, $content_type = 'application/json')
    {
        $url  = $this->base_url . '/' . ltrim($endpoint, '/');
        $args = array(
            'method'      => $method,
            'timeout'     => 15,
            'redirection' => 5,
            'blocking'    => true,
            'headers'     => $this->build_headers($content_type),
        );

        if ($body !== null) {
            $args['body'] = ($content_type === 'application/json' && !is_string($body))
                ? wp_json_encode($body)
                : $body;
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
        $res = $this->request('GET', 'tip');
        if ($res['code'] === 200 && is_array($res['body']) && !empty($res['body'][0]->abs_slot)) {
            return array('ok' => true, 'error' => '');
        }
        $msg = !empty($res['err']) ? $res['err'] : ('Koios API returned HTTP ' . $res['code']);
        return array('ok' => false, 'error' => $msg);
    }

    /** Clock-skew tolerance (seconds) between store server clock and Cardano block_time. */
    const CLOCK_SKEW_GRACE_SECONDS = 60;

    /**
     * Fetch current chain tip block height from Koios /tip.
     *
     * @return int|null
     */
    public function get_tip_height()
    {
        $tip_res = $this->request('GET', 'tip');
        if ($tip_res['code'] === 200 && is_array($tip_res['body']) && !empty($tip_res['body'][0])) {
            if (isset($tip_res['body'][0]->block_height)) {
                return (int) $tip_res['body'][0]->block_height;
            }
            if (isset($tip_res['body'][0]->block_no)) {
                return (int) $tip_res['body'][0]->block_no;
            }
        }
        return null;
    }

    public function get_confirmations($payment_address, $payment_amount, $order_created_ts)
    {
        $batch = $this->get_batch_confirmations(array(
            array(
                'key'              => 'single',
                'address'          => $payment_address,
                'amount'           => (float) $payment_amount,
                'order_created_ts' => (int) $order_created_ts,
            ),
        ));
        return $batch['single'];
    }

    /**
     * Batch-validate multiple pending orders using at most 3 Koios HTTP calls total
     * (1x /address_txs, 1x /tx_info, 1x /tip) instead of 3 calls per order.
     *
     * @param array $items List of ['key' => mixed, 'address' => string, 'amount' => float, 'order_created_ts' => int].
     * @return array Map of key => stdClass confirmation result.
     */
    public function get_batch_confirmations(array $items)
    {
        $results = array();
        if (empty($items)) {
            return $results;
        }

        $addresses = array();
        foreach ($items as $item) {
            $res                    = new stdClass();
            $res->error             = 0;
            $res->error_msg         = '';
            $res->confirmations     = 0;
            $res->tx_hash           = '';
            $res->received_lovelace = 0;
            $results[$item['key']]  = $res;
            $addresses[]            = $item['address'];
        }

        $unique_addresses = array_values(array_unique($addresses));
        $txs_res = $this->request('POST', 'address_txs', array(
            '_addresses' => $unique_addresses,
        ));

        if ($txs_res['code'] !== 200 || !is_array($txs_res['body'])) {
            $err_code = $txs_res['code'] ?: 500;
            $err_msg  = !empty($txs_res['err']) ? $txs_res['err'] : 'Koios address_txs request failed';
            foreach ($items as $item) {
                $results[$item['key']]->error     = $err_code;
                $results[$item['key']]->error_msg = $err_msg;
            }
            return $results;
        }

        if (empty($txs_res['body'])) {
            foreach ($items as $item) {
                $results[$item['key']]->error     = 404;
                $results[$item['key']]->error_msg = 'No transactions found for address';
            }
            return $results;
        }

        // Collect all candidate hashes across all items (applying clock-skew grace window).
        $earliest_ts = null;
        foreach ($items as $item) {
            $min_ts = max(0, (int) $item['order_created_ts'] - self::CLOCK_SKEW_GRACE_SECONDS);
            if ($earliest_ts === null || $min_ts < $earliest_ts) {
                $earliest_ts = $min_ts;
            }
        }

        $candidate_hashes = array();
        foreach ($txs_res['body'] as $tx_entry) {
            if (isset($tx_entry->block_time, $tx_entry->tx_hash) && (int) $tx_entry->block_time >= (int) $earliest_ts) {
                $candidate_hashes[$tx_entry->tx_hash] = true;
            }
        }

        if (empty($candidate_hashes)) {
            return $results;
        }

        $info_res = $this->request('POST', 'tx_info', array(
            '_tx_hashes'   => array_keys($candidate_hashes),
            '_inputs'      => true,
            '_metadata'    => false,
            '_assets'      => false,
            '_withdrawals' => false,
            '_certs'       => false,
            '_scripts'     => false,
        ));

        if ($info_res['code'] !== 200 || !is_array($info_res['body'])) {
            $err_code = $info_res['code'] ?: 500;
            $err_msg  = !empty($info_res['err']) ? $info_res['err'] : 'Koios tx_info request failed';
            foreach ($items as $item) {
                $results[$item['key']]->error     = $err_code;
                $results[$item['key']]->error_msg = $err_msg;
            }
            return $results;
        }

        $tip_height = $this->get_tip_height();

        foreach ($items as $item) {
            $results[$item['key']] = $this->evaluate_tx_info(
                $info_res['body'],
                $item['address'],
                (float) $item['amount'],
                (int) $item['order_created_ts'],
                $tip_height
            );
        }

        return $results;
    }

    /**
     * Pure evaluation helper (unit-testable without network calls).
     *
     * @param array    $tx_infos
     * @param string   $payment_address
     * @param float    $payment_amount
     * @param int      $order_created_ts
     * @param int|null $tip_height Current chain tip block height from Koios /tip.
     * @return stdClass
     */
    public function evaluate_tx_info(array $tx_infos, $payment_address, $payment_amount, $order_created_ts, $tip_height = null)
    {
        $result                    = new stdClass();
        $result->error             = 0;
        $result->error_msg         = '';
        $result->confirmations     = 0;
        $result->tx_hash           = '';
        $result->received_lovelace = 0;

        $expected_lovelace    = (int) round((float) $payment_amount * 1000000);
        $min_allowed_ts       = max(0, (int) $order_created_ts - self::CLOCK_SKEW_GRACE_SECONDS);
        $accumulated_lovelace = 0;
        $min_confirmations    = null;
        $matched_tx_hash      = '';

        foreach ($tx_infos as $tx) {
            if (!isset($tx->tx_timestamp) || (int) $tx->tx_timestamp < $min_allowed_ts) {
                continue;
            }

            // Skip self-spend / internal deposit if input comes from the exact payment address.
            $internal = false;
            if (!empty($tx->inputs) && is_array($tx->inputs)) {
                foreach ($tx->inputs as $input) {
                    $in_addr = isset($input->payment_addr->bech32) ? $input->payment_addr->bech32 : '';
                    if ($in_addr === $payment_address) {
                        $internal = true;
                        break;
                    }
                }
            }
            if ($internal) {
                continue;
            }

            $tx_lovelace = 0;
            if (!empty($tx->outputs) && is_array($tx->outputs)) {
                foreach ($tx->outputs as $output) {
                    $out_addr = isset($output->payment_addr->bech32) ? $output->payment_addr->bech32 : '';
                    if ($out_addr === $payment_address && isset($output->value)) {
                        $tx_lovelace += (int) $output->value;
                    }
                }
            }

            if ($tx_lovelace > 0) {
                $accumulated_lovelace += $tx_lovelace;
                if (!empty($tx->tx_hash)) {
                    $matched_tx_hash = (string) $tx->tx_hash;
                }
                if (isset($tx->num_confirmations)) {
                    $tx_confs = (int) $tx->num_confirmations;
                } elseif ($tip_height !== null && isset($tx->block_height) && (int) $tx->block_height > 0) {
                    $tx_confs = max(1, (int) $tip_height - (int) $tx->block_height + 1);
                } else {
                    $tx_confs = 0;
                }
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
        $tip_res = $this->request('GET', 'tip');
        if ($tip_res['code'] !== 200 || empty($tip_res['body'][0])) {
            return array('ok' => false, 'error' => 'Unable to fetch Cardano tip from Koios');
        }

        $tip          = $tip_res['body'][0];
        $epoch_no     = (int) $tip->epoch_no;
        $current_slot = (int) $tip->abs_slot;

        $cache_key = 'sargapay_koios_params_' . ($this->is_testnet ? 'preview_' : 'mainnet_') . $epoch_no;
        $cached    = function_exists('get_transient') ? get_transient($cache_key) : false;

        if (is_array($cached)) {
            return array(
                'ok'           => true,
                'params'       => $cached,
                'current_slot' => $current_slot,
            );
        }

        $params_res = $this->request('GET', 'epoch_params?_epoch_no=' . $epoch_no);
        if ($params_res['code'] !== 200 || empty($params_res['body'][0])) {
            return array('ok' => false, 'error' => 'Unable to fetch epoch parameters from Koios');
        }

        $p = $params_res['body'][0];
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

        $res = $this->request('POST', 'submittx', $binary, 'application/cbor');
        if ($res['code'] === 202 || $res['code'] === 200) {
            $tx_hash = is_string($res['body']) ? $res['body'] : trim($res['raw'], "\" \n\r");
            return array('ok' => true, 'tx_hash' => $tx_hash);
        }

        return array(
            'ok'    => false,
            'error' => !empty($res['raw']) ? $res['raw'] : ('Koios submittx failed with HTTP ' . $res['code']),
        );
    }
}
