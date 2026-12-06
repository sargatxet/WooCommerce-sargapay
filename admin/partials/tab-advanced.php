<?php
if (!defined('WPINC')) {
    die;
}
?>
<div class="sp-stack">
    <section class="sp-card">
        <div class="sp-card-head">
            <h2 class="sp-card-title"><?php echo esc_html__('Pricing & Payment Window', 'sargapay'); ?></h2>
            <p class="sp-card-desc"><?php echo esc_html__('Configure exchange-rate buffer markup and how long unpaid orders remain open.', 'sargapay'); ?></p>
        </div>

        <div class="sp-grid-2">
            <div class="sp-field">
                <label class="sp-label" for="sp-markup"><?php echo esc_html__('Exchange Rate Markup (%)', 'sargapay'); ?></label>
                <input id="sp-markup" type="number" step="0.1" class="sp-input" x-model="form.markup" />
                <p class="sp-help"><?php echo esc_html__('Optional percentage added to the ADA price calculation to cushion volatility (e.g. 2.5 or 5).', 'sargapay'); ?></p>
            </div>

            <div class="sp-field">
                <label class="sp-label" for="sp-time-wait"><?php echo esc_html__('Payment Window (Hours)', 'sargapay'); ?></label>
                <input id="sp-time-wait" type="number" min="1" step="1" class="sp-input" x-model="form.time_wait" />
                <p class="sp-help"><?php echo esc_html__('Orders without sufficient confirmations after this window are automatically cancelled.', 'sargapay'); ?></p>
            </div>
        </div>
    </section>

    <section class="sp-card">
        <div class="sp-card-head">
            <h2 class="sp-card-title"><?php echo esc_html__('Automatic Address Pool', 'sargapay'); ?></h2>
            <p class="sp-card-desc"><?php echo esc_html__('SargaPay derives new Cardano addresses automatically in pure PHP during checkout and background cron runs.', 'sargapay'); ?></p>
        </div>

        <div class="sp-grid-2">
            <div class="sp-stat-card">
                <div class="sp-stat-label"><?php echo esc_html__('Unused Mainnet Addresses', 'sargapay'); ?></div>
                <div class="sp-stat-value" x-text="addrsCount.mainnet"></div>
            </div>
            <div class="sp-stat-card">
                <div class="sp-stat-label"><?php echo esc_html__('Unused Preview Addresses', 'sargapay'); ?></div>
                <div class="sp-stat-value" x-text="addrsCount.testnet"></div>
            </div>
        </div>
    </section>
</div>
