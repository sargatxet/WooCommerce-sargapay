<?php
/**
 * SargaPay PHP Unit Tests (runs standalone with PHP 7.4+ / 8.x, no WordPress DB required).
 */

define('SARGAPAY_TESTING', true);

require_once __DIR__ . '/../../paymentGateway/cardano/class-sargapay-cardano-address.php';
require_once __DIR__ . '/../../paymentGateway/cardano/providers/class-sargapay-provider-koios.php';
require_once __DIR__ . '/../../paymentGateway/cardano/providers/class-sargapay-provider-blockfrost.php';

$passed = 0;
$failed = 0;

function assert_equals($expected, $actual, $label)
{
    global $passed, $failed;
    if ($expected === $actual) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}\n";
        echo "         Expected: " . var_export($expected, true) . "\n";
        echo "         Actual:   " . var_export($actual, true) . "\n";
    }
}

function assert_throws(callable $fn, $label)
{
    global $passed, $failed;
    try {
        $fn();
        $failed++;
        echo "  [FAIL] {$label} (did not throw)\n";
    } catch (Throwable $e) {
        $passed++;
        echo "  [PASS] {$label}\n";
    }
}

echo "=== 1. Pure-PHP Cardano CIP-1852 Address Derivation ===\n";

$pub_hex = '5866666666666666666666666666666666666666666666666666666666666666';
$cc_hex  = '000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f';
$xpub_hex = $pub_hex . $cc_hex;

// Test vectors verified byte-for-byte against Emurgo cardano-serialization-lib
assert_equals(
    'addr1qxrdwct03jfc6crqx5z0dz8gngc6fps34aru00c4x963hwdl8wkul6drh9zplhd2walttkxe2hj8t2juelemjvm2v0eqwaplj3',
    Sargapay_Cardano_Address::derive_base_address($xpub_hex, 0, false),
    'Mainnet BaseAddress index 0 (hex xpub)'
);
assert_equals(
    'addr_test1qzrdwct03jfc6crqx5z0dz8gngc6fps34aru00c4x963hwdl8wkul6drh9zplhd2walttkxe2hj8t2juelemjvm2v0eqdtul7w',
    Sargapay_Cardano_Address::derive_base_address($xpub_hex, 0, true),
    'Preview BaseAddress index 0 (hex xpub)'
);
assert_equals(
    'addr1q8dmql5jqmk3tukxvlnlrlwg0k4shutymaxhxs0a5thsl8dl8wkul6drh9zplhd2walttkxe2hj8t2juelemjvm2v0eqn36pan',
    Sargapay_Cardano_Address::derive_base_address($xpub_hex, 1, false),
    'Mainnet BaseAddress index 1 (hex xpub)'
);
assert_equals(
    'addr_test1qqyqslq025hvcec9h5erqdls4m85x4lw7urhlvmq68783y9l8wkul6drh9zplhd2walttkxe2hj8t2juelemjvm2v0eq3s6gsq',
    Sargapay_Cardano_Address::derive_base_address($xpub_hex, 5, true),
    'Preview BaseAddress index 5 (hex xpub)'
);

// Encode the same 64 bytes as bech32 acct_xvk and verify identical output
$raw_bytes = array_values(unpack('C*', hex2bin($xpub_hex)));
$five_bit  = [];
$acc = 0; $bits = 0;
foreach ($raw_bytes as $b) {
    $acc = ($acc << 8) | $b;
    $bits += 8;
    while ($bits >= 5) {
        $bits -= 5;
        $five_bit[] = ($acc >> $bits) & 31;
    }
}
if ($bits > 0) {
    $five_bit[] = ($acc << (5 - $bits)) & 31;
}
$acct_xvk = Sargapay_Cardano_Address::bech32_encode('acct_xvk', $five_bit);
assert_equals(
    'addr1qxrdwct03jfc6crqx5z0dz8gngc6fps34aru00c4x963hwdl8wkul6drh9zplhd2walttkxe2hj8t2juelemjvm2v0eqwaplj3',
    Sargapay_Cardano_Address::derive_base_address($acct_xvk, 0, false),
    'Mainnet BaseAddress index 0 (bech32 acct_xvk)'
);

