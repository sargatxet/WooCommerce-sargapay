/*
    SargaPay. Cardano gateway plug-in for Woocommerce.
    Zero-WASM CIP-30 Browser Wallet Integration powered by @stricahq/typhonjs.
*/
import { Transaction, utils } from "@stricahq/typhonjs"
import { decode as cborDecode } from "@stricahq/cbors"

const KNOWN_WALLET_ORDER = [
  "lace",
  "eternl",
  "vespr",
  "typhon",
  "yoroi",
  "flint",
  "begin",
  "nami",
  "nufi",
  "gerowallet",
  "tokeo",
]

function getConfig() {
  return (
    window.sargapayWalletsConfig || {
      rest_url: "/wp-json/sargapay/v1/",
      nonce: "",
      network: 1,
      i18n: {
        noWallet:
          "No Cardano wallet extensions detected. Install Lace, Eternl, Vespr, Typhon, or Yoroi — or send manually using the address above.",
        unknownError: "Something went wrong while building the transaction.",
        paid: "Payment Submitted!",
        wrongNetwork:
          "Wrong network selected in your wallet. Please switch to the required Cardano network and try again.",
        copied: "Copied!",
        building: "Building transaction...",
        signing: "Waiting for wallet signature...",
        submitting: "Submitting transaction...",
        viewExplorer: "View on Explorer",
        payWith: "Pay with",
      },
    }
  )
}

function showStatus(type, htmlContent) {
  const box = document.getElementById("sargapay-tx-status")
  if (!box) return
  box.className = `sp-status-banner sp-status-${type}`
  box.innerHTML = htmlContent
  box.style.display = "flex"
}

function setLoader(visible, text = "") {
  const loader = document.getElementById("loader-container")
  if (!loader) return
  const label = loader.querySelector(".loader-p")
  if (label && text) label.textContent = text
  loader.style.display = visible ? "flex" : "none"
}

/**
 * Decode a CIP-30 CBOR hex UTxO ([txInput, txOutput]) into a TyphonJS Input object.
 */
function decodeCip30Utxo(utxoHex) {
  const decoded = cborDecode(utils.fromHex(utxoHex)).value
  const [txIn, txOut] = decoded
  const txId = utils.toHex(txIn[0])
  const index = Number(txIn[1])

  let rawAddrBytes
  let valueObj

  if (txOut instanceof Map) {
    // Babbage / Post-Alonzo map format: { 0: address, 1: value, ... }
    rawAddrBytes = txOut.get(0)
    valueObj = txOut.get(1)
  } else {
    // Shelley / Mary / Alonzo array format: [address, value, ...]
    rawAddrBytes = txOut[0]
    valueObj = txOut[1]
  }

  const address = utils.getAddressFromHex(utils.toHex(rawAddrBytes))
  let lovelace = 0n
  const tokens = []

  if (Array.isArray(valueObj)) {
    lovelace = BigInt(valueObj[0])
    const multiAsset = valueObj[1]
    if (multiAsset instanceof Map) {
      for (const [policyBytes, assetMap] of multiAsset.entries()) {
        const policyId = utils.toHex(policyBytes)
        if (assetMap instanceof Map) {
          for (const [assetNameBytes, qty] of assetMap.entries()) {
            tokens.push({
              policyId,
              assetName: utils.toHex(assetNameBytes),
              amount: BigInt(qty),
            })
          }
        }
      }
    }
  } else {
    lovelace = BigInt(valueObj)
  }

  return {
    txId,
    index,
    amount: lovelace,
    tokens,
    address,
  }
}

/**
 * Extract VKey witnesses from a CIP-30 signTx() CBOR hex witness set.
 */
function decodeWitnessSet(witnessHex) {
  const witnessMap = cborDecode(utils.fromHex(witnessHex)).value
  const vkeys = witnessMap instanceof Map ? witnessMap.get(0) : null
  if (!Array.isArray(vkeys)) return []
  return vkeys.map(([publicKey, signature]) => ({
    publicKey,
    signature,
  }))
}

