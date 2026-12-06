=== SargaPay ===
Contributors: trakadev
Donate link: https://sargatxet.cloud/
Tags: cardano, ada, crypto, payment-gateway, checkout
Requires at least: 6.0
Tested up to: 7.1
Stable tag: 3.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept Cardano (ADA) payments directly in your store with free decentralized Koios verification, pure-PHP address derivation, and zero-WASM browser wallets.

== Description ==

SargaPay is a free, open-source, non-custodial Cardano (ADA) payment gateway for WooCommerce. Your customers pay directly from their Cardano wallets straight to your own wallet — no middleman, no custody, and no third-party transaction fees.

Every order automatically receives a unique, freshly derived Shelley payment address on your server in pure PHP using your Account Master Public Key (`xpub` / `acct_xvk`). Your private keys never touch your server.

= Key Features =

* **Free & Decentralized Default Provider (Koios):** Works out of the box with zero API keys required via the decentralized Koios network, with optional Bearer token and custom self-hosted node URL support.
* **Blockfrost & Self-Hosted Compatible:** Also supports Blockfrost, Dolos, Yaci Store, and Blockfrost RYO via custom API base URLs.
* **Automatic Pure-PHP Address Derivation:** Derives unique CIP-1852 Shelley Base Addresses server-side during checkout and background cron runs — no manual address uploads required.
* **Zero-WASM CIP-30 Browser Wallets:** Dynamically discovers any installed Cardano browser wallet extension (Lace, Eternl, Vespr, Typhon, Yoroi, NuFi, Begin, Flint, and more) with a lightweight pure-JS transaction builder that never freezes your storefront.
* **WooCommerce Blocks & HPOS Compatible:** Works seamlessly with modern WooCommerce Blocks Checkout, Classic Checkout, and High-Performance Order Storage (HPOS).
* **Storefront Appearance Customizer:** Customize payment card colors, border radius, shadow, light/dark themes, and headings with a live interactive preview right in WordPress Admin.
* **In-Memory QR Codes & Modern Emails:** Generates crisp QR codes completely in memory (no writable uploads folder needed) and embeds them cleanly in payment instruction emails.
* **Live Payment Status Polling & Batched Verification:** Efficient batched Koios confirmation checks, partial payment tracking, Cardanoscan explorer links, and live confirmation status on the Order Received page.

== Requirements ==

* WordPress 6.0 or higher
* WooCommerce 7.0 or higher
* PHP 7.4 or higher (with `bcmath` and `sodium` extensions enabled; `gd` recommended for PNG QR codes, with automatic SVG fallback)

== External services ==

To verify on-chain Cardano transactions, calculate live ADA exchange rates, and submit signed browser wallet transactions, SargaPay connects to the following external services:

