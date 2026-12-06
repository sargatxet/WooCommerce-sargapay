<?php
if (!defined('WPINC')) {
    die;
}
?>
<div class="sp-stack">
    <section class="sp-card">
        <div class="sp-card-head">
            <h2 class="sp-card-title"><?php echo esc_html__('Blockchain Provider', 'sargapay'); ?></h2>
            <p class="sp-card-desc"><?php echo esc_html__('Select how SargaPay verifies payments and fetches protocol parameters. Koios works free out of the box with no API key required.', 'sargapay'); ?></p>
        </div>

        <div class="sp-field">
            <label class="sp-label" for="sp-provider"><?php echo esc_html__('Active Provider', 'sargapay'); ?></label>
            <select id="sp-provider" class="sp-select" x-model="form.provider">
                <option value="koios"><?php echo esc_html__('Koios — Free & Decentralized (Recommended, No Token Required)', 'sargapay'); ?></option>
                <option value="blockfrost"><?php echo esc_html__('Blockfrost / Self-Hosted Compatible (Dolos, Yaci Store, Blockfrost RYO)', 'sargapay'); ?></option>
            </select>
        </div>

        <div class="sp-alert-warn" x-show="showBlockfrostMigration" x-transition>
            <div>
                <strong><?php echo esc_html__('Blockfrost Migration Recommended', 'sargapay'); ?></strong>
                <p><?php echo esc_html__('Hosted Blockfrost services are winding down. Switch to Koios (free, decentralized, zero configuration) or configure a self-hosted Blockfrost-compatible URL (Dolos, Yaci Store, or Blockfrost RYO).', 'sargapay'); ?></p>
            </div>
            <button type="button" class="sp-btn sp-btn-primary" @click="form.provider = 'koios'">
                <?php echo esc_html__('Switch to Koios (Free)', 'sargapay'); ?>
            </button>
        </div>
    </section>

    <section class="sp-card" x-show="form.provider === 'koios'">
        <div class="sp-card-head">
            <h2 class="sp-card-title"><?php echo esc_html__('Koios Configuration (Optional)', 'sargapay'); ?></h2>
            <p class="sp-card-desc"><?php echo esc_html__('Leave all fields blank to use the free public Koios cluster automatically, or add an optional Bearer Token or self-hosted Koios URL.', 'sargapay'); ?></p>
        </div>

        <div class="sp-grid-2">
            <div class="sp-field">
                <label class="sp-label" for="sp-koios-token">
                    <span><?php echo esc_html__('Mainnet Bearer Token (Optional)', 'sargapay'); ?></span>
                    <button type="button" class="sp-btn sp-btn-secondary sp-btn-sm" @click="locks.koios_token = !locks.koios_token" x-text="locks.koios_token ? '<?php echo esc_js(__('Show', 'sargapay')); ?>' : '<?php echo esc_js(__('Hide', 'sargapay')); ?>'"></button>
                </label>
                <input id="sp-koios-token" :type="locks.koios_token ? 'password' : 'text'" class="sp-input" x-model="form.koios_token" placeholder="<?php echo esc_attr__('Leave blank for free public tier', 'sargapay'); ?>" />
            </div>

            <div class="sp-field">
                <label class="sp-label" for="sp-koios-test-token">
                    <span><?php echo esc_html__('Preview Bearer Token (Optional)', 'sargapay'); ?></span>
                    <button type="button" class="sp-btn sp-btn-secondary sp-btn-sm" @click="locks.koios_test_token = !locks.koios_test_token" x-text="locks.koios_test_token ? '<?php echo esc_js(__('Show', 'sargapay')); ?>' : '<?php echo esc_js(__('Hide', 'sargapay')); ?>'"></button>
                </label>
                <input id="sp-koios-test-token" :type="locks.koios_test_token ? 'password' : 'text'" class="sp-input" x-model="form.koios_test_token" placeholder="<?php echo esc_attr__('Leave blank for free public tier', 'sargapay'); ?>" />
            </div>

            <div class="sp-field">
                <label class="sp-label" for="sp-koios-url"><?php echo esc_html__('Custom Mainnet Koios URL (Optional)', 'sargapay'); ?></label>
                <input id="sp-koios-url" type="url" class="sp-input" x-model="form.custom_api_url" placeholder="https://api.koios.rest/api/v1" />
                <p class="sp-help"><?php echo esc_html__('For self-hosted Koios nodes. Leave blank for api.koios.rest.', 'sargapay'); ?></p>
            </div>

            <div class="sp-field">
                <label class="sp-label" for="sp-koios-test-url"><?php echo esc_html__('Custom Preview Koios URL (Optional)', 'sargapay'); ?></label>
                <input id="sp-koios-test-url" type="url" class="sp-input" x-model="form.custom_test_api_url" placeholder="https://preview.koios.rest/api/v1" />
            </div>
        </div>
    </section>

    <section class="sp-card" x-show="form.provider === 'blockfrost'">
        <div class="sp-card-head">
            <h2 class="sp-card-title"><?php echo esc_html__('Blockfrost / Self-Hosted Compatible Settings', 'sargapay'); ?></h2>
            <p class="sp-card-desc"><?php echo esc_html__('Point to your self-hosted Dolos, Yaci Store, or blockfrost-backend-ryo URL (API key optional), or enter a Blockfrost project_id.', 'sargapay'); ?></p>
        </div>

        <div class="sp-grid-2">
            <div class="sp-field">
                <label class="sp-label" for="sp-bf-url"><?php echo esc_html__('Custom Mainnet Base URL (Self-Hosted)', 'sargapay'); ?></label>
                <input id="sp-bf-url" type="url" class="sp-input" x-model="form.custom_api_url" placeholder="https://cardano-api.yourdomain.com/api/v0" />
            </div>

            <div class="sp-field">
                <label class="sp-label" for="sp-bf-test-url"><?php echo esc_html__('Custom Preview Base URL (Self-Hosted)', 'sargapay'); ?></label>
                <input id="sp-bf-test-url" type="url" class="sp-input" x-model="form.custom_test_api_url" placeholder="https://preview-api.yourdomain.com/api/v0" />
            </div>

            <div class="sp-field">
                <label class="sp-label" for="sp-bf-key">
                    <span><?php echo esc_html__('Mainnet API Key', 'sargapay'); ?></span>
                    <button type="button" class="sp-btn sp-btn-secondary sp-btn-sm" @click="locks.blockfrost_key = !locks.blockfrost_key" x-text="locks.blockfrost_key ? '<?php echo esc_js(__('Show', 'sargapay')); ?>' : '<?php echo esc_js(__('Hide', 'sargapay')); ?>'"></button>
                </label>
                <input id="sp-bf-key" :type="locks.blockfrost_key ? 'password' : 'text'" class="sp-input" x-model="form.blockfrost_key" placeholder="mainnet..." />
            </div>

            <div class="sp-field">
                <label class="sp-label" for="sp-bf-test-key">
                    <span><?php echo esc_html__('Preview API Key', 'sargapay'); ?></span>
                    <button type="button" class="sp-btn sp-btn-secondary sp-btn-sm" @click="locks.blockfrost_test_key = !locks.blockfrost_test_key" x-text="locks.blockfrost_test_key ? '<?php echo esc_js(__('Show', 'sargapay')); ?>' : '<?php echo esc_js(__('Hide', 'sargapay')); ?>'"></button>
                </label>
                <input id="sp-bf-test-key" :type="locks.blockfrost_test_key ? 'password' : 'text'" class="sp-input" x-model="form.blockfrost_test_key" placeholder="preview..." />
            </div>
        </div>
    </section>

    <section class="sp-card">
        <div class="sp-card-head">
            <h2 class="sp-card-title"><?php echo esc_html__('Account Master Public Key (xpub)', 'sargapay'); ?></h2>
            <p class="sp-card-desc"><?php echo esc_html__('Unique payment addresses are derived automatically on your server in pure PHP. Your xpub never leaves WordPress.', 'sargapay'); ?></p>
        </div>

        <div class="sp-stack">
            <div class="sp-field">
                <label class="sp-label" for="sp-mpk">
                    <span><?php echo esc_html__('Master Public Key', 'sargapay'); ?></span>
                    <button type="button" class="sp-btn sp-btn-secondary sp-btn-sm" @click="locks.mpk = !locks.mpk" x-text="locks.mpk ? '<?php echo esc_js(__('Show', 'sargapay')); ?>' : '<?php echo esc_js(__('Hide', 'sargapay')); ?>'"></button>
                </label>
                <input id="sp-mpk" :type="locks.mpk ? 'password' : 'text'" class="sp-input" x-model="form.mpk" placeholder="<?php echo esc_attr__('xpub..., acct_xvk..., or 128-character hex', 'sargapay'); ?>" />
                <p class="sp-help"><?php echo esc_html__('Accepts CIP-1852 xpub, acct_xvk (Bech32), or 128-character hex format.', 'sargapay'); ?></p>
            </div>

            <div class="sp-input-group" style="max-width: 340px;">
                <input type="number" min="0" step="1" class="sp-input" x-model="testIndex" aria-label="<?php echo esc_attr__('Derivation index', 'sargapay'); ?>" />
                <button type="button" class="sp-btn sp-btn-secondary" :disabled="testingKey" @click="testPublicKey()">
                    <span x-show="!testingKey"><?php echo esc_html__('Test Public Key', 'sargapay'); ?></span>
                    <span x-show="testingKey"><?php echo esc_html__('Deriving…', 'sargapay'); ?></span>
                </button>
            </div>

            <template x-if="derived.error">
                <div class="sp-toast sp-toast-error" style="margin-bottom:0;" x-text="derived.error"></div>
            </template>

            <template x-if="derived.mainnet || derived.testnet">
                <div class="sp-code-box">
                    <div class="sp-code-row"><strong>Mainnet: </strong><code x-text="derived.mainnet"></code></div>
                    <div class="sp-code-row"><strong>Preview: </strong><code x-text="derived.testnet"></code></div>
                </div>
            </template>
        </div>
    </section>
</div>
