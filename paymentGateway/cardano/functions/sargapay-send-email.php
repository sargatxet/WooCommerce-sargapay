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

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Include Cardano payment details directly inside WooCommerce's built-in "Order On-Hold" email.
 */
function sargapay_add_content_wc_order_email($order, $sent_to_admin, $plain_text, $email)
{
    if (!isset($email->id) || $email->id !== 'customer_on_hold_order') {
        return;
    }
    if (!$order || $order->get_payment_method() !== 'sargapay_cardano') {
        return;
    }

    global $wpdb;
    $row = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT pay_address, order_amount, testnet FROM {$wpdb->prefix}wc_sargapay_address WHERE order_id = %d LIMIT 1",
            $order->get_id()
        )
    );

    $address = $row ? $row->pay_address : (string) $order->get_meta('sargapay_payment_address', true);
    $total   = $row ? $row->order_amount : (string) $order->get_meta('sargapay_ada_amount', true);
    $testnet = $row ? ((int) $row->testnet === 1) : false;

    if ($address === '' || $total === '') {
        if ($plain_text) {
            echo esc_html__('Your Cardano payment instructions will be sent shortly.', 'sargapay') . "\n\n";
        } else {
            echo '<p>' . esc_html__('Your Cardano payment instructions will be sent shortly.', 'sargapay') . '</p>';
        }
        return;
    }

    $gateways  = WC()->payment_gateways->payment_gateways();
    $gateway   = isset($gateways['sargapay_cardano']) ? $gateways['sargapay_cardano'] : null;
    $time_wait = $gateway ? max(1, (int) $gateway->time_wait) : 24;

    if ($plain_text) {
        echo "\n" . esc_html__('CARDANO (ADA) PAYMENT INSTRUCTIONS', 'sargapay') . "\n";
        if ($testnet) {
            echo esc_html__('Network: Preview Testnet (tADA)', 'sargapay') . "\n";
        }
        echo esc_html__('Amount Due:', 'sargapay') . ' ' . $total . " ADA\n";
        echo esc_html__('Payment Address:', 'sargapay') . ' ' . $address . "\n";
        echo sprintf(
            /* translators: %d: number of hours before the order expires */
            _nx(
                'Please send payment within %d hour before your order expires automatically.',
                'Please send payment within %d hours before your order expires automatically.',
                $time_wait,
                'Number of Hours',
                'sargapay'
            ),
            $time_wait
        ) . "\n\n";
    } else {
        echo sargapay_build_payment_email_html(array(
            'testnet'   => $testnet,
            'total_ada' => $total,
            'address'   => $address,
            'time_wait' => $time_wait,
            'qr_src'    => '',
            'order_id'  => $order->get_id(),
            'accent'    => ($gateway && !empty($gateway->ui_accent_color)) ? $gateway->ui_accent_color : '#2563eb',
        ));
    }
}

/**
 * Build clean, modern, copy-paste-safe HTML for Cardano payment instructions emails.
 *
 * @param array $args
 * @return string
 */
