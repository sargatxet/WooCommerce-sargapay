/*WordPress*/
import { useContext, useState } from "@wordpress/element"
import { __ } from "@wordpress/i18n"
import apiFetch from "@wordpress/api-fetch"
import {
  TextControl,
  SelectControl,
  Button,
  Icon,
  Tip,
} from "@wordpress/components"
/*Inbuilt Context*/
import { SettingsContext } from "../../../context/SettingsContext.js"

const Keys = () => {
  const { useSettings, useUpdateStateSettings } = useContext(SettingsContext)
  const [payAddresses, setPayAddresses] = useState({
    mainnet: "",
    testnet: "",
    index: 0,
  })
  const [invalidKey, setInvalidKey] = useState(false)
  const [testingKey, setTestingKey] = useState(false)
  const [lock, setLock] = useState({
    mkp: true,
    main_block: true,
    test_block: true,
    koios_main: true,
    koios_test: true,
  })

  const provider =
    useSettings && useSettings["provider"] === "blockfrost"
      ? "blockfrost"
      : "koios"
  const isTestmode =
    useSettings &&
    (useSettings["testmode"] === "yes" ||
      useSettings["testmode"] === true ||
      useSettings["testmode"] == 1)
  const activeCustomUrl = isTestmode
    ? useSettings?.custom_test_api_url || ""
    : useSettings?.custom_api_url || ""

  const generatePaymentAddress = async (index, mpk) => {
    setInvalidKey(false)
    if (!mpk || !mpk.trim()) {
      setInvalidKey(true)
      return
    }
    setTestingKey(true)
    try {
      const res = await apiFetch({
        path: "/sargapay/v1/test-mpk",
        method: "POST",
        data: { mpk: mpk.trim(), index: parseInt(index, 10) || 0 },
      })
      if (res && res.ok) {
        setPayAddresses(prev => ({
          ...prev,
          mainnet: res.mainnet,
          testnet: res.testnet,
        }))
      } else {
        setInvalidKey(true)
      }
    } catch (_err) {
      setInvalidKey(true)
    } finally {
      setTestingKey(false)
    }
  }

  const updateIndex = newVal => {
    if (!isNaN(newVal)) {
      Math.round(newVal) >= 0 &&
        setPayAddresses({ ...payAddresses, index: Math.round(newVal) })
    }
  }

  return (
    <>
      <div className="wp-sargapay-plugin-field-wrap">
        <div className="sp-card-header">
          <h3>{__("Blockchain Provider", "sargapay")}</h3>
          <p className="sp-card-desc">
            {__(
              "Choose how SargaPay verifies Cardano transactions and fetches protocol parameters. Koios works free out of the box with no API key required.",
              "sargapay"
            )}
          </p>
        </div>

        <SelectControl
          label={__("Active Provider", "sargapay")}
          value={provider}
          options={[
            {
              label: __(
                "Koios — Free & Decentralized (Recommended, No Token Required)",
                "sargapay"
              ),
              value: "koios",
            },
            {
              label: __(
                "Blockfrost / Self-Hosted Compatible (Dolos, Yaci Store, Blockfrost RYO)",
                "sargapay"
              ),
              value: "blockfrost",
            },
          ]}
          onChange={newVal => useUpdateStateSettings("provider", newVal)}
        />

        {provider === "blockfrost" && !activeCustomUrl && (
          <div className="sp-migration-banner">
            <div className="sp-migration-banner-body">
              <strong>
                {__("Blockfrost Migration Recommended", "sargapay")}
              </strong>
              <p>
                {__(
                  "Hosted Blockfrost services are shutting down. Migrate to Koios (free, decentralized, zero configuration) or point to a self-hosted Blockfrost-compatible URL (Dolos, Yaci Store, or Blockfrost RYO).",
                  "sargapay"
                )}
              </p>
            </div>
            <Button
              variant="primary"
              onClick={() => useUpdateStateSettings("provider", "koios")}
            >
              {__("Switch to Koios (Free)", "sargapay")}
            </Button>
          </div>
        )}
      </div>

      {provider === "koios" ? (
        <div className="wp-sargapay-plugin-field-wrap">
          <div className="sp-card-header">
            <h3>{__("Koios Configuration (Optional)", "sargapay")}</h3>
            <p className="sp-card-desc">
              {__(
                "Leave all fields blank to use the free public Koios cluster automatically, or add an optional Bearer Token / self-hosted Koios URL.",
                "sargapay"
              )}
            </p>
          </div>

          <div className="sp-lock-row">
            <Icon
              style={{ cursor: "pointer" }}
              onClick={() =>
                setLock({ ...lock, koios_main: !lock.koios_main })
              }
              icon={lock.koios_main ? "lock" : "unlock"}
            />
          </div>
          <TextControl
            label={__("Koios Mainnet Bearer Token (Optional)", "sargapay")}
            placeholder={__(
              "Leave blank for free public tier",
              "sargapay"
            )}
            value={(useSettings && useSettings["koios_token"]) || ""}
            type={lock.koios_main ? "password" : "text"}
            onChange={newVal => useUpdateStateSettings("koios_token", newVal)}
          />

          <div className="sp-lock-row">
            <Icon
              style={{ cursor: "pointer" }}
              onClick={() =>
                setLock({ ...lock, koios_test: !lock.koios_test })
              }
              icon={lock.koios_test ? "lock" : "unlock"}
            />
          </div>
          <TextControl
            label={__("Koios Preview Bearer Token (Optional)", "sargapay")}
            placeholder={__(
              "Leave blank for free public tier",
              "sargapay"
            )}
            value={(useSettings && useSettings["koios_test_token"]) || ""}
            type={lock.koios_test ? "password" : "text"}
            onChange={newVal =>
              useUpdateStateSettings("koios_test_token", newVal)
            }
          />

          <TextControl
            label={__("Custom Mainnet Koios Base URL (Optional)", "sargapay")}
            placeholder="https://api.koios.rest/api/v1"
            value={(useSettings && useSettings["custom_api_url"]) || ""}
            onChange={newVal =>
              useUpdateStateSettings("custom_api_url", newVal)
            }
            help={__(
              "For self-hosted Koios instances. Leave blank to use api.koios.rest.",
              "sargapay"
            )}
          />

          <TextControl
            label={__("Custom Preview Koios Base URL (Optional)", "sargapay")}
            placeholder="https://preview.koios.rest/api/v1"
            value={(useSettings && useSettings["custom_test_api_url"]) || ""}
            onChange={newVal =>
              useUpdateStateSettings("custom_test_api_url", newVal)
            }
          />
          <Tip>
            <a href="https://koios.rest/" rel="nofollow" target="_blank">
              Koios Decentralized Cardano API
            </a>
          </Tip>
        </div>
      ) : (
        <div className="wp-sargapay-plugin-field-wrap">
          <div className="sp-card-header">
            <h3>
              {__("Blockfrost / Self-Hosted Compatible Settings", "sargapay")}
            </h3>
            <p className="sp-card-desc">
              {__(
                "Provide a self-hosted Base URL (Dolos, Yaci Store, or Blockfrost RYO) or a Blockfrost project_id.",
                "sargapay"
              )}
            </p>
          </div>

          <TextControl
            label={__("Custom Mainnet API Base URL (Self-Hosted)", "sargapay")}
            placeholder="https://cardano-api.yourdomain.com/api/v0"
            value={(useSettings && useSettings["custom_api_url"]) || ""}
            onChange={newVal =>
              useUpdateStateSettings("custom_api_url", newVal)
            }
            help={__(
              "Optional. Works with Dolos, Yaci Store, or blockfrost-backend-ryo (API key optional when set).",
              "sargapay"
            )}
          />

          <TextControl
            label={__("Custom Preview API Base URL (Self-Hosted)", "sargapay")}
            placeholder="https://preview-api.yourdomain.com/api/v0"
            value={(useSettings && useSettings["custom_test_api_url"]) || ""}
            onChange={newVal =>
              useUpdateStateSettings("custom_test_api_url", newVal)
            }
          />

          <div className="sp-lock-row">
            <Icon
              style={{ cursor: "pointer" }}
              onClick={() =>
                setLock({ ...lock, main_block: !lock.main_block })
              }
              icon={lock.main_block ? "lock" : "unlock"}
            />
          </div>
          <TextControl
            label={__("Blockfrost Mainnet Key", "sargapay")}
            placeholder={__("Blockfrost Key", "sargapay")}
            value={(useSettings && useSettings["blockfrost_key"]) || ""}
            type={lock.main_block ? "password" : "text"}
            onChange={newVal =>
              useUpdateStateSettings("blockfrost_key", newVal)
            }
            help={__("Optional if using an unauthenticated self-hosted URL.", "sargapay")}
          />

          <div className="sp-lock-row">
            <Icon
              style={{ cursor: "pointer" }}
              onClick={() =>
                setLock({ ...lock, test_block: !lock.test_block })
              }
              icon={lock.test_block ? "lock" : "unlock"}
            />
          </div>
          <TextControl
            label={__("Blockfrost Preview Key", "sargapay")}
            placeholder={__("Blockfrost Preview Key", "sargapay")}
            value={(useSettings && useSettings["blockfrost_test_key"]) || ""}
            type={lock.test_block ? "password" : "text"}
            onChange={newVal =>
              useUpdateStateSettings("blockfrost_test_key", newVal)
            }
          />
        </div>
      )}

      <div className="wp-sargapay-plugin-field-wrap">
        <div className="sp-card-header">
          <h3>{__("Account Master Public Key (xpub)", "sargapay")}</h3>
          <p className="sp-card-desc">
            {__(
              "Addresses are derived automatically on your server in pure PHP. Your xpub never leaves WordPress.",
              "sargapay"
            )}
          </p>
        </div>
        <div className="sp-lock-row">
          <Icon
            style={{ cursor: "pointer" }}
            onClick={() => setLock({ ...lock, mkp: !lock.mkp })}
            icon={lock.mkp ? "lock" : "unlock"}
          />
        </div>
        <TextControl
          label={__("Public Master Key", "sargapay")}
          help={__(
            "Accepts CIP-1852 xpub, acct_xvk (bech32), or 128-character hex format.",
            "sargapay"
          )}
          type={lock.mkp ? "password" : "text"}
          placeholder={__("Public Master Key", "sargapay")}
          value={(useSettings && useSettings["mpk"]) || ""}
          onChange={newVal => {
            useUpdateStateSettings("mpk", newVal)
            setInvalidKey(false)
          }}
        />
        <div className="wp-sargapay-plugin-testmpk">
          <TextControl
            className="wp-sargapay-plugin-input-number"
            label={__("Select Index", "sargapay")}
            placeholder={__("Select Index", "sargapay")}
            value={payAddresses.index}
            type="number"
            onChange={newVal => updateIndex(newVal)}
            min="0"
            step="1"
          />
          <Button
            variant="secondary"
            onClick={() =>
              generatePaymentAddress(payAddresses.index, useSettings["mpk"])
            }
          >
            {__("Test Public Key", "sargapay")}
          </Button>
        </div>
        {invalidKey ? (
          <div className="sp-key-error">
            <p className="wp-sargapay-plugin-addrs">
              {__("Invalid Public Key", "sargapay")}
            </p>
          </div>
        ) : (
          (payAddresses.mainnet || payAddresses.testnet) && (
            <div className="sp-derived-preview">
              {payAddresses.mainnet && (
                <p className="wp-sargapay-plugin-addrs">
                  <strong>Mainnet: </strong>
                  <code>{payAddresses.mainnet}</code>
                </p>
              )}
              {payAddresses.testnet && (
                <p className="wp-sargapay-plugin-addrs">
                  <strong>Preview: </strong>
                  <code>{payAddresses.testnet}</code>
                </p>
              )}
            </div>
          )
        )}
      </div>
    </>
  )
}

export default Keys
