/*WordPress*/
import { useContext } from "@wordpress/element"
import { __ } from "@wordpress/i18n"
import {
  TextControl,
  SelectControl,
  ToggleControl,
  RangeControl,
  Button,
} from "@wordpress/components"

/*Inbuilt Context*/
import { SettingsContext } from "../../../context/SettingsContext.js"

const PRESETS = {
  light: {
    ui_theme: "light",
    ui_accent_color: "#0052ff",
    ui_bg_color: "#ffffff",
    ui_text_color: "#0f172a",
    ui_border_radius: "12",
  },
  dark: {
    ui_theme: "dark",
    ui_accent_color: "#3b82f6",
    ui_bg_color: "#0f172a",
    ui_text_color: "#f8fafc",
    ui_border_radius: "12",
  },
  stripe: {
    ui_theme: "light",
    ui_accent_color: "#635bff",
    ui_bg_color: "#ffffff",
    ui_text_color: "#0a2540",
    ui_border_radius: "8",
  },
  shopify: {
    ui_theme: "light",
    ui_accent_color: "#008060",
    ui_bg_color: "#ffffff",
    ui_text_color: "#202223",
    ui_border_radius: "10",
  },
}

const Appearance = () => {
  const { useSettings, useUpdateStateSettings } = useContext(SettingsContext)

  const theme = useSettings?.ui_theme || "light"
  const accent = useSettings?.ui_accent_color || "#0052ff"
  const bg = useSettings?.ui_bg_color || "#ffffff"
  const text = useSettings?.ui_text_color || "#0f172a"
  const radius = parseInt(useSettings?.ui_border_radius ?? "12", 10)
  const showQr = useSettings?.ui_show_qr !== "no"
  const showCountdown = useSettings?.ui_show_countdown !== "no"
  const heading =
    useSettings?.ui_custom_heading ||
    __("Complete your Cardano payment", "sargapay")
  const subtitle =
    useSettings?.ui_custom_subtitle ||
    __(
      "Send the exact ADA amount below or pay instantly with your browser wallet.",
      "sargapay"
    )

  const applyPreset = presetKey => {
    const preset = PRESETS[presetKey]
    if (!preset) return
    Object.entries(preset).forEach(([k, v]) => useUpdateStateSettings(k, v))
  }

  const isDark = theme === "dark"
  const previewMuted = isDark ? "#94a3b8" : "#64748b"
  const previewSurface = isDark ? "#1e293b" : "#f8fafc"
  const previewBorder = isDark ? "#334155" : "#e2e8f0"

  return (
    <div className="sp-appearance-layout">
      <div className="sp-appearance-controls">
        <div className="wp-sargapay-plugin-field-wrap">
          <div className="sp-card-header">
            <h3>{__("Theme Presets", "sargapay")}</h3>
            <p className="sp-card-desc">
              {__(
                "Quickly match your store's look and feel with one click.",
                "sargapay"
              )}
            </p>
          </div>
          <div className="sp-preset-row">
            <Button variant="secondary" onClick={() => applyPreset("light")}>
              {__("Clean Light", "sargapay")}
            </Button>
            <Button variant="secondary" onClick={() => applyPreset("dark")}>
              {__("Midnight Dark", "sargapay")}
            </Button>
            <Button variant="secondary" onClick={() => applyPreset("stripe")}>
              {__("Indigo (Stripe)", "sargapay")}
            </Button>
            <Button variant="secondary" onClick={() => applyPreset("shopify")}>
              {__("Emerald (Shopify)", "sargapay")}
            </Button>
          </div>
        </div>

        <div className="wp-sargapay-plugin-field-wrap">
          <div className="sp-card-header">
            <h3>{__("Colors & Geometry", "sargapay")}</h3>
          </div>
          <SelectControl
            label={__("Color Mode", "sargapay")}
            value={theme}
            options={[
              { label: __("Light", "sargapay"), value: "light" },
              { label: __("Dark", "sargapay"), value: "dark" },
              { label: __("Auto (Match Browser)", "sargapay"), value: "auto" },
            ]}
            onChange={val => useUpdateStateSettings("ui_theme", val)}
          />

          <div className="sp-color-grid">
            <label className="sp-color-field">
              <span>{__("Accent Color", "sargapay")}</span>
              <div className="sp-color-input-row">
                <input
                  type="color"
                  value={accent}
                  onChange={e =>
                    useUpdateStateSettings("ui_accent_color", e.target.value)
                  }
                />
                <code>{accent}</code>
              </div>
            </label>

            <label className="sp-color-field">
              <span>{__("Card Background", "sargapay")}</span>
              <div className="sp-color-input-row">
                <input
                  type="color"
                  value={bg}
                  onChange={e =>
                    useUpdateStateSettings("ui_bg_color", e.target.value)
                  }
                />
                <code>{bg}</code>
              </div>
            </label>

            <label className="sp-color-field">
              <span>{__("Primary Text", "sargapay")}</span>
              <div className="sp-color-input-row">
                <input
                  type="color"
                  value={text}
                  onChange={e =>
                    useUpdateStateSettings("ui_text_color", e.target.value)
                  }
                />
                <code>{text}</code>
              </div>
            </label>
          </div>

          <RangeControl
            label={__("Corner Radius (px)", "sargapay")}
            value={Number.isNaN(radius) ? 12 : radius}
            onChange={val =>
              useUpdateStateSettings("ui_border_radius", String(val))
            }
            min={0}
            max={24}
          />
        </div>

        <div className="wp-sargapay-plugin-field-wrap">
          <div className="sp-card-header">
            <h3>{__("Content & Visibility", "sargapay")}</h3>
          </div>
          <TextControl
            label={__("Payment Card Heading", "sargapay")}
            value={heading}
            onChange={val => useUpdateStateSettings("ui_custom_heading", val)}
          />
          <TextControl
            label={__("Payment Card Subtitle", "sargapay")}
            value={subtitle}
            onChange={val => useUpdateStateSettings("ui_custom_subtitle", val)}
          />
          <ToggleControl
            label={__("Show QR Code", "sargapay")}
            checked={showQr}
            onChange={checked =>
              useUpdateStateSettings("ui_show_qr", checked ? "yes" : "no")
            }
          />
          <ToggleControl
            label={__("Show Payment Window Countdown", "sargapay")}
            checked={showCountdown}
            onChange={checked =>
              useUpdateStateSettings(
                "ui_show_countdown",
                checked ? "yes" : "no"
              )
            }
          />
        </div>
      </div>

      <div className="sp-appearance-preview-col">
        <div className="sp-preview-sticky">
          <div className="sp-preview-label">
            {__("Live Storefront Preview", "sargapay")}
          </div>
          <div
            className="sp-live-card"
            style={{
              backgroundColor: bg,
              color: text,
              borderRadius: `${radius}px`,
              border: `1px solid ${previewBorder}`,
            }}
          >
            <div className="sp-live-card-top">
              <span
                className="sp-live-badge"
                style={{
                  backgroundColor: `${accent}1a`,
                  color: accent,
                }}
              >
                ₳ Cardano ADA
              </span>
              <span style={{ color: previewMuted, fontSize: "12px" }}>
                #1042
              </span>
            </div>
            <h4 className="sp-live-heading" style={{ color: text }}>
              {heading}
            </h4>
            <p className="sp-live-sub" style={{ color: previewMuted }}>
              {subtitle}
            </p>

            <div
              className="sp-live-amount-box"
              style={{
                backgroundColor: previewSurface,
                border: `1px solid ${previewBorder}`,
                borderRadius: `${Math.max(4, radius - 4)}px`,
              }}
            >
              <div>
                <div style={{ fontSize: "11px", color: previewMuted }}>
                  {__("Amount Due", "sargapay")}
                </div>
                <div style={{ fontSize: "20px", fontWeight: 700 }}>
                  42.500000 ₳
                </div>
              </div>
              <span
                className="sp-live-copy-pill"
                style={{
                  backgroundColor: accent,
                  color: "#ffffff",
                  borderRadius: `${Math.max(4, radius - 4)}px`,
                }}
              >
                {__("Copy", "sargapay")}
              </span>
            </div>

            {showQr && (
              <div
                className="sp-live-qr"
                style={{
                  backgroundColor: "#ffffff",
                  border: `1px solid ${previewBorder}`,
                  borderRadius: `${Math.max(4, radius - 4)}px`,
                }}
              >
                <div className="sp-live-qr-box" />
              </div>
            )}

            <div className="sp-live-wallets">
              <div
                className="sp-live-wallet-btn"
                style={{
                  border: `1px solid ${previewBorder}`,
                  backgroundColor: previewSurface,
                  color: text,
                  borderRadius: `${Math.max(4, radius - 4)}px`,
                }}
              >
                Lace
              </div>
              <div
                className="sp-live-wallet-btn"
                style={{
                  border: `1px solid ${previewBorder}`,
                  backgroundColor: previewSurface,
                  color: text,
                  borderRadius: `${Math.max(4, radius - 4)}px`,
                }}
              >
                Eternl
              </div>
              <div
                className="sp-live-wallet-btn"
                style={{
                  border: `1px solid ${previewBorder}`,
                  backgroundColor: previewSurface,
                  color: text,
                  borderRadius: `${Math.max(4, radius - 4)}px`,
                }}
              >
                Vespr
              </div>
            </div>

            {showCountdown && (
              <div
                className="sp-live-footer"
                style={{
                  color: previewMuted,
                  borderTop: `1px solid ${previewBorder}`,
                }}
              >
                {__("Payment window: 24 hours remaining", "sargapay")}
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  )
}

export default Appearance
