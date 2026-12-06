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

    function sargapay_check_all_pendding_orders()
    {
        global $wpdb;
        $table = $wpdb->prefix . 'wc_sargapay_address';
        $orders = $wpdb->get_results(
            "SELECT id, pay_address, order_id, order_amount, testnet FROM {$wpdb->prefix}wc_sargapay_address WHERE status_order = 'on-hold' OR status_order = 'validation'"
        );
        if ($wpdb->last_error === "" && !empty($orders)) {
            $gateways = WC()->payment_gateways->payment_gateways();
            $gateway  = isset($gateways['sargapay_cardano']) ? $gateways['sargapay_cardano'] : null;
            if (!$gateway) {
                return;
            }

            $time_wait_settings = isset($gateway->time_wait) ? $gateway->time_wait : 24;
            $time_wait          = max(1, intval($time_wait_settings)) * 60 * 60;
            $required_confs     = max(1, intval($gateway->confirmations));

            foreach ($orders as $row) {
                $is_testnet = ((int) $row->testnet === 1);
                $order      = wc_get_order($row->order_id);
                if (!$order) {
                    continue;
                }

                $date_created_dt = $order->get_date_created();
                if (!$date_created_dt) {
                    continue;
                }
                $timezone        = $date_created_dt->getTimezone();
                $date_created_ts = $date_created_dt->getTimestamp();
                $now_dt          = new WC_DateTime();
                $now_dt->setTimezone($timezone);
                $now_ts          = $now_dt->getTimestamp();
                $diff_in_seconds = $now_ts - $date_created_ts;

                $confirmation_obj = $this->get_confirmations(
                    $row->pay_address,
                    (float) $row->order_amount,
                    $is_testnet ? 0 : 1,
                    $date_created_ts
                );

                $where = array('id' => $row->id);
                if ($confirmation_obj->error === 0) {
                    if ($confirmation_obj->confirmations > 0) {
                        if ($confirmation_obj->confirmations >= $required_confs) {
                            $data = array('status_order' => 'paid', 'last_checked' => $now_ts);
                            $order->update_status('completed', __('Cardano payment confirmed.', 'sargapay'));
                        } else {
                            $data = array('status_order' => 'validation', 'last_checked' => $now_ts);
                        }
                        $wpdb->update($table, $data, $where);
                    } else {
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
                    sargapay_plugin_log(
                        sprintf('Payment validation error for order #%d: %s', $row->order_id, $confirmation_obj->error_msg ?? $confirmation_obj->error),
                        'warning'
                    );
                    if ($diff_in_seconds > $time_wait) {
                        $order->update_status('cancelled', __('Cardano payment window expired.', 'sargapay'));
                        $data = array('status_order' => 'cancelled', 'last_checked' => $now_ts);
                    } else {
                        $data = array('last_checked' => $now_ts);
                    }
                    $wpdb->update($table, $data, $where);
                }
            }
        } elseif ($wpdb->last_error !== '') {
            sargapay_plugin_log("SARGAPAY::Error Payment Validation:: " . $wpdb->last_error, 'error');
        }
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

        if ($gateway && method_exists($gateway, 'get_provider')) {
            $provider = $gateway->get_provider($is_testnet);
        } else {
            require_once __DIR__ . '/providers/class-sargapay-provider-koios.php';
            $provider = new Sargapay_Provider_Koios($is_testnet, '', '');
        }

        return $provider->get_confirmations($payment_address, (float) $payment_amount, (int) $order_was_made);
    }
}
