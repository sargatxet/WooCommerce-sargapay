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
 * Pure-PHP Cardano CIP-1852 Shelley BaseAddress derivation from an Account Public Key (xpub / acct_xvk / hex).
 * Uses PHP's built-in bcmath + sodium (Blake2b-224) + HMAC-SHA512 with zero external binaries or WASM.
 */
class Sargapay_Cardano_Address
{
    // Ed25519 prime p = 2^255 - 19
    const P  = '57896044618658097711785492504343953926634992332820282019728792003956564819949';
    // Curve constant d = -121665 / 121666 mod p
    const D  = '37095705934669439343138083508754565189542113879843219016388785533085940283555';
    // 2 * d mod p
    const D2 = '16295367250680780974490674513165176452449235426866156013048779062215315747161';
    // Base point Bx, By
    const BX = '15112221349535400772501151409588531511454012693041857206046113283949847762202';
    const BY = '46316835694926478169428394003475163141307993866256225615783033603165251855960';
    // sqrt(-1) mod p = 2^((p-1)/4) mod p
    const I  = '19681161376707505956807079304988542015446066515923890162744021073123829784752';
    // (p + 3) / 8
    const P_PLUS_3_DIV_8 = '7237005577332262213973186563042994240829374041602535252466099000494570602494';

    const BECH32_CHARSET = 'qpzry9x8gf2tvdw0s3jn54khce6mua7l';

    /**
     * Check whether this PHP runtime supports pure-PHP address derivation.
     *
     * @return bool
     */
    public static function is_supported()
    {
        return extension_loaded('bcmath')
            && function_exists('sodium_crypto_generichash')
            && function_exists('hash_hmac');
    }

    /**
     * Derive a CIP-1852 Shelley BaseAddress at path 0/$index with stake key 2/0.
     *
     * @param string $mpk        Account xpub (128-char hex, xpub..., or acct_xvk... bech32).
     * @param int    $index      Address index (>= 0).
     * @param bool   $is_testnet True for Preview/Preprod testnet (addr_test1...), false for Mainnet (addr1...).
     * @return string            Bech32 Cardano address.
     * @throws InvalidArgumentException|RuntimeException
     */
    public static function derive_base_address($mpk, $index, $is_testnet = false)
    {
        if (!self::is_supported()) {
            throw new RuntimeException('Pure-PHP Cardano derivation requires bcmath and sodium extensions.');
        }
        $index = (int) $index;
        if ($index < 0 || $index >= 0x80000000) {
            throw new InvalidArgumentException('Address index must be between 0 and 2^31 - 1.');
        }

        $raw = self::parse_account_xpub($mpk);
        $pub = substr($raw, 0, 32);
        $cc  = substr($raw, 32, 32);

        // Payment key: derive(0).derive($index)
        list($ext_pub, $ext_cc) = self::derive_child($pub, $cc, 0);
        list($pay_pub, )        = self::derive_child($ext_pub, $ext_cc, $index);

        // Stake key: derive(2).derive(0)
        list($stk_chain_pub, $stk_chain_cc) = self::derive_child($pub, $cc, 2);
        list($stk_pub, )                    = self::derive_child($stk_chain_pub, $stk_chain_cc, 0);

        $pay_hash = sodium_crypto_generichash($pay_pub, '', 28);
        $stk_hash = sodium_crypto_generichash($stk_pub, '', 28);

        // Shelley BaseAddress header: type 0 (keyhash/keyhash) | network_id (1=mainnet, 0=testnet)
        $header  = chr($is_testnet ? 0x00 : 0x01);
        $payload = $header . $pay_hash . $stk_hash;
        $hrp     = $is_testnet ? 'addr_test' : 'addr';

        return self::bech32_encode($hrp, self::convert_bits(array_values(unpack('C*', $payload)), 8, 5, true));
    }

    /**
     * Parse account extended public key (hex or bech32) into 64 raw bytes (32B pubkey + 32B chain code).
     *
     * @param string $mpk
     * @return string 64-byte binary string.
     */
    public static function parse_account_xpub($mpk)
    {
        $mpk = trim((string) $mpk);
        if ($mpk === '') {
            throw new InvalidArgumentException('Empty master public key.');
        }

        // 128 hex characters (Yoroi / raw hex xpub)
        if (strlen($mpk) === 128 && ctype_xdigit($mpk)) {
            return hex2bin($mpk);
        }

        // Bech32 encoded (xpub..., acct_xvk..., etc.)
        $decoded = self::bech32_decode($mpk);
        if ($decoded === null) {
            throw new InvalidArgumentException('Invalid Cardano master public key format.');
        }
        $bytes = self::convert_bits($decoded['data'], 5, 8, false);
        if ($bytes === null || count($bytes) !== 64) {
            throw new InvalidArgumentException('Decoded master public key must be 64 bytes.');
        }

        return pack('C*', ...$bytes);
    }

