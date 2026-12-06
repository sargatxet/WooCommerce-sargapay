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

function sargapay_view_order_cancel_notice($order_id)
{
    $order = wc_get_order($order_id);
    if (!$order || $order->get_payment_method() !== 'sargapay_cardano' || $order->get_status() !== 'on-hold') {
        return;
    }

    $gateways = WC()->payment_gateways->payment_gateways();
    if (empty($gateways['sargapay_cardano'])) {
        return;
    }
    $gateway = $gateways['sargapay_cardano'];

    global $wpdb;
    $query_address = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT pay_address, order_amount, testnet FROM {$wpdb->prefix}wc_sargapay_address WHERE order_id=%d",
            $order_id
        )
    );

    if ($wpdb->last_error !== '' || empty($query_address)) {
        echo '<p>' . esc_html__('Unable to load payment details for this order. Please contact the store administrator.', 'sargapay') . '</p>';
        return;
    }

    $total_ada       = $query_address[0]->order_amount;
    $payment_address = $query_address[0]->pay_address;
    $is_testnet      = (bool) $query_address[0]->testnet;
    $date_created_dt = $order->get_date_created();
    $date_created_ts = $date_created_dt ? $date_created_dt->getTimestamp() : time();
    $time_wait       = max(1, (int) $gateway->time_wait);
    $qr              = Sargapay_GenerateQR::getInstance();
    $theme_attrs     = function_exists('sargapay_get_card_theme_attrs')
        ? sargapay_get_card_theme_attrs($gateway)
        : array('class' => 'sp-payment-card', 'style' => '');
    ?>
    <div id="loader-container">
        <div class="lds-ellipsis"><div></div><div></div><div></div><div></div></div>
        <p class="loader-p"><?php echo esc_html__('Building Transaction...', 'sargapay'); ?></p>
    </div>

    <div class="<?php echo esc_attr($theme_attrs['class']); ?>" style="<?php echo esc_attr($theme_attrs['style']); ?>">
        <div class="sp-card-top">
            <span class="sp-network-badge">₳ <?php echo esc_html__('Cardano ADA', 'sargapay'); ?></span>
            <?php if ($is_testnet) : ?>
                <span class="sp-testnet-pill"><?php echo esc_html__('Testnet (Preview)', 'sargapay'); ?></span>
            <?php endif; ?>
        </div>

        <h3 class="sp-card-title"><?php echo esc_html($gateway->ui_custom_heading); ?></h3>
        <p class="sp-card-subtitle"><?php echo esc_html($gateway->ui_custom_subtitle); ?></p>

        <div class="sp-info-box">
            <div class="sp-info-box-col">
                <div class="sp-info-label"><?php echo esc_html__('Amount Due', 'sargapay'); ?></div>
                <div class="sp-amount-value">
                    <span id="pay_amount_span_field_tk_plugin"><?php echo esc_html($total_ada); ?></span> ₳
                </div>
            </div>
            <button type="button" class="sp-copy-btn" id="pay_amount_button_field_tk_plugin">
                <?php echo esc_html__('Copy Amount', 'sargapay'); ?>
            </button>
        </div>

        <div class="sp-info-box">
            <div class="sp-info-box-col">
                <div class="sp-info-label"><?php echo esc_html__('Payment Address', 'sargapay'); ?></div>
                <p id="pay_add_p_field_tk_plugin" class="sp-address-value"><?php echo esc_html($payment_address); ?></p>
            </div>
            <button type="button" class="sp-copy-btn" id="pay_add_button_field_tk_plugin">
                <?php echo esc_html__('Copy Address', 'sargapay'); ?>
            </button>
        </div>

        <?php if ($gateway->ui_show_qr) : ?>
            <div class="sp-qr-wrapper">
                <div class="sp-qr-frame">
                    <?php $qr->generate($payment_address); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($gateway->lightWallets) : ?>
            <div class="sp-wallets-section">
                <h4 class="sp-wallets-heading"><?php echo esc_html__('Pay Instantly with Browser Wallet', 'sargapay'); ?></h4>
                <div class="hot_wallets_container"></div>
                <div id="sargapay-tx-status" class="sp-status-banner" role="status" aria-live="polite"></div>
            </div>
        <?php endif; ?>

        <?php if ($gateway->ui_show_countdown) : ?>
            <div class="sp-card-footer">
                <div><?php echo esc_html__('Time left to make the payment', 'sargapay'); ?></div>
                <p id="sarga-timestamp" style="display:none;"><?php echo esc_html($date_created_ts); ?></p>
                <p id="sarga-time-wait" style="display:none;"><?php echo esc_html($time_wait); ?></p>
                <p id="sarga-countdown" class="sp-countdown-value"></p>
            </div>
        <?php endif; ?>
    </div>
    <?php
}