1. **Koios API (Default Blockchain Provider)**
   * **Endpoints:** `https://api.koios.rest/api/v1` (Cardano Mainnet) and `https://preview.koios.rest/api/v1` (Cardano Preview Testnet), or a merchant-configured self-hosted Koios URL.
   * **Data sent:** Derived public Cardano payment addresses (to check payment confirmations), Cardano epoch protocol parameter requests, and customer-signed transaction CBOR payloads when paying via a CIP-30 browser wallet. No personal customer data is transmitted.
   * **Service Info & Terms:** [Koios Network](https://koios.rest/)

2. **CoinGecko Public API (Live ADA Price Feed)**
   * **Endpoints:** `https://api.coingecko.com/api/v3/simple/price` and `https://api.coingecko.com/api/v3/simple/supported_vs_currencies`.
   * **Data sent:** Store currency code (e.g., USD, EUR) to retrieve the live ADA exchange rate at checkout. No personal customer data is transmitted.
   * **Terms & Privacy:** [CoinGecko Terms of Service](https://www.coingecko.com/en/terms) | [CoinGecko Privacy Policy](https://www.coingecko.com/en/privacy)

3. **Blockfrost API (Optional — Only if Selected by Merchant)**
   * **Endpoints:** `https://cardano-mainnet.blockfrost.io/api/v0` and `https://cardano-preview.blockfrost.io/api/v0`, or a merchant-configured custom URL (Dolos, Yaci Store, Blockfrost RYO).
   * **Data sent:** Only contacted if the store administrator explicitly selects Blockfrost as the active provider. Sends public payment addresses, protocol parameter requests, and signed transaction CBOR payloads.
   * **Terms & Privacy:** [Blockfrost Terms of Service](https://blockfrost.io/terms) | [Blockfrost Privacy Policy](https://blockfrost.io/privacy)

== Frequently Asked Questions ==

= Do I need an API key to use SargaPay? =

No. SargaPay uses the free, decentralized Koios API by default with no API key required. You can optionally add a Koios Bearer token, point SargaPay to your own self-hosted Koios/Dolos/Yaci Store node, or use Blockfrost.

= Is my wallet private key ever stored on WordPress? =

Never. SargaPay only uses your public Account Master Public Key (`xpub` / `acct_xvk` or 128-character hex), which can only generate receive addresses and cannot spend funds.

= How do I get my Account Master Public Key (xpub)? =

* **Eternl / Lace / Yoroi:** Open your wallet settings and export the Account Public Key (`xpub` / `acct_xvk` or 128-char hex).
* **Daedalus:** Go to *More → Settings → Wallet Public Key* and copy the `acct_xvk` key.
* Paste the key in **SargaPay → Provider & Keys** and click **Test Public Key** to verify the derived Mainnet and Preview addresses match your wallet before enabling live checkout.

= How do I set up SargaPay? =

1. Activate **SargaPay** (requires WooCommerce).
2. Open **SargaPay** in your WordPress Admin sidebar.
3. Go to **Provider & Keys**, keep **Koios** selected (free default), paste your Account Master Public Key (`xpub`), and verify it with **Test Public Key**.
4. Go to **General**, enable **SargaPay Gateway**, choose **Preview Testnet** (for testing) or **Cardano Mainnet**, and click **Save Settings**.

== Screenshots ==

1. SargaPay Admin Dashboard — General settings and Sargatxet Cardano Staking Pool banner.
2. Provider & Keys — Free decentralized Koios default, optional Blockfrost/custom URL support, and pure-PHP Master Public Key tester.
3. Appearance Customizer — Theme presets, colors, typography, and live interactive Storefront Payment Card preview.
4. Cardano Orders — Real-time order status, ADA totals, exchange rates, and derived Cardano payment addresses.
5. WooCommerce Blocks Checkout — Native Pay with Cardano ADA option at checkout.
6. Order Received Payment Card — Exact ADA amount, copy-paste controls, in-memory QR code, CIP-30 browser wallet buttons, and live status polling.

== Changelog ==

= 3.0.0 =
* Added free, decentralized Koios API v1 as the default blockchain provider (no API key required, optional Bearer token, optional custom self-hosted URL).
* Kept Blockfrost support with custom API base URLs (Dolos, Yaci Store, Blockfrost RYO) and a migration notice.
* Implemented pure-PHP server-side CIP-1852 Shelley BaseAddress derivation (automatic on-demand derivation at checkout + background cron pool refill) and locked down all legacy unauthenticated AJAX endpoints.
* Replaced heavy WASM/asm.js wallet libraries with zero-WASM `@stricahq/typhonjs` v4, dynamic CIP-30 browser wallet discovery, and nonce-protected WordPress REST transaction proxy endpoints.
* Replaced the React/MUI admin panel with a lightweight, zero-build PHP + self-hosted Alpine.js dashboard with a Storefront Appearance Customizer and live preview.
* Added zero-build WooCommerce Blocks Checkout integration and declared WooCommerce HPOS (`custom_order_tables`) compatibility.
* Upgraded payment confirmation engine with batched Koios queries, cron overlap lock, `tx_hash` metadata + Cardanoscan explorer links, native `$order->payment_complete()`, partial payment notices, 60s clock-skew grace, outage-safe expiration, and live Order Received status polling.
* Switched QR code rendering to zero-disk-write in-memory generation (`VERSION_AUTO`) and redesigned WooCommerce payment instruction emails with copy-paste-safe addresses and duplicate-send protection.
* Added automated PHP/Node test suite (`npm test`).

= 2.2.2 =
* Updated core libraries.
* Added missing Spanish (ES) translations.

= 2.1.1 =
* Fixed issue where the total value displayed as 0 when the default currency was set to ADA.

= 2.1 =
* Added Cardano Currency to WooCommerce.
* Fixed markup calculation error.
* Updated Testnet to Preview Testnet Network.

= 2.0 =
* Admin Dashboard UI.
* Enable/Disable Light Wallets.

= 1.0 =
* Initial Cardano ADA payment support.
* Light wallet buttons for Cardano.