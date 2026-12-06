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

/**
 * Common interface for Cardano blockchain data providers (Koios, Blockfrost, self-hosted).
 */
interface Sargapay_Blockchain_Provider
{
    /**
     * Verify connectivity and credentials for the provider.
     *
     * @return array{ok: bool, error: string}
     */
    public function health_check();

    /**
     * Check payment confirmations for a given address and expected ADA amount.
     *
     * @param string $payment_address   Bech32 Cardano address.
     * @param float  $payment_amount    Expected order amount in ADA.
     * @param int    $order_created_ts  Unix timestamp when the order was created.
     * @return stdClass { error: int, error_msg: string, confirmations: int }
     */
    public function get_confirmations($payment_address, $payment_amount, $order_created_ts);

    /**
     * Fetch normalized protocol parameters and current slot for client-side tx building.
     *
     * @return array{ok: bool, params?: array, current_slot?: int, error?: string}
     */
    public function get_protocol_parameters();

    /**
     * Submit a signed CBOR-encoded Cardano transaction.
     *
     * @param string $cbor_hex Hex-encoded CBOR transaction bytes.
     * @return array{ok: bool, tx_hash?: string, error?: string}
     */
    public function submit_tx($cbor_hex);
}
