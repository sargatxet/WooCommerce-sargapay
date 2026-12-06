# SargaPay — Cardano ADA Payment Gateway for WooCommerce

Open-source, non-custodial Cardano (ADA) payment gateway for WooCommerce. Generate unique CIP-1852 payment addresses automatically from your Account Public Key (`xpub`) with **zero private keys on your server**, verify transactions via **Koios** (free & decentralized default) or **self-hosted indexers**, and let customers pay in one click with any **CIP-30 browser wallet extension**.

---

## Key Features

- **Koios Default Provider (Free & Decentralized)**: Works out of the box with no API key required (`api.koios.rest` / `preview.koios.rest`). Supports optional Koios Bearer Tokens and custom self-hosted Koios URLs.
- **Self-Hosted & Blockfrost-Compatible Support**: Point to your own **Dolos**, **Yaci Store**, or **Blockfrost RYO** instance via Custom API Base URL (API key optional for self-hosted URLs). Includes an in-admin migration notice for stores still using hosted Blockfrost.
- **100% Server-Side Pure-PHP Address Derivation**: Automatically derives CIP-1852 Shelley `BaseAddress` (`addr1...` / `addr_test1...`) on checkout and via background cron using PHP's built-in `bcmath` + `sodium`. Your `xpub` never leaves WordPress.
- **Dynamic CIP-30 Browser Wallet Extensions (Zero WASM)**: Powered by `@stricahq/typhonjs` (78 KiB pure JS, zero `.wasm` files, no page freezes). Automatically detects installed extensions (**Lace**, **Eternl**, **Vespr**, **Typhon**, **Yoroi**, **Flint**, **Begin**, **Nami**, **NuFi**, etc.) and proxies protocol parameters/tx submission through nonce-protected WordPress REST endpoints so API keys never reach the browser.
- **Modern Checkout UI & Appearance Customizer**: Customize Light/Dark/Auto themes, accent colors, card backgrounds, corner radius, QR/countdown visibility, and custom copy with a **live interactive preview** inside **Sargapay → Appearance**.
- **WooCommerce Blocks & HPOS Compatible**: Declares compatibility for WooCommerce Cart/Checkout Blocks and High-Performance Order Storage (`custom_order_tables`).

---

## Requirements

- **WordPress** 6.0+ & **WooCommerce** 7.0+
- **PHP** 7.4+ (with `bcmath`, `sodium`, and `gd` extensions — standard on modern PHP hosts)
- **Node.js** 20+ (only required for building from source)

---

## Development & Building from Source

The Admin Dashboard is built with **server-rendered PHP partials + self-hosted Alpine.js + plain CSS** (zero build step required to edit the admin UI). Only the lightweight 73 KiB zero-WASM frontend wallet script uses webpack:

```bash
# 1. Install dependencies
npm install --legacy-peer-deps

# 2. Build Zero-WASM Frontend Wallets bundle (build/frontend/wallets.js)
npm run build

# 3. Build WooCommerce Checkout Blocks bundle (optional)
npm run build-block
```

---

## Running Automated Tests

The test suite runs:
1. PHP syntax linting (`php -l`) across all plugin PHP files.
2. Pure-PHP CIP-1852 address derivation tests (verified byte-for-byte against Emurgo `cardano-serialization-lib`).
3. Koios & Blockfrost provider URL and confirmation evaluation tests (exact match, underpayment, split payments, internal self-spends, stale timestamps).
4. Zero-WASM `@stricahq/typhonjs` transaction building test and build artifact verification.

```bash
npm test
```

> Uses your local `php` binary if installed, or automatically falls back to `docker run wordpress:php8.2-apache`.

---

## Quick Setup Guide

1. Install and activate **SargaPay** in WordPress (**Plugins → Add New**).
2. Open **Sargapay → Provider & Keys**:
   - **Blockchain Provider**: Keep **Koios (Free & Decentralized)** selected — no API key needed! (Optionally add a Koios Bearer Token, or switch to **Blockfrost / Self-Hosted Compatible** with your Dolos / Yaci Store / Blockfrost RYO URL.)
   - **Account Master Public Key (`xpub`)**: Paste your Shelley account extended public key (`xpub...`, `acct_xvk...`, or 128-char hex from Yoroi, Eternl, Lace, AdaLite, or Daedalus) and click **Test Public Key** to verify the derived address matches your wallet.
3. Open **Sargapay → Appearance** to customize the storefront payment card colors, preset theme, corner radius, and visibility toggles with live preview.
4. Open **Sargapay → General** to enable the gateway, choose Mainnet or Preview Testnet, and set required confirmations.

---

## Project Structure

```text
├── admin/
│   ├── assets/                     # Plain CSS design tokens + self-hosted Alpine.js + admin controller
│   ├── partials/                   # Server-rendered PHP admin views (General, Keys, Appearance, Advanced, Orders)
│   └── class-sargapay-admin.php    # WP Admin hooks, REST settings API, migration notice
├── includes/                       # Plugin core, loader, WooCommerce Blocks integration
├── paymentGateway/cardano/
│   ├── providers/                  # Pluggable blockchain providers (Koios, Blockfrost/Custom URL)
│   ├── functions/                  # Thank You page, View Order card, DB setup, email, admin AJAX
│   ├── class-sargapay-cardano-address.php  # Pure-PHP CIP-1852 address derivation
│   ├── class-sargapay-confirm-payment.php  # Cron payment verification
│   ├── class-sargapay-gateway.php          # WooCommerce WC_Payment_Gateway
│   └── class-sargapay-rest-tx.php          # Nonce-protected REST proxy for CIP-30 wallets
├── public/                         # Scoped public asset enqueuing
├── src/frontend/wallets.js         # Zero-WASM @stricahq/typhonjs CIP-30 wallet integration
└── tests/                          # Automated PHP & Node test suite
```

---

## License

GPL-2.0-or-later — see [LICENSE.txt](LICENSE.txt).
