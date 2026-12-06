<?php
/*
    SargaPay. Cardano gateway plug-in for Woocommerce.
    Copyright (C) 2021  Sargatxet Pools

    This program is free software: you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.
*/

if (!defined('WPINC')) {
    die;
}

/**
 * Nonce-protected WordPress REST proxy for CIP-30 browser wallet transactions.
 * Keeps all provider API keys (Koios token, Blockfrost project_id, custom self-hosted URLs) strictly server-side.
 */
class Sargapay_REST_Tx
{
    public function register_routes()
    {
        $namespace = 'sargapay/v1';

        register_rest_route(
            $namespace,
            '/tx/params',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array($this, 'get_tx_params'),
                'permission_callback' => array($this, 'verify_public_nonce'),
            )
        );

        register_rest_route(
            $namespace,
            '/tx/submit',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array($this, 'submit_tx'),
                'permission_callback' => array($this, 'verify_public_nonce'),
            )
        );
    }

    /**
     * Verify WordPress REST nonce (works for both logged-in customers and WooCommerce guests).
     *
     * @param WP_REST_Request $request
     * @return bool|WP_Error
     */
    public function verify_public_nonce(WP_REST_Request $request)
    {
        $nonce = $request->get_header('X-WP-Nonce');
        if (empty($nonce)) {
            $nonce = $request->get_param('_wpnonce');
        }
        if (empty($nonce) || !wp_verify_nonce($nonce, 'wp_rest')) {
            return new WP_Error(
                'sargapay_invalid_nonce',
                __('Security check failed. Please refresh the page and try again.', 'sargapay'),
                array('status' => 403)
            );
        }
        return true;
    }

    /**
     * GET /sargapay/v1/tx/params
     */
    public function get_tx_params(WP_REST_Request $request)
    {
        $gateways = WC()->payment_gateways->payment_gateways();
        if (empty($gateways['sargapay_cardano'])) {
            return new WP_REST_Response(array('error' => __('Gateway unavailable', 'sargapay')), 503);
        }

        $gateway    = $gateways['sargapay_cardano'];
        $is_testnet = (bool) $gateway->testmode;
        $provider   = $gateway->get_provider($is_testnet);
        $res        = $provider->get_protocol_parameters();

        if (empty($res['ok'])) {
            return new WP_REST_Response(
                array('error' => $res['error'] ?? __('Unable to load protocol parameters', 'sargapay')),
                502
            );
        }

        return new WP_REST_Response(
            array(
                'network'      => $is_testnet ? 0 : 1,
                'current_slot' => (int) $res['current_slot'],
                'params'       => $res['params'],
            ),
            200
        );
    }

    /**
     * POST /sargapay/v1/tx/submit
     */
    public function submit_tx(WP_REST_Request $request)
    {
        $cbor = trim((string) $request->get_param('cbor'));
        if ($cbor === '' || strlen($cbor) > 65536 || !ctype_xdigit($cbor)) {
            return new WP_REST_Response(
                array('error' => __('Invalid signed transaction payload.', 'sargapay')),
                400
            );
        }

        $gateways = WC()->payment_gateways->payment_gateways();
        if (empty($gateways['sargapay_cardano'])) {
            return new WP_REST_Response(array('error' => __('Gateway unavailable', 'sargapay')), 503);
        }

        $gateway    = $gateways['sargapay_cardano'];
        $is_testnet = (bool) $gateway->testmode;
        $provider   = $gateway->get_provider($is_testnet);
        $res        = $provider->submit_tx($cbor);

        if (empty($res['ok'])) {
            return new WP_REST_Response(
                array('error' => $res['error'] ?? __('Transaction submission failed.', 'sargapay')),
                502
            );
        }

        return new WP_REST_Response(
            array('tx_hash' => $res['tx_hash']),
            200
        );
    }
}