assert_throws(function () {
    Sargapay_Cardano_Address::derive_base_address('invalid_key', 0, false);
}, 'Rejects invalid master public key');

assert_throws(function () use ($xpub_hex) {
    Sargapay_Cardano_Address::derive_base_address($xpub_hex, -1, false);
}, 'Rejects negative address index');

echo "\n=== 2. Provider URL Configuration ===\n";

$koios_main = new Sargapay_Provider_Koios(false, '', '');
assert_equals('https://api.koios.rest/api/v1', $koios_main->get_base_url(), 'Koios default Mainnet URL');

$koios_prev = new Sargapay_Provider_Koios(true, '', '');
assert_equals('https://preview.koios.rest/api/v1', $koios_prev->get_base_url(), 'Koios default Preview URL');

$koios_custom = new Sargapay_Provider_Koios(false, 'tok', 'https://koios.my-node.example/api/v1/');
assert_equals('https://koios.my-node.example/api/v1', $koios_custom->get_base_url(), 'Koios custom self-hosted URL trims trailing slash');

$bf_custom = new Sargapay_Provider_Blockfrost(false, '', 'https://dolos.my-node.example/api/v0/');
assert_equals('https://dolos.my-node.example/api/v0', $bf_custom->get_base_url(), 'Blockfrost custom Dolos/Yaci/RYO URL');

echo "\n=== 3. Koios Payment Confirmation Evaluation ===\n";

$pay_addr = 'addr1qxrdwct03jfc6crqx5z0dz8gngc6fps34aru00c4x963hwdl8wkul6drh9zplhd2walttkxe2hj8t2juelemjvm2v0eqwaplj3';
$order_ts = 1700000000;

// Exact payment match
$tx_exact = json_decode(json_encode([[
    'tx_timestamp'      => $order_ts + 60,
    'num_confirmations' => 12,
    'inputs'            => [['payment_addr' => ['bech32' => 'addr1q_customer_wallet']]],
    'outputs'           => [['payment_addr' => ['bech32' => $pay_addr], 'value' => '15500000']],
]]));
$res_exact = $koios_main->evaluate_tx_info($tx_exact, $pay_addr, 15.5, $order_ts);
assert_equals(12, $res_exact->confirmations, 'Exact ADA payment returns confirmation count');

// Underpayment
$tx_under = json_decode(json_encode([[
    'tx_timestamp'      => $order_ts + 60,
    'num_confirmations' => 20,
    'inputs'            => [['payment_addr' => ['bech32' => 'addr1q_customer_wallet']]],
    'outputs'           => [['payment_addr' => ['bech32' => $pay_addr], 'value' => '15499999']],
]]));
$res_under = $koios_main->evaluate_tx_info($tx_under, $pay_addr, 15.5, $order_ts);
assert_equals(0, $res_under->confirmations, 'Underpayment by 1 lovelace returns 0 confirmations');

// Split payment across two txs returns minimum confirmations
$tx_split = json_decode(json_encode([
    [
        'tx_timestamp'      => $order_ts + 60,
        'num_confirmations' => 15,
        'inputs'            => [['payment_addr' => ['bech32' => 'addr1q_customer_1']]],
        'outputs'           => [['payment_addr' => ['bech32' => $pay_addr], 'value' => '10000000']],
    ],
    [
        'tx_timestamp'      => $order_ts + 120,
        'num_confirmations' => 7,
        'inputs'            => [['payment_addr' => ['bech32' => 'addr1q_customer_2']]],
        'outputs'           => [['payment_addr' => ['bech32' => $pay_addr], 'value' => '5500000']],
    ],
]));
$res_split = $koios_main->evaluate_tx_info($tx_split, $pay_addr, 15.5, $order_ts);
assert_equals(7, $res_split->confirmations, 'Split payment returns minimum confirmation count');

