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
            'version'    => QRCode::VERSION_AUTO,
            'scale'      => 5,
        ]);
        $this->png_options = new QROptions([
            'eccLevel'      => QRCode::ECC_L,
            'outputType'    => QRCode::OUTPUT_IMAGE_PNG,
            'imageBase64'   => false,
            'version'       => QRCode::VERSION_AUTO,
            'scale'         => 5,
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
     * Return a base64 data URI (PNG when GD is available, SVG otherwise) completely in memory.
     *
     * @param string $payAddress
     * @return string
     */
    public function get_data_uri($payAddress)
    {
        try {
            return (string) (new QRCode($this->options))->render((string) $payAddress);
        } catch (Throwable $e) {
            if (function_exists('sargapay_plugin_log')) {
                sargapay_plugin_log('QR generation error: ' . $e->getMessage(), 'error');
            }
            return '';
        }
    }

    /**
     * Return raw binary PNG bytes in memory for email CID embedding (zero disk writes).
     *
     * @param string $payAddress
     * @return string Raw PNG bytes, or empty string if GD is unavailable.
     */
    public function generate_png_bytes($payAddress)
    {
        if (!extension_loaded('gd')) {
            return '';
        }
        try {
            $raw = (new QRCode($this->png_options))->render((string) $payAddress);
            return is_string($raw) ? $raw : '';
        } catch (Throwable $e) {
            if (function_exists('sargapay_plugin_log')) {
                sargapay_plugin_log('QR PNG bytes error: ' . $e->getMessage(), 'warning');
            }
            return '';
        }
    }

    /**
     * Render QR code directly in memory as an <img> tag with data URI (no disk writes, never calls exit()).
     */
    public function generate($payAddress)
    {
        $img_data = $this->get_data_uri($payAddress);
        if ($img_data !== '') {
            echo '<img src="' . esc_attr($img_data) . '" alt="' . esc_attr__('Cardano Payment QR Code', 'sargapay') . '" />';
        }
    }

    /**
     * Legacy helper kept for backwards compatibility; prefer generate_png_bytes() for emails.
     */
    public function QR_URL($payAddress)
    {
        return '';
    }
}
