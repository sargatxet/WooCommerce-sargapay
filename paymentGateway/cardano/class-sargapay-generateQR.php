<?php
/*
    SargaPay. Cardano gateway plug-in for Woocommerce.
    Copyright (C) 2021  Sargatxet Pools

    This program is free software: you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.
*/

use chillerlan\QRCode\{QRCode, QROptions};

require_once('vendor/autoload.php');

if (!defined('WPINC')) {
    die;
}

class Sargapay_GenerateQR
{
    private $options;
    private $png_options;

    private static $instances = [];

    protected function __construct()
    {
        $has_gd = extension_loaded('gd');
        $this->options = new QROptions([
            'eccLevel'   => QRCode::ECC_L,
            'outputType' => $has_gd ? QRCode::OUTPUT_IMAGE_PNG : QRCode::OUTPUT_MARKUP_SVG,
            'version'    => 10,
            'scale'      => 5,
        ]);
        $this->png_options = new QROptions([
            'eccLevel'   => QRCode::ECC_L,
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'version'    => 10,
            'scale'      => 5,
        ]);
    }

    protected function __clone()
    {
    }

    public function __wakeup()
    {
        throw new \Exception("Cannot unserialize a singleton.");
    }

    public static function getInstance(): Sargapay_GenerateQR
    {
        $cls = static::class;
        if (!isset(self::$instances[$cls])) {
            self::$instances[$cls] = new static();
        }
        return self::$instances[$cls];
    }

    /**
     * Render QR code directly in memory as a data URI (no disk writes, never calls exit()).
     */
    public function generate($payAddress)
    {
        try {
            $img_data = (new QRCode($this->options))->render((string) $payAddress);
            echo '<img src="' . esc_attr($img_data) . '" alt="' . esc_attr__('Cardano Payment QR Code', 'sargapay') . '" />';
        } catch (Throwable $e) {
            if (function_exists('sargapay_plugin_log')) {
                sargapay_plugin_log('QR generation error: ' . $e->getMessage(), 'error');
            }
        }
    }

    /**
     * Generate a temporary PNG file for email attachments if uploads dir is writable.
     */
    public function QR_URL($payAddress)
    {
        if (!extension_loaded('gd')) {
            return '';
        }
        try {
            $upload_dir = function_exists('wp_upload_dir') ? wp_upload_dir() : array('basedir' => WP_CONTENT_DIR . '/uploads');
            $base_dir   = !empty($upload_dir['basedir']) ? $upload_dir['basedir'] : (WP_CONTENT_DIR . '/uploads');
            $qr_dir     = trailingslashit($base_dir) . 'sargapay-qr';
            if (function_exists('wp_mkdir_p')) {
                wp_mkdir_p($qr_dir);
            } elseif (!is_dir($qr_dir)) {
                @mkdir($qr_dir, 0755, true);
            }
            if (!is_writable($qr_dir)) {
                return '';
            }
            $safe_name = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $payAddress);
            $file_path = $qr_dir . '/' . $safe_name . '.png';
            if (!file_exists($file_path)) {
                (new QRCode($this->png_options))->render((string) $payAddress, $file_path);
            }
            return file_exists($file_path) ? $file_path : '';
        } catch (Throwable $e) {
            if (function_exists('sargapay_plugin_log')) {
                sargapay_plugin_log('QR email attachment error: ' . $e->getMessage(), 'warning');
            }
            return '';
        }
    }
}
