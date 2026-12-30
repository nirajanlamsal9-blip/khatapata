// Every amount is an integer number of paisa; every quantity is an integer
// number of thousandths. No floating point touches money.
// The browser uses this file for live totals and the server for the real ones.

import tax from '../../data/tax.json'

/** round-half-up of a*b/c without overflow */
export function mulDiv(a, b, c) {
  const n = BigInt(a) * BigInt(b), d = BigInt(c)
  const neg = n < 0n
  const r = ((neg ? -n : n) * 2n + d) / (d * 2n)
  return Number(neg ? -r : r)
}

/** Split `total` across `weights` so the parts sum exactly to `total`. */
export function allocate(total, weights) {
  const sum = weights.reduce((a, b) => a + b, 0)
  if (!sum) return weights.map(() => 0)
  const parts = weights.map(w => Number((BigInt(total) * BigInt(w)) / BigInt(sum)))
  let left = total - parts.reduce((a, b) => a + b, 0)
  const order = weights.map((w, i) => i).sort((a, b) => weights[b] - weights[a])
  for (let i = 0; left !== 0; i = (i + 1) % order.length) {
    if (!weights[order[i]]) continue
    const s = Math.sign(left); parts[order[i]] += s; left -= s
  }
  return parts
}

/** VAT codes and TDS rates live in resources/data/tax.json, which the server reads too. */
export const TAX_CODES = tax.codes
/** The three choices people see. A rate an older item already uses stays pickable on that item. */
export const taxChoices = current => Object.entries(TAX_CODES).filter(([k, v]) => v.choice || k === current)

export const TDS_RATES = tax.tds_rates

const sum = a => a.reduce((x, y) => x + y, 0)

/**
 * lines: [{qty, rate, disc_bp, tax}]  (qty in thousandths, rate in paisa)
 * discount: whole-document discount in paisa, taken before VAT
 * inclusive: rates already contain VAT
 */
export function calcDoc(lines, { discount = 0, inclusive = false, tds_bp = 0 } = {}) {
  const gross = lines.map(l => mulDiv(l.qty, l.rate, 1000))
  const entered = lines.map((l, i) => gross[i] - mulDiv(gross[i], l.disc_bp || 0, 10000))
  const subtotal = sum(entered)
  const cut = allocate(discount, entered)
  const after = entered.map((e, i) => e - cut[i])
  const net = after.slice(), vat = lines.map(() => 0)
  for (const code of Object.keys(TAX_CODES)) {
    const bp = TAX_CODES[code].bp
    const idx = lines.flatMap((l, i) => (l.tax === code ? [i] : []))
    if (!bp || !idx.length) continue
    const w = idx.map(i => after[i]), base = sum(w)
    const taxable = inclusive ? mulDiv(base, 10000, 10000 + bp) : base
    const v = inclusive ? base - taxable : mulDiv(base, bp, 10000)
    const nets = allocate(taxable, w), vats = allocate(v, w)
    idx.forEach((i, k) => { net[i] = nets[k]; vat[i] = vats[k] })
  }
  const pick = f => sum(net.filter((_, i) => f(lines[i].tax)))
  const taxable = pick(t => TAX_CODES[t].bp > 0)
  const netTotal = sum(net), vatTotal = sum(vat)
  return {
    lines: lines.map((l, i) => ({ ...l, entered: entered[i], net: net[i], vat: vat[i] })),
    subtotal, discount, net: netTotal, taxable,
    exempt: pick(t => t === 'EX'), zero: pick(t => t === 'Z0'),
    vat: vatTotal, tds: mulDiv(netTotal, tds_bp, 10000), total: netTotal + vatTotal
  }
}