async function fetchProtocolParams(config) {
  const res = await fetch(`${config.rest_url}tx/params`, {
    method: "GET",
    headers: {
      "X-WP-Nonce": config.nonce,
      Accept: "application/json",
    },
    credentials: "same-origin",
  })
  const data = await res.json()
  if (!res.ok || !data.params) {
    throw new Error(data.error || config.i18n.unknownError)
  }
  return data
}

async function submitViaRestProxy(config, signedCborHex) {
  const res = await fetch(`${config.rest_url}tx/submit`, {
    method: "POST",
    headers: {
      "X-WP-Nonce": config.nonce,
      "Content-Type": "application/json",
      Accept: "application/json",
    },
    credentials: "same-origin",
    body: JSON.stringify({ cbor: signedCborHex }),
  })
  const data = await res.json()
  if (!res.ok || !data.tx_hash) {
    throw new Error(data.error || config.i18n.unknownError)
  }
  return data.tx_hash
}

async function payWithExtension(walletKey) {
  const config = getConfig()
  const addrEl = document.getElementById("pay_add_p_field_tk_plugin")
  const amountEl = document.getElementById("pay_amount_span_field_tk_plugin")

  if (!addrEl || !amountEl) return

  const paymentAddressStr = addrEl.textContent.trim()
  const adaFloat = parseFloat(amountEl.textContent.trim())
  if (!paymentAddressStr || Number.isNaN(adaFloat) || adaFloat <= 0) {
    showStatus("error", config.i18n.unknownError)
    return
  }

  const lovelace = BigInt(Math.round(adaFloat * 1_000_000))

  try {
    if (!window.cardano || !window.cardano[walletKey]) {
      showStatus("error", config.i18n.noWallet)
      return
    }

    setLoader(true, config.i18n.building)
    const api = await window.cardano[walletKey].enable()

    // Verify wallet network matches store network (1 = Mainnet, 0 = Testnet/Preview)
    const walletNetworkId = await api.getNetworkId()
    if (Number(walletNetworkId) !== Number(config.network)) {
      setLoader(false)
      showStatus("error", config.i18n.wrongNetwork)
      return
    }

    const [{ params, current_slot }, rawUtxos, changeAddrHex] =
      await Promise.all([
        fetchProtocolParams(config),
        api.getUtxos(),
        api.getChangeAddress(),
      ])

    if (!Array.isArray(rawUtxos) || rawUtxos.length === 0) {
      throw new Error("No spendable UTxOs found in your wallet.")
    }

    const inputs = rawUtxos.map(decodeCip30Utxo)
    const changeAddress = utils.getAddressFromHex(changeAddrHex)
    const recipientAddress = utils.getAddressFromString(paymentAddressStr)

    const tx = new Transaction({
      protocolParams: {
        minFeeA: BigInt(params.minFeeA ?? 44),
        minFeeB: BigInt(params.minFeeB ?? 155381),
        stakeKeyDeposit: BigInt(params.stakeKeyDeposit ?? 2000000),
        utxoCostPerByte: BigInt(
          params.coinsPerUtxoByte ?? params.lovelacePerUtxoWord ?? 4310
        ),
        maxValueSize: Number(params.maxValueSize ?? 5000),
        maxTxSize: Number(params.maxTxSize ?? 16384),
      },
    })

    const paymentTx = tx.paymentTransaction({
      inputs,
      outputs: [
        {
          address: recipientAddress,
          amount: lovelace,
          tokens: [],
        },
      ],
      changeAddress,
      ttl: Number(current_slot) + 3600,
    })

    const unsignedBuilt = paymentTx.buildTransaction()

    setLoader(true, config.i18n.signing)
    const witnessCborHex = await api.signTx(unsignedBuilt.payload, false)
    const witnesses = decodeWitnessSet(witnessCborHex)
    witnesses.forEach(w => paymentTx.addWitness(w))

    const signedBuilt = paymentTx.buildTransaction()

    setLoader(true, config.i18n.submitting)
    let txHash
    try {
      txHash = await api.submitTx(signedBuilt.payload)
    } catch (_walletSubmitErr) {
      // Fallback to WordPress REST proxy (Koios / Blockfrost / self-hosted)
      txHash = await submitViaRestProxy(config, signedBuilt.payload)
    }

    setLoader(false)

    const explorerBase =
      Number(config.network) === 1
        ? "https://cexplorer.io/tx/"
        : "https://preview.cexplorer.io/tx/"
    const safeHash = String(txHash).replace(/[^a-fA-F0-9]/g, "")

    showStatus(
      "success",
      `<div><strong>${config.i18n.paid}</strong><div class="sp-tx-hash-row"><code>${safeHash}</code> <a href="${explorerBase}${safeHash}" target="_blank" rel="noopener noreferrer">${config.i18n.viewExplorer} →</a></div></div>`
    )
  } catch (err) {
    setLoader(false)
    const msg =
      (err && (err.info || err.message)) ||
      (typeof err === "string" ? err : config.i18n.unknownError)
    showStatus("error", String(msg))
  }
}

