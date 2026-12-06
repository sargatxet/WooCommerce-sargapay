<?php
if (!defined('WPINC')) {
    die;
}
?>
<div class="sp-stack">
    <section class="sp-card">
        <div class="sp-card-head">
            <h2 class="sp-card-title"><?php echo esc_html__('Gateway Status & Mode', 'sargapay'); ?></h2>
            <p class="sp-card-desc"><?php echo esc_html__('Control whether Cardano ADA payments are live at checkout and which network is active.', 'sargapay'); ?></p>
        </div>

        <div class="sp-toggle-list">
            <div class="sp-toggle-row">
                <div>
                    <p class="sp-toggle-title"><?php echo esc_html__('Enable SargaPay Gateway', 'sargapay'); ?></p>
                    <p class="sp-toggle-desc"><?php echo esc_html__('Display Cardano (ADA) as a payment method during WooCommerce checkout.', 'sargapay'); ?></p>
                </div>
                <label class="sp-switch">
                    <input type="checkbox" x-model="form.enabled" />
                    <span class="sp-switch-track"></span>
                </label>
            </div>

            <div class="sp-toggle-row">
                <div>
                    <p class="sp-toggle-title"><?php echo esc_html__('Browser Wallet Extensions (CIP-30)', 'sargapay'); ?></p>
                    <p class="sp-toggle-desc"><?php echo esc_html__('Automatically detect installed Cardano browser wallets (Lace, Eternl, Vespr, Typhon, Yoroi, etc.) for one-click payment.', 'sargapay'); ?></p>
                </div>
                <label class="sp-switch">
                    <input type="checkbox" x-model="form.lightWallets" />
                    <span class="sp-switch-track"></span>
                </label>
            </div>

            <div class="sp-toggle-row">
                <div>
                    <p class="sp-toggle-title"><?php echo esc_html__('Preview Testnet Mode', 'sargapay'); ?></p>
                    <p class="sp-toggle-desc"><?php echo esc_html__('Use Cardano Preview Testnet (tADA) for testing orders before accepting real Mainnet payments.', 'sargapay'); ?></p>
                </div>
                <label class="sp-switch">
                    <input type="checkbox" x-model="form.testmode" />
                    <span class="sp-switch-track"></span>
                </label>
            </div>
        </div>
    </section>

    <section class="sp-card">
        <div class="sp-card-head">
            <h2 class="sp-card-title"><?php echo esc_html__('Checkout Display', 'sargapay'); ?></h2>
            <p class="sp-card-desc"><?php echo esc_html__('Customize the payment method label and description shown on the WooCommerce checkout page.', 'sargapay'); ?></p>
        </div>

        <div class="sp-stack">
            <div class="sp-field">
                <label class="sp-label" for="sp-title"><?php echo esc_html__('Checkout Title', 'sargapay'); ?></label>
                <input id="sp-title" type="text" class="sp-input" x-model="form.title" placeholder="<?php echo esc_attr__('Pay with Cardano ADA', 'sargapay'); ?>" />
            </div>

            <div class="sp-field">
                <label class="sp-label" for="sp-desc"><?php echo esc_html__('Checkout Description', 'sargapay'); ?></label>
                <textarea id="sp-desc" class="sp-textarea" x-model="form.description" placeholder="<?php echo esc_attr__('Pay directly from any Cardano wallet.', 'sargapay'); ?>"></textarea>
            </div>
        </div>
    </section>

    <section class="sp-card">
        <div class="sp-card-head">
            <h2 class="sp-card-title"><?php echo esc_html__('Confirmations & Fallback Currency', 'sargapay'); ?></h2>
            <p class="sp-card-desc"><?php echo esc_html__('Configure how many blockchain confirmations mark an order as paid.', 'sargapay'); ?></p>
        </div>

        <div class="sp-grid-2">
            <div class="sp-field">
                <label class="sp-label" for="sp-confirmations"><?php echo esc_html__('Required Confirmations', 'sargapay'); ?></label>
                <select id="sp-confirmations" class="sp-select" x-model="form.confirmations">
                    <?php foreach (array('1','2','3','4','5','6','7','8','9','10','20','30','40','50') as $c) : ?>
                        <option value="<?php echo esc_attr($c); ?>"><?php echo esc_html($c); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="sp-help"><?php echo esc_html__('10 confirmations (~3–4 minutes) is recommended for most stores.', 'sargapay'); ?></p>
            </div>

            <div class="sp-field">
                <label class="sp-label" for="sp-currency"><?php echo esc_html__('Fallback Fiat Currency', 'sargapay'); ?></label>
                <select id="sp-currency" class="sp-select" x-model="form.currency">
                    <option value="USD">USD ($)</option>
                    <option value="EUR">EUR (€)</option>
                    <option value="ADA">ADA (₳)</option>
                </select>
                <p class="sp-help"><?php echo esc_html__('Used only if your store’s WooCommerce currency is not supported by the price feed.', 'sargapay'); ?></p>
            </div>
        </div>
    </section>
</div>
