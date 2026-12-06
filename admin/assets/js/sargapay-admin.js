/**
 * SargaPay Admin Alpine.js Controller (Zero Build Step)
 */
window.sargapayAdminApp = function () {
  const cfg = window.sargapayAdminConfig || {}
  const initial = cfg.settings || {}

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
    indigo: {
      ui_theme: "light",
      ui_accent_color: "#635bff",
      ui_bg_color: "#ffffff",
      ui_text_color: "#0a2540",
      ui_border_radius: "8",
    },
    emerald: {
      ui_theme: "light",
      ui_accent_color: "#008060",
      ui_bg_color: "#ffffff",
      ui_text_color: "#202223",
      ui_border_radius: "10",
    },
  }

  function parseHashTab() {
    const hash = (window.location.hash || "").replace(/^#\/?/, "").trim()
    const valid = ["general", "keys", "appearance", "advanced", "orders"]
    return valid.includes(hash) ? hash : "general"
  }

  function boolVal(v, fallback = false) {
    if (v === undefined || v === null || v === "") return fallback
    return v === true || v === "yes" || v === 1 || v === "1"
  }

  function buildFormState(src) {
    return {
      enabled: boolVal(src.enabled, false),
      testmode: boolVal(src.testmode, true),
      lightWallets: boolVal(src.lightWallets, true),
      title: src.title || "Pay with Cardano ADA",
      description:
        src.description || "Pay using Cardano ADA via our payment gateway.",
      confirmations: String(src.confirmations || "10"),
      currency: src.currency || "USD",
      provider: src.provider === "blockfrost" ? "blockfrost" : "koios",
      koios_token: src.koios_token || "",
      koios_test_token: src.koios_test_token || "",
      custom_api_url: src.custom_api_url || "",
      custom_test_api_url: src.custom_test_api_url || "",
      blockfrost_key: src.blockfrost_key || "",
      blockfrost_test_key: src.blockfrost_test_key || "",
      mpk: src.mpk || "",
      markup: String(src.markup ?? "5"),
      time_wait: String(src.time_wait || "24"),
      ui_theme: src.ui_theme || "light",
      ui_accent_color: src.ui_accent_color || "#0052ff",
      ui_bg_color: src.ui_bg_color || "#ffffff",
      ui_text_color: src.ui_text_color || "#0f172a",
      ui_border_radius: String(src.ui_border_radius ?? "12"),
      ui_show_qr: boolVal(src.ui_show_qr, true),
      ui_show_countdown: boolVal(src.ui_show_countdown, true),
      ui_custom_heading:
        src.ui_custom_heading || "Complete your Cardano payment",
      ui_custom_subtitle:
        src.ui_custom_subtitle ||
        "Send the exact ADA amount below or pay instantly with your browser wallet.",
    }
  }

  const initialForm = buildFormState(initial)

  return {
    tab: parseHashTab(),
    form: initialForm,
    savedSnapshot: JSON.stringify(initialForm),
    orders: Array.isArray(initial.orders) ? initial.orders : [],
    addrsCount: initial.addrs_count || { mainnet: 0, testnet: 0 },
    siteUrl: initial.url || "",
    orderSearch: "",
    orderStatusFilter: "all",
    saving: false,
    toast: null,
    locks: {
      mpk: true,
      koios_token: true,
      koios_test_token: true,
      blockfrost_key: true,
      blockfrost_test_key: true,
    },
    testIndex: 0,
    testingKey: false,
    derived: { mainnet: "", testnet: "", error: "" },

    init() {
      window.addEventListener("hashchange", () => {
        this.tab = parseHashTab()
      })
    },

    setTab(name) {
      this.tab = name
      if (window.history && window.history.replaceState) {
        window.history.replaceState(null, "", "#/" + name)
      } else {
        window.location.hash = "#/" + name
      }
    },

    get isDirty() {
      return JSON.stringify(this.form) !== this.savedSnapshot
    },

    get showBlockfrostMigration() {
      if (this.form.provider !== "blockfrost") return false
      const custom = this.form.testmode
        ? this.form.custom_test_api_url
        : this.form.custom_api_url
      return !custom || !custom.trim()
    },

    get previewIsDark() {
      return this.form.ui_theme === "dark"
    },

    get previewBorder() {
      return this.previewIsDark ? "#334155" : "#e2e8f0"
    },

    get previewSurface() {
      return this.previewIsDark ? "#1e293b" : "#f8fafc"
    },

    get previewMuted() {
      return this.previewIsDark ? "#94a3b8" : "#64748b"
    },

    get filteredOrders() {
      const q = this.orderSearch.trim().toLowerCase()
      return this.orders.filter(o => {
        if (
          this.orderStatusFilter !== "all" &&
          String(o.status).toLowerCase() !== this.orderStatusFilter
        ) {
          return false
        }
        if (!q) return true
        return (
          String(o.id).toLowerCase().includes(q) ||
          String(o.addr || "").toLowerCase().includes(q) ||
          String(o.status || "").toLowerCase().includes(q)
        )
      })
    },

    isPresetActive(key) {
      const p = PRESETS[key]
      if (!p) return false
      return (
        this.form.ui_theme === p.ui_theme &&
        this.form.ui_accent_color.toLowerCase() ===
          p.ui_accent_color.toLowerCase() &&
        this.form.ui_bg_color.toLowerCase() === p.ui_bg_color.toLowerCase()
      )
    },

    applyPreset(key) {
      const p = PRESETS[key]
      if (!p) return
      Object.keys(p).forEach(k => {
        this.form[k] = p[k]
      })
    },

    statusPillClass(status) {
      const s = String(status || "").toLowerCase()
      if (s === "completed" || s === "processing") return "sp-pill-success"
      if (s === "on-hold" || s === "pending") return "sp-pill-warn"
      if (s === "cancelled" || s === "failed" || s === "refunded") {
        return "sp-pill-danger"
      }
      return "sp-pill-neutral"
    },

    truncateAddr(addr) {
      if (!addr || addr.length <= 24) return addr || "—"
      return addr.slice(0, 14) + "…" + addr.slice(-10)
    },

    async saveSettings() {
      this.saving = true
      this.toast = null
      try {
        const res = await fetch(`${cfg.rest_url}admin-settings`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-WP-Nonce": cfg.nonce,
          },
          credentials: "same-origin",
          body: JSON.stringify(this.form),
        })
        const data = await res.json()
        if (!res.ok || data.error_msg) {
          this.toast = {
            type: "error",
            message:
              data.error_msg ||
              data.message ||
              "Could not save settings. Please check your inputs.",
          }
        } else {
          this.form = buildFormState(data)
          this.savedSnapshot = JSON.stringify(this.form)
          if (data.addrs_count) this.addrsCount = data.addrs_count
          if (Array.isArray(data.orders)) this.orders = data.orders
          this.toast = {
            type: "success",
            message: cfg.i18n?.saved || "Settings saved successfully.",
          }
        }
      } catch (err) {
        this.toast = {
          type: "error",
          message: err?.message || "Network error while saving settings.",
        }
      } finally {
        this.saving = false
      }
    },

    async testPublicKey() {
      this.derived = { mainnet: "", testnet: "", error: "" }
      if (!this.form.mpk || !this.form.mpk.trim()) {
        this.derived.error = "Please enter a Master Public Key first."
        return
      }
      this.testingKey = true
      try {
        const res = await fetch(`${cfg.rest_url}test-mpk`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-WP-Nonce": cfg.nonce,
          },
          credentials: "same-origin",
          body: JSON.stringify({
            mpk: this.form.mpk.trim(),
            index: Math.max(0, parseInt(this.testIndex, 10) || 0),
          }),
        })
        const data = await res.json()
        if (res.ok && data.ok) {
          this.derived = {
            mainnet: data.mainnet,
            testnet: data.testnet,
            error: "",
          }
        } else {
          this.derived.error =
            data.error || "Invalid Master Public Key format."
        }
      } catch (err) {
        this.derived.error = err?.message || "Unable to verify public key."
      } finally {
        this.testingKey = false
      }
    },
  }
}