function sargapay_build_payment_email_html(array $args)
{
    $testnet   = !empty($args['testnet']);
    $total_ada = (string) ($args['total_ada'] ?? '');
    $address   = (string) ($args['address'] ?? '');
    $time_wait = max(1, (int) ($args['time_wait'] ?? 24));
    $qr_src    = (string) ($args['qr_src'] ?? '');
    $order_id  = !empty($args['order_id']) ? absint($args['order_id']) : 0;
    $accent    = !empty($args['accent']) && preg_match('/^#[0-9a-fA-F]{6}$/', $args['accent'])
        ? $args['accent']
        : '#2563eb';

    $window_text = sprintf(
        /* translators: %d: number of hours before the order expires */
        _nx(
            'Please send payment within %d hour before your order expires automatically.',
            'Please send payment within %d hours before your order expires automatically.',
            $time_wait,
            'Number of Hours',
            'sargapay'
        ),
        $time_wait
    );

    $orders_url = function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('orders') : '';

    ob_start();
    ?>
    <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;margin:16px 0 24px 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
        <table role="presentation" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 16px 0;">
            <tr>
                <td style="background:#eff6ff;color:<?php echo esc_attr($accent); ?>;font-size:12px;font-weight:600;line-height:1.2;padding:5px 12px;border-radius:999px;white-space:nowrap;">&#8371; <?php echo esc_html__('Cardano ADA', 'sargapay'); ?></td>
                <?php if ($testnet) : ?>
                    <td style="width:8px;font-size:0;line-height:0;">&nbsp;</td>
                    <td style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;font-size:11px;font-weight:700;line-height:1.2;padding:4px 10px;border-radius:999px;text-transform:uppercase;white-space:nowrap;"><?php echo esc_html__('Testnet (Preview)', 'sargapay'); ?></td>
                <?php endif; ?>
            </tr>
        </table>

        <h2 style="margin:0 0 6px 0;font-size:18px;font-weight:700;color:#0f172a;line-height:1.3;">
            <?php
            if ($order_id > 0) {
                /* translators: %d: WooCommerce order ID */
                echo esc_html(sprintf(__('Complete your Cardano payment for Order #%d', 'sargapay'), $order_id));
            } else {
                echo esc_html__('Complete your Cardano payment', 'sargapay');
            }
            ?>
        </h2>
        <p style="margin:0 0 18px 0;font-size:14px;color:#475569;line-height:1.5;">
            <?php echo esc_html($window_text); ?>
        </p>

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:separate;border-spacing:0 10px;margin-bottom:16px;">
            <tr>
                <td style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 16px;">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#64748b;margin-bottom:4px;">
                        <?php echo esc_html__('Exact Amount Due', 'sargapay'); ?>
                    </div>
                    <div style="font-size:22px;font-weight:700;color:#0f172a;font-variant-numeric:tabular-nums;">
                        <?php echo esc_html($total_ada); ?> &#8371;
                    </div>
                </td>
            </tr>
            <tr>
                <td style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 16px;">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#64748b;margin-bottom:6px;">
                        <?php echo $testnet ? esc_html__('Testnet Payment Address', 'sargapay') : esc_html__('Payment Address', 'sargapay'); ?>
                    </div>
                    <div style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12.5px;line-height:1.55;color:#0f172a;word-break:break-all;overflow-wrap:anywhere;">
                        <?php echo esc_html($address); ?>
                    </div>
                </td>
            </tr>
        </table>

        <?php if ($qr_src !== '') : ?>
            <div style="text-align:center;margin:20px 0;">
                <div style="display:inline-block;padding:12px;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;">
                    <img src="<?php echo esc_attr($qr_src); ?>"
                         alt="<?php echo esc_attr__('Cardano Payment QR Code', 'sargapay'); ?>"
                         width="200"
                         height="200"
                         style="display:block;width:200px;height:200px;margin:0 auto;border:0;" />
                </div>
                <div style="font-size:12px;color:#64748b;margin-top:8px;">
                    <?php echo esc_html__('Scan with any Cardano mobile wallet to pay', 'sargapay'); ?>
                </div>
            </div>
        <?php endif; ?>

        <p style="margin:16px 0 0 0;font-size:12.5px;color:#64748b;line-height:1.5;border-top:1px solid #f1f5f9;padding-top:14px;">
            <?php
            if ($orders_url !== '') {
                printf(
                    wp_kses(
                        /* translators: 1: URL to customer orders page, 2: accent hex color */
                        __('You can verify this payment address and live order status anytime in <a href="%1$s" style="color:%2$s;text-decoration:underline;">My Account &rarr; Orders</a>.', 'sargapay'),
                        array('a' => array('href' => array(), 'style' => array()))
                    ),
                    esc_url($orders_url),
                    esc_attr($accent)
                );
            } else {
                echo esc_html__('You can verify this payment address and order status anytime in your account orders page.', 'sargapay');
            }
            ?>
        </p>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Send dedicated WooCommerce-styled Cardano payment instructions email with in-memory embedded QR code.
 *
 * @param string $email
 * @param string $subject
 * @param bool   $testnet_bool
 * @param string $total
 * @param string $address
 * @param string $png_bytes Raw PNG bytes (or legacy file path if provided)
 * @param string $name      Attachment filename
 * @param int    $order_id  Optional WooCommerce order ID
 */
function sargapay_send_email_woocommerce_style($email, $subject, $testnet_bool, $total, $address, $png_bytes = '', $name = 'cardano-qr.png', $order_id = 0)
{
    if (!is_email($email)) {
        return false;
    }

    $gateways  = WC()->payment_gateways->payment_gateways();
    $gateway   = isset($gateways['sargapay_cardano']) ? $gateways['sargapay_cardano'] : null;
    $time_wait = $gateway ? max(1, (int) $gateway->time_wait) : 24;
    $accent    = ($gateway && !empty($gateway->ui_accent_color)) ? $gateway->ui_accent_color : '#2563eb';

    // Support both raw in-memory PNG bytes and legacy file paths cleanly.
    $raw_png = '';
    if (is_string($png_bytes) && $png_bytes !== '') {
        if (strpos($png_bytes, "\x89PNG\r\n\x1a\n") === 0) {
            $raw_png = $png_bytes;
        } elseif (file_exists($png_bytes) && is_readable($png_bytes)) {
            $raw_png = (string) file_get_contents($png_bytes);
        }
    }

    $has_qr = ($raw_png !== '');
    $phpmailerInitAction = null;

    if ($has_qr) {
        $safe_filename = sanitize_file_name($name ?: 'cardano-qr.png');
        $phpmailerInitAction = function (&$phpmailer) use ($raw_png, $safe_filename) {
            $phpmailer->addStringEmbeddedImage($raw_png, 'qrimg', $safe_filename, 'base64', 'image/png');
        };
        add_action('phpmailer_init', $phpmailerInitAction);
    }

    $site_name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    $mail_subject = !empty($subject)
        ? $subject
        : sprintf(
            /* translators: %s: store name */
            __('Cardano Payment Instructions — %s', 'sargapay'),
            $site_name
        );
    $heading = $order_id > 0
        ? sprintf(
            /* translators: %d: WooCommerce order ID */
            __('Payment Instructions for Order #%d', 'sargapay'),
            $order_id
        )
        : __('Cardano Payment Instructions', 'sargapay');

    $body_html = sargapay_build_payment_email_html(array(
        'testnet'   => (bool) $testnet_bool,
        'total_ada' => $total,
        'address'   => $address,
        'time_wait' => $time_wait,
        'qr_src'    => $has_qr ? 'cid:qrimg' : '',
        'order_id'  => $order_id,
        'accent'    => $accent,
    ));

    $mailer          = WC()->mailer();
    $wrapped_message = $mailer->wrap_message($heading, $body_html);
    $wc_email        = new WC_Email();
    $html_message    = $wc_email->style_inline($wrapped_message);

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $site_name . ' <' . get_option('admin_email') . '>',
    );

    add_filter('wp_mail_content_type', 'sargapay_custom_email_content_type');
    $sent = wp_mail($email, $mail_subject, $html_message, $headers);
    remove_filter('wp_mail_content_type', 'sargapay_custom_email_content_type');

    if ($phpmailerInitAction !== null) {
        remove_action('phpmailer_init', $phpmailerInitAction);
    }

    return $sent;
}

function sargapay_custom_email_content_type()
{
    return 'text/html';
}