/**
 * Discover all installed CIP-30 wallet extensions on window.cardano.
 */
function discoverCip30Wallets() {
  if (!window.cardano || typeof window.cardano !== "object") {
    return []
  }

  const discovered = []
  const seenNames = new Set()

  Object.keys(window.cardano).forEach(key => {
    const provider = window.cardano[key]
    if (
      provider &&
      typeof provider === "object" &&
      typeof provider.enable === "function" &&
      typeof provider.name === "string" &&
      provider.name.trim() !== ""
    ) {
      const normalized = provider.name.trim().toLowerCase()
      if (seenNames.has(normalized)) return
      seenNames.add(normalized)
      discovered.push({
        key,
        name: provider.name.trim(),
        icon: typeof provider.icon === "string" ? provider.icon : "",
      })
    }
  })

  discovered.sort((a, b) => {
    const ia = KNOWN_WALLET_ORDER.indexOf(a.key.toLowerCase())
    const ib = KNOWN_WALLET_ORDER.indexOf(b.key.toLowerCase())
    const ra = ia === -1 ? 999 : ia
    const rb = ib === -1 ? 999 : ib
    return ra - rb || a.name.localeCompare(b.name)
  })

  return discovered
}

function renderWalletButtons() {
  const container = document.querySelector(".hot_wallets_container")
  if (!container) return

  const config = getConfig()
  const wallets = discoverCip30Wallets()
  container.innerHTML = ""

  if (wallets.length === 0) {
    const emptyNote = document.createElement("p")
    emptyNote.className = "sp-wallets-empty"
    emptyNote.textContent = config.i18n.noWallet
    container.appendChild(emptyNote)
    return
  }

  wallets.forEach(w => {
    const btn = document.createElement("button")
    btn.type = "button"
    btn.className = "sp-wallet-btn"
    btn.setAttribute("data-wallet", w.key)

    if (w.icon) {
      const img = document.createElement("img")
      img.src = w.icon
      img.alt = ""
      img.className = "sp-wallet-icon"
      btn.appendChild(img)
    }

    const label = document.createElement("span")
    label.textContent = w.name
    btn.appendChild(label)

    btn.addEventListener("click", () => payWithExtension(w.key))
    container.appendChild(btn)
  })
}

