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

function sargapay_save_address()
{
    if (!wp_doing_ajax()) {
        wp_die();
    }

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error(array('message' => __('Unauthorized', 'sargapay')), 403);
    }

    check_ajax_referer('sargapay_admin_nonce', 'nonce');

    $addresses   = isset($_POST['addresses']) && is_array($_POST['addresses']) ? sargapay_recursive_sanitize_text_field($_POST['addresses']) : false;
    $action_type = isset($_POST['action_type']) ? sanitize_text_field(wp_unslash($_POST['action_type'])) : false;

    if (!$action_type) {
        wp_send_json_error(array('message' => __('Invalid action type', 'sargapay')), 400);
    }

    $gateways = WC()->payment_gateways->payment_gateways();
    if (empty($gateways['sargapay_cardano'])) {
        wp_send_json_error(array('message' => __('Gateway not initialized', 'sargapay')), 500);
    }

    $gateway  = $gateways['sargapay_cardano'];
    $xpub     = $gateway->mpk;
    $testmode = $gateway->testmode ? 1 : 0;
    $network  = $testmode === 1 ? 0 : 1; // 0 = testnet, 1 = mainnet

    global $wpdb;
    $table = $wpdb->prefix . 'wc_sargapay_address';

    $last_index_val = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT MAX(address_index) FROM {$table} WHERE testnet = %d AND mpk = %s",
            $testmode,
            $xpub
        )
    );

    if ($wpdb->last_error !== '') {
        wp_send_json_error(array('message' => __('Database error', 'sargapay')), 500);
    }

    $was_null   = ($last_index_val === null);
    $last_index = $was_null ? 0 : (int) $last_index_val;

    if ($action_type === 'get_unused' || $action_type === 'get_xpub') {
        $unused_count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE status_order = 'unused' AND testnet = %d AND mpk = %s",
                $testmode,
                $xpub
            )
        );
        wp_send_json(array(
            'unused'      => $unused_count,
            'xpub'        => $xpub,
            'last_unused' => $was_null ? null : $last_index,
            'network'     => $network,
        ));
    } elseif ($action_type === 'save_address') {
        if (!$addresses || count($addresses) < 1) {
            wp_send_json_error(array('message' => __('Error: No addresses were provided in the request.', 'sargapay')), 400);
        }

        $next_index = $was_null ? 0 : ($last_index + 1);
        $expected_prefix = $testmode === 1 ? 'addr_test1' : 'addr1';
        $saved = 0;

        foreach ($addresses as $address) {
            if (!is_string($address) || strpos($address, $expected_prefix) !== 0 || strlen($address) < 50 || strlen($address) > 199) {
                continue;
            }
            $dataDB = array(
                'mpk'           => $xpub,
                'address_index' => $next_index,
                'pay_address'   => $address,
                'status_order'  => 'unused',
                'last_checked'  => 0,
                'assigned_at'   => 0,
                'order_id'      => 0,
                'order_amount'  => 0.00,
                'ada_price'     => 0.00,
                'currency'      => '',
                'testnet'       => $testmode,
            );
            $format = array('%s', '%d', '%s', '%s', '%d', '%d', '%d', '%f', '%f', '%s', '%d');
            $inserted = $wpdb->insert($table, $dataDB, $format);
            if ($inserted !== false) {
                $next_index++;
                $saved++;
            }
        }
        /* translators: %d: number of Cardano addresses generated and saved */
        wp_send_json(sprintf(__('%d address(es) generated and saved in database.', 'sargapay'), $saved));
    }

    wp_die();
}

function sargapay_recursive_sanitize_text_field($array)
{
    foreach ($array as $key => &$value) {
        if (is_array($value)) {
            $value = sargapay_recursive_sanitize_text_field($value);
        } else {
            $value = sanitize_text_field(wp_unslash($value));
        }
    }
    return $array;
}
