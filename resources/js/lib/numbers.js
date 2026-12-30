// Numbers: paisa and thousandths, never floats
const group = s => { const l = s.slice(-3), r = s.slice(0, -3); return r ? r.replace(/\B(?=(\d\d)+$)/g, ',') + ',' + l : l }
function fixed(n, digits, trim) {
  const neg = n < 0, s = String(Math.abs(Math.round(n))).padStart(digits + 1, '0')
  let f = s.slice(-digits); if (trim) f = f.replace(/0+$/, '')
  return (neg ? '−' : '') + group(s.slice(0, -digits)) + (f ? '.' + f : '')
}
export const money = n => (n == null ? '' : fixed(n, 2))
export const rupees = n => 'Rs ' + money(n)
/** Rs 12.4 L, Rs 1.2 Cr: for tight spaces only */
export const short = n => { const a = Math.abs(n) / 100, s = n < 0 ? '−' : ''; const f = (v, u) => s + (v >= 100 ? Math.round(v) : Math.round(v * 10) / 10) + u; return a >= 1e7 ? f(a / 1e7, ' Cr') : a >= 1e5 ? f(a / 1e5, ' L') : a >= 1e3 ? f(a / 1e3, 'k') : s + Math.round(a) }
export const qtyText = n => (n == null ? '' : fixed(n, 3, true))
/** "1,234.5" -> 123450. Returns null when it is not a number. */
export function parseDecimal(text, digits) {
  const t = String(text).replace(/[,\s]|Rs\.?/gi, '').replace('−', '-')
  if (t === '') return 0
  if (!/^-?\d*\.?\d*$/.test(t) || !/\d/.test(t)) return null
  const neg = t[0] === '-', [i, f = ''] = t.replace('-', '').split('.')
  let n = Number(i || 0) * 10 ** digits + Number(f.slice(0, digits).padEnd(digits, '0'))
  if (Number(f[digits] || 0) >= 5) n++
  return Number.isSafeInteger(n) ? (neg ? -n : n) : null
}
const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'], TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety']
const under100 = n => (n < 20 ? ONES[n] : TENS[Math.floor(n / 10)] + (n % 10 ? '-' + ONES[n % 10].toLowerCase() : ''))
function words(n) {
  if (!n) return ''
  for (const [v, w] of [[1e7, 'Crore'], [1e5, 'Lakh'], [1e3, 'Thousand'], [100, 'Hundred']]) if (n >= v) return `${words(Math.floor(n / v))} ${w}${n % v ? ' ' + words(n % v) : ''}`
  return under100(n)
}
export const inWords = p => { const r = Math.floor(p / 100), x = p % 100; return `${words(r) || 'Zero'} rupees${x ? ' and ' + words(x).toLowerCase() + ' paisa' : ''} only` }