async function copyTextToClipboard(text, btn) {
  const config = getConfig()
  let copied = false
  try {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      await navigator.clipboard.writeText(text)
      copied = true
    }
  } catch (_clipErr) {
    copied = false
  }

  if (!copied) {
    try {
      const ta = document.createElement("textarea")
      ta.value = text
      ta.style.position = "fixed"
      ta.style.opacity = "0"
      document.body.appendChild(ta)
      ta.select()
      document.execCommand("copy")
      document.body.removeChild(ta)
      copied = true
    } catch (_fallbackErr) {
      copied = false
    }
  }

  if (copied) {
    const original = btn.dataset.originalLabel || btn.textContent
    btn.dataset.originalLabel = original
    btn.textContent = config.i18n.copied
    btn.classList.add("sp-copied")
    setTimeout(() => {
      btn.textContent = original
      btn.classList.remove("sp-copied")
    }, 1800)
  }
}

function initCopyButtons() {
  const addrBtn = document.getElementById("pay_add_button_field_tk_plugin")
  const addrText = document.getElementById("pay_add_p_field_tk_plugin")
  if (addrBtn && addrText) {
    addrBtn.addEventListener("click", () =>
      copyTextToClipboard(addrText.textContent.trim(), addrBtn)
    )
  }

  const amtBtn = document.getElementById("pay_amount_button_field_tk_plugin")
  const amtText = document.getElementById("pay_amount_span_field_tk_plugin")
  if (amtBtn && amtText) {
    amtBtn.addEventListener("click", () =>
      copyTextToClipboard(amtText.textContent.trim(), amtBtn)
    )
  }
}

function initOrderStatusPolling() {
  const card = document.querySelector(".sargapay-payment-card[data-order-id][data-order-key]")
  if (!card) return

  const orderId = card.getAttribute("data-order-id")
  const orderKey = card.getAttribute("data-order-key")
  const restUrl = card.getAttribute("data-status-url")
  if (!orderId || !orderKey || !restUrl) return

  let timer = null
  const poll = async () => {
    try {
      const url = `${restUrl}${restUrl.includes("?") ? "&" : "?"}key=${encodeURIComponent(orderKey)}`
      const res = await fetch(url, { credentials: "same-origin" })
      if (!res.ok) return
      const data = await res.json()

      if (data.payment_status === "paid" || data.wc_status === "processing" || data.wc_status === "completed") {
        const explorerBase = data.is_testnet
          ? "https://preview.cardanoscan.io/transaction/"
          : "https://cardanoscan.io/transaction/"
        const safeHash = String(data.tx_hash || "").replace(/[^a-fA-F0-9]/g, "")
        const txLink = safeHash
          ? `<div class="sp-tx-hash-row"><code>${safeHash}</code> <a href="${explorerBase}${safeHash}" target="_blank" rel="noopener noreferrer">View on Explorer →</a></div>`
          : ""
        showStatus("success", `<div><strong>Payment confirmed! Thank you for your order.</strong>${txLink}</div>`)
        if (timer) clearInterval(timer)
      } else if (data.payment_status === "validation" && data.confirmations > 0) {
        showStatus(
          "info",
          `Payment detected on-chain (${data.confirmations}/${data.required_confirmations} confirmations)...`
        )
      } else if (data.received_ada > 0 && data.expected_ada > 0 && data.received_ada < data.expected_ada) {
        const remaining = Math.max(0, data.expected_ada - data.received_ada).toFixed(6)
        showStatus(
          "info",
          `Partial payment received (${data.received_ada} / ${data.expected_ada} ADA). Please send the remaining ${remaining} ADA.`
        )
      } else if (data.payment_status === "cancelled" || data.wc_status === "cancelled") {
        showStatus("error", "This order payment window has expired.")
        if (timer) clearInterval(timer)
      }
    } catch (_e) {
      // Ignore transient network errors and retry on next interval
    }
  }

  poll()
  timer = setInterval(poll, 20000)
}

function init() {
  initCopyButtons()
  renderWalletButtons()
  // Some CIP-30 wallet extensions inject window.cardano slightly after DOMContentLoaded
  setTimeout(renderWalletButtons, 600)
  initOrderStatusPolling()
}

if (document.readyState !== "loading") {
  init()
} else {
  document.addEventListener("DOMContentLoaded", init)
}