// Self-spend / internal deposit ignored
$tx_internal = json_decode(json_encode([[
    'tx_timestamp'      => $order_ts + 60,
    'num_confirmations' => 20,
    'inputs'            => [['payment_addr' => ['bech32' => $pay_addr]]],
    'outputs'           => [['payment_addr' => ['bech32' => $pay_addr], 'value' => '50000000']],
]]));
$res_internal = $koios_main->evaluate_tx_info($tx_internal, $pay_addr, 15.5, $order_ts);
assert_equals(0, $res_internal->confirmations, 'Internal self-spend transaction is ignored');

// Stale transaction before order creation (beyond 60s clock-skew grace) ignored
$tx_old = json_decode(json_encode([[
    'tx_timestamp'      => $order_ts - 120,
    'num_confirmations' => 100,
    'inputs'            => [['payment_addr' => ['bech32' => 'addr1q_customer']]],
    'outputs'           => [['payment_addr' => ['bech32' => $pay_addr], 'value' => '50000000']],
]]));
$res_old = $koios_main->evaluate_tx_info($tx_old, $pay_addr, 15.5, $order_ts);
assert_equals(0, $res_old->confirmations, 'Transaction older than order timestamp (beyond 60s grace) is ignored');

// Test 3f: Real Koios v1 tx_info payload (block_height without num_confirmations)
$tx_v1_height = json_decode(json_encode([[
    'tx_hash'      => 'aa5600d6fdf67949458073161535e5a76ba5b77556ee7eea77163982024f8e82',
    'tx_timestamp' => $order_ts + 45,
    'block_height' => 4931774,
    'inputs'       => [['payment_addr' => ['bech32' => 'addr_test1q_customer']]],
    'outputs'      => [['payment_addr' => ['bech32' => $pay_addr], 'value' => '10000000']],
]]));
$res_height = $koios_main->evaluate_tx_info($tx_v1_height, $pay_addr, 10.0, $order_ts, 4931781);
assert_equals(8, $res_height->confirmations, 'Koios v1 block_height calculates confirmations from tip height');
assert_equals('aa5600d6fdf67949458073161535e5a76ba5b77556ee7eea77163982024f8e82', $res_height->tx_hash, 'Confirmed payment returns matched tx_hash');
assert_equals(10000000, $res_height->received_lovelace, 'Confirmed payment returns received_lovelace');

// Test 3g: Partial payment reports received_lovelace while confirmations remain 0
$tx_partial = json_decode(json_encode([[
    'tx_hash'      => 'bb1100d6fdf67949458073161535e5a76ba5b77556ee7eea77163982024f8e82',
    'tx_timestamp' => $order_ts + 20,
    'block_height' => 4931770,
    'inputs'       => [['payment_addr' => ['bech32' => 'addr_test1q_customer']]],
    'outputs'      => [['payment_addr' => ['bech32' => $pay_addr], 'value' => '4000000']],
]]));
$res_partial = $koios_main->evaluate_tx_info($tx_partial, $pay_addr, 10.0, $order_ts, 4931781);
assert_equals(0, $res_partial->confirmations, 'Partial payment stays at 0 confirmations');
assert_equals(4000000, $res_partial->received_lovelace, 'Partial payment reports received_lovelace');

// Test 3h: 60-second clock-skew grace accepts tx timestamped 30s before order_ts
$tx_skew = json_decode(json_encode([[
    'tx_hash'      => 'cc2200d6fdf67949458073161535e5a76ba5b77556ee7eea77163982024f8e82',
    'tx_timestamp' => $order_ts - 30,
    'block_height' => 4931775,
    'inputs'       => [['payment_addr' => ['bech32' => 'addr_test1q_customer']]],
    'outputs'      => [['payment_addr' => ['bech32' => $pay_addr], 'value' => '10000000']],
]]));
$res_skew = $koios_main->evaluate_tx_info($tx_skew, $pay_addr, 10.0, $order_ts, 4931781);
assert_equals(7, $res_skew->confirmations, 'Clock-skew grace window accepts tx within 60s of order creation');

echo "\nPHP Tests Summary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
