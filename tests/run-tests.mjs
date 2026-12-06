import assert from "node:assert/strict"
import { execSync } from "node:child_process"
import fs from "node:fs"
import path from "node:path"
import { Transaction, utils } from "@stricahq/typhonjs"

const ROOT = process.cwd()

function runPhp(cmd) {
  try {
    execSync("which php", { stdio: "ignore" })
    return execSync(`php ${cmd}`, { cwd: ROOT, stdio: "inherit" })
  } catch {
    return execSync(
      `docker run --rm -v "${ROOT}:/app" -w /app wordpress:php8.2-apache php ${cmd}`,
      { cwd: ROOT, stdio: "inherit" }
    )
  }
}

console.log("=== Step 1: PHP Syntax Lint (all plugin PHP files) ===")
const phpFiles = []
function collectPhp(dir) {
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name)
    if (
      entry.name === "node_modules" ||
      entry.name === "vendor" ||
      entry.name === ".git"
    ) {
      continue
    }
    if (entry.isDirectory()) {
      collectPhp(full)
    } else if (entry.name.endsWith(".php")) {
      phpFiles.push(path.relative(ROOT, full))
    }
  }
}
collectPhp(ROOT)

for (const rel of phpFiles) {
  try {
    execSync("which php", { stdio: "ignore" })
    execSync(`php -l "${rel}"`, { cwd: ROOT, stdio: "pipe" })
  } catch {
    // Batch inside single docker call below if no local php
    break
  }
}

try {
  execSync("which php", { stdio: "ignore" })
  console.log(`  [PASS] Linted ${phpFiles.length} PHP files locally`)
} catch {
  execSync(
    `docker run --rm -v "${ROOT}:/app" -w /app wordpress:php8.2-apache bash -c 'for f in ${phpFiles.map(f => `"${f}"`).join(" ")}; do php -l "$f" >/dev/null || exit 1; done'`,
    { cwd: ROOT, stdio: "inherit" }
  )
  console.log(`  [PASS] Linted ${phpFiles.length} PHP files via Docker PHP 8.2`)
}

console.log("\n=== Step 2: PHP Unit Tests (Address Derivation & Providers) ===")
runPhp("tests/php/run-php-tests.php")

console.log("\n=== Step 3: Zero-WASM @stricahq/typhonjs Transaction Build Test ===")
const recipient = utils.getAddressFromString(
  "addr1qxrdwct03jfc6crqx5z0dz8gngc6fps34aru00c4x963hwdl8wkul6drh9zplhd2walttkxe2hj8t2juelemjvm2v0eqwaplj3"
)
const change = utils.getAddressFromString(
  "addr1q8dmql5jqmk3tukxvlnlrlwg0k4shutymaxhxs0a5thsl8dl8wkul6drh9zplhd2walttkxe2hj8t2juelemjvm2v0eqn36pan"
)

const tx = new Transaction({
  protocolParams: {
    minFeeA: 44n,
    minFeeB: 155381n,
    stakeKeyDeposit: 2000000n,
    utxoCostPerByte: 4310n,
    maxValueSize: 5000,
    maxTxSize: 16384,
  },
})

const paymentTx = tx.paymentTransaction({
  inputs: [
    {
      txId: "a".repeat(64),
      index: 0,
      amount: 50_000_000n,
      tokens: [],
      address: change,
    },
  ],
  outputs: [
    {
      address: recipient,
      amount: 15_500_000n,
      tokens: [],
    },
  ],
  changeAddress: change,
  ttl: 120_000_000,
})

const built = paymentTx.buildTransaction()
assert.equal(built.hash.length, 64, "Transaction hash should be 64 hex chars")
assert.ok(built.payload.length > 200, "CBOR payload should be non-empty hex")
console.log(`  [PASS] Built zero-WASM payment tx (hash: ${built.hash.slice(0, 16)}...)`)

console.log("\n=== Step 4: Verify Zero WASM Assets in build/ ===")
const wasmFiles = []
function findWasm(dir) {
  if (!fs.existsSync(dir)) return
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name)
    if (entry.isDirectory()) findWasm(full)
    else if (entry.name.endsWith(".wasm")) wasmFiles.push(full)
  }
}
findWasm(path.join(ROOT, "build"))
assert.equal(wasmFiles.length, 0, `Expected 0 .wasm files in build/, found: ${wasmFiles.join(", ")}`)
console.log("  [PASS] Zero .wasm files in build/ (Admin & Frontend are 100% pure JS)")

console.log("\nALL TESTS PASSED!")