    /**
     * BIP32-Ed25519 non-hardened public child derivation (CKDpub).
     *
     * @param string $pub32   32-byte compressed Ed25519 public key.
     * @param string $chain32 32-byte chain code.
     * @param int    $index   Child index (0 <= index < 2^31).
     * @return array{0: string, 1: string} [child_pub32, child_chain32]
     */
    public static function derive_child($pub32, $chain32, $index)
    {
        $index_le = pack('V', $index);
        $z        = hash_hmac('sha512', "\x02" . $pub32 . $index_le, $chain32, true);
        $c_full   = hash_hmac('sha512', "\x03" . $pub32 . $index_le, $chain32, true);
        $child_cc = substr($c_full, 32, 32);

        // Z_L = first 28 bytes (little-endian), scalar = 8 * Z_L
        $zl_int = self::le_bytes_to_bc(substr($z, 0, 28));
        $scalar = bcmul($zl_int, '8');

        $parent_pt = self::ed25519_decompress($pub32);
        $delta_pt  = self::ed25519_scalarmult_base($scalar);
        $child_pt  = self::ed25519_point_add($parent_pt, $delta_pt);
        $child_pub = self::ed25519_compress($child_pt);

        return array($child_pub, $child_cc);
    }

    // -------------------------------------------------------------------------
    // Ed25519 Extended Twisted Edwards Coordinates (X, Y, Z, T) via bcmath
    // -------------------------------------------------------------------------

    private static function mod_p($a)
    {
        $r = bcmod($a, self::P);
        if (bccomp($r, '0') < 0) {
            $r = bcadd($r, self::P);
        }
        return $r;
    }

    private static function mod_inv($a)
    {
        // Fermat's little theorem: a^(p-2) mod p
        return bcpowmod(self::mod_p($a), bcsub(self::P, '2'), self::P);
    }

    private static function ed25519_point_add($p1, $p2)
    {
        list($x1, $y1, $z1, $t1) = $p1;
        list($x2, $y2, $z2, $t2) = $p2;

        $a = self::mod_p(bcmul(bcsub($y1, $x1), bcsub($y2, $x2)));
        $b = self::mod_p(bcmul(bcadd($y1, $x1), bcadd($y2, $x2)));
        $c = self::mod_p(bcmul(bcmul($t1, self::D2), $t2));
        $d = self::mod_p(bcmul(bcmul('2', $z1), $z2));

        $e = self::mod_p(bcsub($b, $a));
        $f = self::mod_p(bcsub($d, $c));
        $g = self::mod_p(bcadd($d, $c));
        $h = self::mod_p(bcadd($b, $a));

        return array(
            self::mod_p(bcmul($e, $f)),
            self::mod_p(bcmul($g, $h)),
            self::mod_p(bcmul($f, $g)),
            self::mod_p(bcmul($e, $h)),
        );
    }

    private static function ed25519_point_double($p1)
    {
        list($x1, $y1, $z1, ) = $p1;

        $a = self::mod_p(bcmul($x1, $x1));
        $b = self::mod_p(bcmul($y1, $y1));
        $c = self::mod_p(bcmul('2', bcmul($z1, $z1)));
        $h = self::mod_p(bcadd($a, $b));
        $xy = bcadd($x1, $y1);
        $e = self::mod_p(bcsub($h, self::mod_p(bcmul($xy, $xy))));
        $g = self::mod_p(bcsub($a, $b));
        $f = self::mod_p(bcadd($c, $g));

        return array(
            self::mod_p(bcmul($e, $f)),
            self::mod_p(bcmul($g, $h)),
            self::mod_p(bcmul($f, $g)),
            self::mod_p(bcmul($e, $h)),
        );
    }

    private static function ed25519_scalarmult_base($scalar)
    {
        $result = array('0', '1', '1', '0'); // Identity point (0, 1)
        $addend = array(
            self::BX,
            self::BY,
            '1',
            self::mod_p(bcmul(self::BX, self::BY)),
        );

        $n = $scalar;
        while (bccomp($n, '0') > 0) {
            if (bcmod($n, '2') === '1') {
                $result = self::ed25519_point_add($result, $addend);
            }
            $addend = self::ed25519_point_double($addend);
            $n      = bcdiv($n, '2', 0);
        }

        return $result;
    }

    private static function ed25519_decompress($bytes32)
    {
        $arr  = array_values(unpack('C*', $bytes32));
        $sign = ($arr[31] >> 7) & 1;
        $arr[31] &= 0x7F;

        $y = self::le_bytes_to_bc(pack('C*', ...$arr));
        if (bccomp($y, self::P) >= 0) {
            throw new InvalidArgumentException('Invalid Ed25519 public key (y >= p).');
        }

        $y2  = self::mod_p(bcmul($y, $y));
        $u   = self::mod_p(bcsub($y2, '1'));
        $v   = self::mod_p(bcadd(bcmul(self::D, $y2), '1'));
        $x2  = self::mod_p(bcmul($u, self::mod_inv($v)));

        if (bccomp($x2, '0') === 0) {
            $x = '0';
        } else {
            $x = bcpowmod($x2, self::P_PLUS_3_DIV_8, self::P);
            if (bccomp(self::mod_p(bcmul($x, $x)), $x2) !== 0) {
                $x = self::mod_p(bcmul($x, self::I));
            }
            if (bccomp(self::mod_p(bcmul($x, $x)), $x2) !== 0) {
                throw new InvalidArgumentException('Invalid Ed25519 public key (not on curve).');
            }
            if ((int) bcmod($x, '2') !== $sign) {
                $x = bcsub(self::P, $x);
            }
        }

        return array($x, $y, '1', self::mod_p(bcmul($x, $y)));
    }

