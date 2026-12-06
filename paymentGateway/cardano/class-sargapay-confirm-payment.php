<?php
/*
    SargaPay. Cardano gateway plug-in for Woocommerce. 
    Copyright (C) 2021  Sargatxet Pools

    This program is free software: you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program.  If not, see <http://www.gnu.org/licenses/>.
*/

if (!defined('WPINC')) {
    die;
}

class Sargapay_ConfirmPayment
{
    const CRON_LOCK_KEY = 'sargapay_cron_lock';
    const CRON_LOCK_TTL = 120;

    function sargapay_check_all_pendding_orders()
    {
        if (function_exists('get_transient') && get_transient(self::CRON_LOCK_KEY)) {
            return;
        }
        if (function_exists('set_transient')) {
            set_transient(self::CRON_LOCK_KEY, time(), self::CRON_LOCK_TTL);
        }

        try {
            $this->run_pending_order_checks();
        } finally {
            if (function_exists('delete_transient')) {
                delete_transient(self::CRON_LOCK_KEY);
            }
        }
    }

    private function run_pending_order_checks()
    {
        global $wpdb;
        $table  = $wpdb->prefix . 'wc_sargapay_address';
        $orders = $wpdb->get_results(
            "SELECT id, pay_address, order_id, order_amount, testnet FROM {$wpdb->prefix}wc_sargapay_address WHERE status_order = 'on-hold' OR status_order = 'validation'"
        );

        if ($wpdb->last_error !== '') {
            sargapay_plugin_log('SARGAPAY::Error Payment Validation:: ' . $wpdb->last_error, 'error');
            return;
        }
        if (empty($orders)) {
            return;
        }

        $gateways = WC()->payment_gateways->payment_gateways();
        $gateway  = isset($gateways['sargapay_cardano']) ? $gateways['sargapay_cardano'] : null;
        if (!$gateway) {
            return;
        }

        $time_wait_settings = isset($gateway->time_wait) ? $gateway->time_wait : 24;
        $time_wait          = max(1, intval($time_wait_settings)) * 60 * 60;
        $required_confs     = max(1, intval($gateway->confirmations));

        // Group valid orders by network so Koios can batch-query each network in <= 3 HTTP calls.
        $grouped = array(
            0 => array(), // Mainnet
            1 => array(), // Preview Testnet
        );

        foreach ($orders as $row) {
            $order = wc_get_order($row->order_id);
            if (!$order) {
                continue;
            }
            $date_created_dt = $order->get_date_created();
            if (!$date_created_dt) {
                continue;
            }

            $net_key = ((int) $row->testnet === 1) ? 1 : 0;
            $grouped[$net_key][] = array(
                'row'              => $row,
                'order'            => $order,
                'order_created_ts' => $date_created_dt->getTimestamp(),
                'timezone'         => $date_created_dt->getTimezone(),
            );
        }

        foreach ($grouped as $net_key => $entries) {
            if (empty($entries)) {
                continue;
            }
            $is_testnet = ($net_key === 1);
            $provider   = $this->resolve_provider($gateway, $is_testnet);

            $confirmations_map = array();
            if (method_exists($provider, 'get_batch_confirmations')) {
                $batch_items = array();
                foreach ($entries as $entry) {
                    $batch_items[] = array(
                        'key'              => $entry['row']->id,
                        'address'          => $entry['row']->pay_address,
                        'amount'           => (float) $entry['row']->order_amount,
                        'order_created_ts' => $entry['order_created_ts'],
                    );
                }
                $confirmations_map = $provider->get_batch_confirmations($batch_items);
            } else {
                foreach ($entries as $entry) {
                    $confirmations_map[$entry['row']->id] = $provider->get_confirmations(
                        $entry['row']->pay_address,
                        (float) $entry['row']->order_amount,
                        $entry['order_created_ts']
                    );
                }
            }

            foreach ($entries as $entry) {
                $row             = $entry['row'];
                $order           = $entry['order'];
                $date_created_ts = $entry['order_created_ts'];

                $now_dt = new WC_DateTime();
                $now_dt->setTimezone($entry['timezone']);
                $now_ts          = $now_dt->getTimestamp();
                $diff_in_seconds = $now_ts - $date_created_ts;

                $confirmation_obj = isset($confirmations_map[$row->id]) ? $confirmations_map[$row->id] : null;
                if (!$confirmation_obj) {
                    continue;
                }

                $where             = array('id' => $row->id);
                $tx_hash           = isset($confirmation_obj->tx_hash) ? sanitize_text_field((string) $confirmation_obj->tx_hash) : '';
                $received_lovelace = isset($confirmation_obj->received_lovelace) ? (int) $confirmation_obj->received_lovelace : 0;

                if ((int) $confirmation_obj->error === 0) {
                    if ($confirmation_obj->confirmations > 0) {
                        $order->update_meta_data('sargapay_confirmations', (int) $confirmation_obj->confirmations);
                        if ($tx_hash !== '') {
                            $order->update_meta_data('sargapay_tx_hash', $tx_hash);
                        }
                        if ($received_lovelace > 0) {
                            $order->update_meta_data('sargapay_received_lovelace', $received_lovelace);
                        }

                        if ($confirmation_obj->confirmations >= $required_confs) {
                            $data = array('status_order' => 'paid', 'last_checked' => $now_ts);
                            $note = __('Cardano payment confirmed.', 'sargapay');
                            if ($tx_hash !== '') {
                                $explorer_base = $is_testnet
                                    ? 'https://preview.cardanoscan.io/transaction/'
                                    : 'https://cardanoscan.io/transaction/';
                                $note = sprintf(
                                    /* translators: 1: confirmation count, 2: tx hash, 3: explorer url */
                                    __('Cardano payment confirmed (%1$d confirmations). Tx: %2$s (%3$s)', 'sargapay'),
                                    (int) $confirmation_obj->confirmations,
                                    $tx_hash,
                                    $explorer_base . $tx_hash
                                );
                            }
                            $order->save();
                            $order->add_order_note($note);
                            $order->payment_complete($tx_hash);
                        } else {
                            $order->save();
                            $data = array('status_order' => 'validation', 'last_checked' => $now_ts);
                        }
                        $wpdb->update($table, $data, $where);
                    } else {
                        // Record partial payment notice (deduplicated) if some ADA arrived but below expected total.
                        if ($received_lovelace > 0) {
                            $prev_received = (int) $order->get_meta('sargapay_received_lovelace', true);
                            if ($received_lovelace !== $prev_received) {
                                $order->update_meta_data('sargapay_received_lovelace', $received_lovelace);
                                if ($tx_hash !== '') {
                                    $order->update_meta_data('sargapay_tx_hash', $tx_hash);
                                }
                                $order->save();
                                $received_ada = number_format($received_lovelace / 1000000, 6, '.', '');
                                $expected_ada = number_format((float) $row->order_amount, 6, '.', '');
                                $order->add_order_note(sprintf(
                                    /* translators: 1: received ADA, 2: expected ADA */
                                    __('Partial Cardano payment detected: %1$s / %2$s ADA received. Awaiting remaining balance.', 'sargapay'),
                                    $received_ada,
                                    $expected_ada
                                ));
                            }
                        }

                        if ($diff_in_seconds > $time_wait) {
                            $order->update_status('cancelled', __('Cardano payment window expired.', 'sargapay'));
                            $data = array('status_order' => 'cancelled', 'last_checked' => $now_ts);
                        } else {
                            $data = array('last_checked' => $now_ts);
                        }
                        $wpdb->update($table, $data, $where);
                    }
                } elseif ((int) $confirmation_obj->error === 404) {
                    if ($diff_in_seconds > $time_wait) {
                        $order->update_status('cancelled', __('Cardano payment window expired.', 'sargapay'));
                        $data = array('status_order' => 'cancelled', 'last_checked' => $now_ts);
                    } else {
                        $data = array('last_checked' => $now_ts);
                    }
                    $wpdb->update($table, $data, $where);
                } else {
                    // Never cancel an order due to transient API/network outages; retry on next cron run.
                    sargapay_plugin_log(
                        sprintf('Payment validation error for order #%d (will retry): %s', $row->order_id, $confirmation_obj->error_msg ?? $confirmation_obj->error),
                        'warning'
                    );
                    $wpdb->update($table, array('last_checked' => $now_ts), $where);
                }
            }
        }
    }

    private function resolve_provider($gateway, $is_testnet)
    {
        if ($gateway && method_exists($gateway, 'get_provider')) {
            return $gateway->get_provider($is_testnet);
        }
        require_once __DIR__ . '/providers/class-sargapay-provider-koios.php';
        return new Sargapay_Provider_Koios($is_testnet, '', '');
    }

    /**
     * @param string $payment_address
     * @param float  $payment_amount
     * @param int    $network         1 = Mainnet, 0 = Preview Testnet.
     * @param int    $order_was_made  Order creation unix timestamp.
     * @return stdClass
     */
    function get_confirmations($payment_address, $payment_amount, $network, $order_was_made)
    {
        $is_testnet = ((int) $network === 0);
        $gateways   = WC()->payment_gateways->payment_gateways();
        $gateway    = isset($gateways['sargapay_cardano']) ? $gateways['sargapay_cardano'] : null;
        $provider   = $this->resolve_provider($gateway, $is_testnet);

        return $provider->get_confirmations($payment_address, (float) $payment_amount, (int) $order_was_made);
    }
}
