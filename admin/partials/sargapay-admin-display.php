<?php
/**
 * Main Admin Dashboard View (PHP + Alpine.js)
 *
 * @package    sargapay
 * @subpackage sargapay/admin/partials
 */

if (!defined('WPINC')) {
    die;
}
?>
<div class="sp-admin" x-data="sargapayAdminApp()" x-cloak>
    <header class="sp-topbar">
        <div class="sp-topbar-inner">
            <div class="sp-brand">
                <div class="sp-brand-mark" aria-hidden="true">₳</div>
                <div>
                    <h1 class="sp-brand-title"><?php echo esc_html__('SargaPay', 'sargapay'); ?></h1>
                    <div class="sp-brand-meta">
                        <span class="sp-pill" :class="form.testmode ? 'sp-pill-warn' : 'sp-pill-success'" x-text="form.testmode ? '<?php echo esc_js(__('Preview Testnet', 'sargapay')); ?>' : '<?php echo esc_js(__('Cardano Mainnet', 'sargapay')); ?>'"></span>
                        <span class="sp-pill sp-pill-accent" x-text="form.provider === 'koios' ? '<?php echo esc_js(__('Koios', 'sargapay')); ?>' : '<?php echo esc_js(__('Blockfrost / Custom', 'sargapay')); ?>'"></span>
                        <span>v<?php echo esc_html(SARGAPAY_VERSION); ?></span>
                    </div>
                </div>
            </div>

            <div class="sp-topbar-actions">
                <span class="sp-unsaved-dot" x-show="isDirty" x-transition>
                    <?php echo esc_html__('Unsaved changes', 'sargapay'); ?>
                </span>
                <button
                    type="button"
                    class="sp-btn sp-btn-primary"
                    :disabled="saving || !isDirty"
                    @click="saveSettings()"
                >
                    <span x-show="!saving"><?php echo esc_html__('Save Settings', 'sargapay'); ?></span>
                    <span x-show="saving"><?php echo esc_html__('Saving…', 'sargapay'); ?></span>
                </button>
            </div>
        </div>
    </header>

    <div class="sp-container">
        <nav class="sp-tabs" aria-label="<?php echo esc_attr__('SargaPay settings navigation', 'sargapay'); ?>">
            <button type="button" class="sp-tab-btn" :class="{ 'is-active': tab === 'general' }" @click="setTab('general')">
                <?php echo esc_html__('General', 'sargapay'); ?>
            </button>
            <button type="button" class="sp-tab-btn" :class="{ 'is-active': tab === 'keys' }" @click="setTab('keys')">
                <?php echo esc_html__('Provider & Keys', 'sargapay'); ?>
            </button>
            <button type="button" class="sp-tab-btn" :class="{ 'is-active': tab === 'appearance' }" @click="setTab('appearance')">
                <?php echo esc_html__('Appearance', 'sargapay'); ?>
            </button>
            <button type="button" class="sp-tab-btn" :class="{ 'is-active': tab === 'advanced' }" @click="setTab('advanced')">
                <?php echo esc_html__('Advanced', 'sargapay'); ?>
            </button>
            <button type="button" class="sp-tab-btn" :class="{ 'is-active': tab === 'orders' }" @click="setTab('orders')">
                <?php echo esc_html__('Orders', 'sargapay'); ?>
                <span class="sp-pill sp-pill-neutral" style="margin-left:6px;" x-text="orders.length"></span>
            </button>
        </nav>

        <aside class="sp-pool-banner" aria-label="<?php echo esc_attr__('Sargatxet Cardano Staking Pool', 'sargapay'); ?>">
            <div class="sp-pool-banner-media">
                <img src="<?php echo esc_url(SARGAPAY_URL . 'admin/assets/img/banner.png'); ?>" alt="<?php echo esc_attr__('Sargatxet Cardano Stake Pool', 'sargapay'); ?>" />
            </div>
            <div class="sp-pool-banner-body">
                <span class="sp-pill sp-pill-accent"><?php echo esc_html__('Cardano Stake Pool [SARGA]', 'sargapay'); ?></span>
                <h3 class="sp-pool-banner-title"><?php echo esc_html__('Support open-source SargaPay — Delegate to Sargatxet Pool', 'sargapay'); ?></h3>
                <p class="sp-pool-banner-desc"><?php echo esc_html__('SargaPay is free and open source. Stake your ADA with Sargatxet Pool to earn Cardano rewards while supporting ongoing plugin development.', 'sargapay'); ?></p>
            </div>
            <div class="sp-pool-banner-actions">
                <a class="sp-btn sp-btn-primary" href="https://sargatxet.cloud/" target="_blank" rel="noopener noreferrer">
                    <?php echo esc_html__('Visit Website', 'sargapay'); ?>
                </a>
                <a class="sp-btn sp-btn-secondary" href="https://discord.gg/X6Ruku9q42" target="_blank" rel="noopener noreferrer">
                    <?php echo esc_html__('Join Discord', 'sargapay'); ?>
                </a>
            </div>
        </aside>

        <template x-if="toast">
            <div class="sp-toast" :class="toast.type === 'success' ? 'sp-toast-success' : 'sp-toast-error'" role="status">
                <span x-text="toast.message"></span>
                <button type="button" class="sp-toast-close" @click="toast = null" aria-label="<?php echo esc_attr__('Dismiss', 'sargapay'); ?>">&times;</button>
            </div>
        </template>

        <div x-show="tab === 'general'"><?php require __DIR__ . '/tab-general.php'; ?></div>
        <div x-show="tab === 'keys'"><?php require __DIR__ . '/tab-keys.php'; ?></div>
        <div x-show="tab === 'appearance'"><?php require __DIR__ . '/tab-appearance.php'; ?></div>
        <div x-show="tab === 'advanced'"><?php require __DIR__ . '/tab-advanced.php'; ?></div>
        <div x-show="tab === 'orders'"><?php require __DIR__ . '/tab-orders.php'; ?></div>
    </div>
</div>
