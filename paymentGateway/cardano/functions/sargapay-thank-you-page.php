<?php

/*
    SargaPay. Cardano gateway plug-in for Woocommerce.
    Copyright (C) 2021  Sargatxet Pools

    This program is free software: you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.
*/

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Helper to build inline CSS custom property style attribute from Appearance settings.
 *
 * @param Sargapay_Cardano_Gateway $gateway
 * @return array{class: string, style: string}
 */
function sargapay_get_card_theme_attrs($gateway)
{
    $theme  = in_array($gateway->ui_theme, array('light', 'dark', 'auto'), true) ? $gateway->ui_theme : 'light';
    $accent = sanitize_hex_color($gateway->ui_accent_color) ?: '#0052ff';
    $bg     = sanitize_hex_color($gateway->ui_bg_color) ?: '#ffffff';
    $text   = sanitize_hex_color($gateway->ui_text_color) ?: '#0f172a';
    $radius = max(0, min(28, (int) $gateway->ui_border_radius));

    return array(
        'class' => 'sp-payment-card sp-theme-' . $theme,
        'style' => sprintf(
            '--sp-accent:%s;--sp-bg:%s;--sp-text:%s;--sp-radius:%dpx;',
            $accent,
            $bg,
            $text,
            $radius
        ),
    );
}

/**
 * Add modern Cardano Payment Card (QR, Address, Dynamic CIP-30 Wallets) on WooCommerce Thank You Page.
 */
function sargapay_thank_you_text($thank_you_title, $order)
{
    if (!isset($order) || $order->get_payment_method() !== 'sargapay_cardano') {
        return $thank_you_title;
    }

    $gateways = WC()->payment_gateways->payment_gateways();
    if (empty($gateways['sargapay_cardano'])) {
        return $thank_you_title;
    }

    $gateway   = $gateways['sargapay_cardano'];
    $time_wait = max(1, (int) $gateway->time_wait);
    $order_id  = $order->get_id();

    global $wpdb;
    $query_address = $wpdb->get_results($wpdb->prepare(
        "SELECT pay_address, order_amount, testnet FROM {$wpdb->prefix}wc_sargapay_address WHERE order_id=%d",
        $order_id
    ));

    if ($wpdb->last_error !== '' || empty($query_address)) {
        echo '<p>' . esc_html__('Unable to load payment details for this order. Please contact the store administrator.', 'sargapay') . '</p>';
        return $thank_you_title;
    }

    $total_ada       = $query_address[0]->order_amount;
    $payment_address = $query_address[0]->pay_address;
    $is_testnet      = (bool) $query_address[0]->testnet;
    $qr              = Sargapay_GenerateQR::getInstance();
    $theme_attrs     = sargapay_get_card_theme_attrs($gateway);

    ob_start();
    ?>
    <div id="loader-container">
        <div class="lds-ellipsis"><div></div><div></div><div></div><div></div></div>
        <p class="loader-p"><?php echo esc_html__('Building Transaction...', 'sargapay'); ?></p>
    </div>

    <div class="<?php echo esc_attr($theme_attrs['class']); ?>"
         style="<?php echo esc_attr($theme_attrs['style']); ?>"
         data-order-id="<?php echo esc_attr($order_id); ?>"
         data-order-key="<?php echo esc_attr($order->get_order_key()); ?>"
         data-status-url="<?php echo esc_url(rest_url('sargapay/v1/order-status/' . $order_id)); ?>">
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
            </div>
        <?php endif; ?>
        <div id="sargapay-tx-status" class="sp-status-banner" role="status" aria-live="polite"></div>

        <?php if ($gateway->ui_show_countdown) : ?>
            <div class="sp-card-footer">
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: %d: number of hours before the order expires */
                        _nx(
                            'Please send payment within %d hour before the order expires automatically.',
                            'Please send payment within %d hours before the order expires automatically.',
                            $time_wait,
                            'Number of Hours',
                            'sargapay'
                        ),
                        $time_wait
                    )
                );
                ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
    $card_html = ob_get_clean();

    // Send payment instructions email once per order (guarded against Thank You page refreshes).
    if (!$order->get_meta('_sargapay_instructions_email_sent', true)) {
        $png_bytes    = $qr->generate_png_bytes($payment_address);
        $email        = $order->get_billing_email();
        $site_name    = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        /* translators: 1: WooCommerce order ID, 2: store name */
        $subject      = sprintf(__('Cardano Payment Instructions for Order #%1$d — %2$s', 'sargapay'), $order_id, $site_name);
        $file_name    = 'cardano-order-' . $order_id . '-qr.png';
        $testnet_bool = (bool) $query_address[0]->testnet;

        require_once SARGAPAY_PATH . 'paymentGateway/cardano/functions/sargapay-send-email.php';
        sargapay_send_email_woocommerce_style($email, $subject, $testnet_bool, $total_ada, $payment_address, $png_bytes, $file_name, $order_id);

        $order->update_meta_data('_sargapay_instructions_email_sent', time());
        $order->save();
    }

    return $thank_you_title . $card_html;
}