    private static function ed25519_compress($pt)
    {
        list($x, $y, $z, ) = $pt;
        $z_inv = self::mod_inv($z);
        $ax    = self::mod_p(bcmul($x, $z_inv));
        $ay    = self::mod_p(bcmul($y, $z_inv));

        $bytes     = self::bc_to_le_bytes($ay, 32);
        $sign      = (int) bcmod($ax, '2');
        $bytes[31] = ($bytes[31] & 0x7F) | ($sign << 7);

        return pack('C*', ...$bytes);
    }

    private static function le_bytes_to_bc($binary)
    {
        $arr = array_values(unpack('C*', $binary));
        $res = '0';
        for ($i = count($arr) - 1; $i >= 0; $i--) {
            $res = bcadd(bcmul($res, '256'), (string) $arr[$i]);
        }
        return $res;
    }

    private static function bc_to_le_bytes($num, $len)
    {
        $out = array();
        $n   = $num;
        for ($i = 0; $i < $len; $i++) {
            $out[] = (int) bcmod($n, '256');
            $n     = bcdiv($n, '256', 0);
        }
        return $out;
    }

    // -------------------------------------------------------------------------
    // Bech32 Encoding / Decoding (BIP-173)
    // -------------------------------------------------------------------------

    private static function bech32_polymod(array $values)
    {
        $gen = array(0x3b6a57b2, 0x26508e6d, 0x1ea119fa, 0x3d4233dd, 0x2a1462b3);
        $chk = 1;
        foreach ($values as $v) {
            $b   = $chk >> 25;
            $chk = (($chk & 0x1ffffff) << 5) ^ $v;
            for ($i = 0; $i < 5; $i++) {
                if (($b >> $i) & 1) {
                    $chk ^= $gen[$i];
                }
            }
        }
        return $chk;
    }

    private static function bech32_hrp_expand($hrp)
    {
        $ret = array();
        $len = strlen($hrp);
        for ($i = 0; $i < $len; $i++) {
            $ret[] = ord($hrp[$i]) >> 5;
        }
        $ret[] = 0;
        for ($i = 0; $i < $len; $i++) {
            $ret[] = ord($hrp[$i]) & 31;
        }
        return $ret;
    }

    public static function bech32_encode($hrp, array $data)
    {
        $values   = array_merge(self::bech32_hrp_expand($hrp), $data, array(0, 0, 0, 0, 0, 0));
        $polymod  = self::bech32_polymod($values) ^ 1;
        $checksum = array();
        for ($i = 0; $i < 6; $i++) {
            $checksum[] = ($polymod >> (5 * (5 - $i))) & 31;
        }
        $combined = array_merge($data, $checksum);
        $out      = $hrp . '1';
        $charset  = self::BECH32_CHARSET;
        foreach ($combined as $d) {
            $out .= $charset[$d];
        }
        return $out;
    }

    public static function bech32_decode($str)
    {
        $str = strtolower(trim($str));
        $pos = strrpos($str, '1');
        if ($pos === false || $pos < 1 || $pos + 7 > strlen($str)) {
            return null;
        }

        $hrp      = substr($str, 0, $pos);
        $data_str = substr($str, $pos + 1);
        $data     = array();
        $len      = strlen($data_str);
        for ($i = 0; $i < $len; $i++) {
            $idx = strpos(self::BECH32_CHARSET, $data_str[$i]);
            if ($idx === false) {
                return null;
            }
            $data[] = $idx;
        }

        if (self::bech32_polymod(array_merge(self::bech32_hrp_expand($hrp), $data)) !== 1) {
            return null;
        }

        return array(
            'hrp'  => $hrp,
            'data' => array_slice($data, 0, -6),
        );
    }

    private static function convert_bits(array $data, $from_bits, $to_bits, $pad = true)
    {
        $acc   = 0;
        $bits  = 0;
        $ret   = array();
        $maxv  = (1 << $to_bits) - 1;
        foreach ($data as $value) {
            if ($value < 0 || ($value >> $from_bits)) {
                return null;
            }
            $acc   = ($acc << $from_bits) | $value;
            $bits += $from_bits;
            while ($bits >= $to_bits) {
                $bits -= $to_bits;
                $ret[] = ($acc >> $bits) & $maxv;
            }
        }
        if ($pad) {
            if ($bits > 0) {
                $ret[] = ($acc << ($to_bits - $bits)) & $maxv;
            }
        } elseif ($bits >= $from_bits || (($acc << ($to_bits - $bits)) & $maxv)) {
            return null;
        }
        return $ret;
    }
}
