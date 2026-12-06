<?php
if (!defined('WPINC')) {
    die;
}
?>
<div class="sp-appearance-grid">
    <div class="sp-stack">
        <section class="sp-card">
            <div class="sp-card-head">
                <h2 class="sp-card-title"><?php echo esc_html__('Theme Presets', 'sargapay'); ?></h2>
                <p class="sp-card-desc"><?php echo esc_html__('Apply a balanced color and corner-radius preset with one click.', 'sargapay'); ?></p>
            </div>

            <div class="sp-preset-row">
                <button type="button" class="sp-btn sp-btn-secondary" :class="{ 'is-active': isPresetActive('light') }" @click="applyPreset('light')">
                    <?php echo esc_html__('Clean Light', 'sargapay'); ?>
                </button>
                <button type="button" class="sp-btn sp-btn-secondary" :class="{ 'is-active': isPresetActive('dark') }" @click="applyPreset('dark')">
                    <?php echo esc_html__('Midnight Dark', 'sargapay'); ?>
                </button>
                <button type="button" class="sp-btn sp-btn-secondary" :class="{ 'is-active': isPresetActive('indigo') }" @click="applyPreset('indigo')">
                    <?php echo esc_html__('Modern Indigo', 'sargapay'); ?>
                </button>
                <button type="button" class="sp-btn sp-btn-secondary" :class="{ 'is-active': isPresetActive('emerald') }" @click="applyPreset('emerald')">
                    <?php echo esc_html__('Forest Emerald', 'sargapay'); ?>
                </button>
            </div>
        </section>

        <section class="sp-card">
            <div class="sp-card-head">
                <h2 class="sp-card-title"><?php echo esc_html__('Colors & Geometry', 'sargapay'); ?></h2>
                <p class="sp-card-desc"><?php echo esc_html__('Fine-tune your storefront payment card colors and corner rounding.', 'sargapay'); ?></p>
            </div>

            <div class="sp-stack">
                <div class="sp-field">
                    <label class="sp-label" for="sp-ui-theme"><?php echo esc_html__('Color Mode', 'sargapay'); ?></label>
                    <select id="sp-ui-theme" class="sp-select" x-model="form.ui_theme">
                        <option value="light"><?php echo esc_html__('Light', 'sargapay'); ?></option>
                        <option value="dark"><?php echo esc_html__('Dark', 'sargapay'); ?></option>
                        <option value="auto"><?php echo esc_html__('Auto (Match Browser Preference)', 'sargapay'); ?></option>
                    </select>
                </div>

                <div class="sp-color-row">
                    <div class="sp-field">
                        <label class="sp-label" for="sp-color-accent"><?php echo esc_html__('Accent', 'sargapay'); ?></label>
                        <div class="sp-color-picker">
                            <input id="sp-color-accent" type="color" x-model="form.ui_accent_color" />
                            <code x-text="form.ui_accent_color"></code>
                        </div>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="sp-color-bg"><?php echo esc_html__('Background', 'sargapay'); ?></label>
                        <div class="sp-color-picker">
                            <input id="sp-color-bg" type="color" x-model="form.ui_bg_color" />
                            <code x-text="form.ui_bg_color"></code>
                        </div>
                    </div>

                    <div class="sp-field">
                        <label class="sp-label" for="sp-color-text"><?php echo esc_html__('Text', 'sargapay'); ?></label>
                        <div class="sp-color-picker">
                            <input id="sp-color-text" type="color" x-model="form.ui_text_color" />
                            <code x-text="form.ui_text_color"></code>
                        </div>
                    </div>
                </div>

                <div class="sp-field">
                    <label class="sp-label" for="sp-radius">
                        <span><?php echo esc_html__('Corner Radius', 'sargapay'); ?></span>
                        <span class="sp-pill sp-pill-neutral" x-text="form.ui_border_radius + 'px'"></span>
                    </label>
                    <input id="sp-radius" type="range" min="0" max="24" step="1" class="sp-range" x-model="form.ui_border_radius" />
                </div>
            </div>
        </section>

        <section class="sp-card">
            <div class="sp-card-head">
                <h2 class="sp-card-title"><?php echo esc_html__('Content & Visibility', 'sargapay'); ?></h2>
                <p class="sp-card-desc"><?php echo esc_html__('Customize the payment card copy and optional display elements.', 'sargapay'); ?></p>
            </div>

            <div class="sp-stack">
                <div class="sp-field">
                    <label class="sp-label" for="sp-heading"><?php echo esc_html__('Payment Card Heading', 'sargapay'); ?></label>
                    <input id="sp-heading" type="text" class="sp-input" x-model="form.ui_custom_heading" />
                </div>

                <div class="sp-field">
                    <label class="sp-label" for="sp-subtitle"><?php echo esc_html__('Payment Card Subtitle', 'sargapay'); ?></label>
                    <input id="sp-subtitle" type="text" class="sp-input" x-model="form.ui_custom_subtitle" />
                </div>

                <div class="sp-toggle-list">
                    <div class="sp-toggle-row">
                        <div>
                            <p class="sp-toggle-title"><?php echo esc_html__('Show QR Code', 'sargapay'); ?></p>
                            <p class="sp-toggle-desc"><?php echo esc_html__('Display a scannable QR code for mobile Cardano wallets.', 'sargapay'); ?></p>
                        </div>
                        <label class="sp-switch">
                            <input type="checkbox" x-model="form.ui_show_qr" />
                            <span class="sp-switch-track"></span>
                        </label>
                    </div>

                    <div class="sp-toggle-row">
                        <div>
                            <p class="sp-toggle-title"><?php echo esc_html__('Show Payment Window Countdown', 'sargapay'); ?></p>
                            <p class="sp-toggle-desc"><?php echo esc_html__('Remind customers how many hours remain before unpaid orders expire.', 'sargapay'); ?></p>
                        </div>
                        <label class="sp-switch">
                            <input type="checkbox" x-model="form.ui_show_countdown" />
                            <span class="sp-switch-track"></span>
                        </label>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <aside class="sp-preview-sticky">
        <div class="sp-preview-eyebrow"><?php echo esc_html__('Live Storefront Preview', 'sargapay'); ?></div>
        <div
            class="sp-preview-card"
            :style="`background-color:${form.ui_bg_color};color:${form.ui_text_color};border-radius:${form.ui_border_radius}px;border:1px solid ${previewBorder};`"
        >
            <div class="sp-preview-top">
                <span
                    class="sp-preview-badge"
                    :style="`background-color:${form.ui_accent_color}1a;color:${form.ui_accent_color};`"
                >₳ Cardano ADA</span>
                <span style="font-size:12px;" :style="`color:${previewMuted}`">#1042</span>
            </div>

            <h3 class="sp-preview-heading" :style="`color:${form.ui_text_color}`" x-text="form.ui_custom_heading"></h3>
            <p class="sp-preview-sub" :style="`color:${previewMuted}`" x-text="form.ui_custom_subtitle"></p>

            <div
                class="sp-preview-amount"
                :style="`background-color:${previewSurface};border:1px solid ${previewBorder};border-radius:${Math.max(4, Number(form.ui_border_radius) - 4)}px;`"
            >
                <div>
                    <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;" :style="`color:${previewMuted}`">
                        <?php echo esc_html__('Amount Due', 'sargapay'); ?>
                    </div>
                    <div style="font-size:20px;font-weight:700;margin-top:2px;">42.500000 ₳</div>
                </div>
                <span
                    class="sp-preview-copy"
                    :style="`background-color:${form.ui_accent_color};border-radius:${Math.max(4, Number(form.ui_border_radius) - 4)}px;`"
                ><?php echo esc_html__('Copy', 'sargapay'); ?></span>
            </div>

            <div
                class="sp-preview-qr"
                x-show="form.ui_show_qr"
                :style="`border:1px solid ${previewBorder};border-radius:${Math.max(4, Number(form.ui_border_radius) - 4)}px;`"
            >
                <div class="sp-preview-qr-dots"></div>
            </div>

            <div class="sp-preview-wallets">
                <div class="sp-preview-wallet" :style="`background-color:${previewSurface};border:1px solid ${previewBorder};color:${form.ui_text_color};border-radius:${Math.max(4, Number(form.ui_border_radius) - 4)}px;`">Lace</div>
                <div class="sp-preview-wallet" :style="`background-color:${previewSurface};border:1px solid ${previewBorder};color:${form.ui_text_color};border-radius:${Math.max(4, Number(form.ui_border_radius) - 4)}px;`">Eternl</div>
                <div class="sp-preview-wallet" :style="`background-color:${previewSurface};border:1px solid ${previewBorder};color:${form.ui_text_color};border-radius:${Math.max(4, Number(form.ui_border_radius) - 4)}px;`">Vespr</div>
            </div>

            <div
                class="sp-preview-footer"
                x-show="form.ui_show_countdown"
                :style="`color:${previewMuted};border-top:1px solid ${previewBorder};`"
            >
                <?php echo esc_html__('Payment window: 24 hours remaining', 'sargapay'); ?>
            </div>
        </div>
    </aside>
</div>
