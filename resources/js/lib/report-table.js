import { money, qtyText } from '@/lib'

export const NUM = ['money', 'qty', 'num', 'pct']
export const isNum = c => NUM.includes(c.type)

export const TONE = { Approved: 'ok', Cancelled: 'bad', Low: 'warn', OK: 'ok', Look: 'warn' }

export const SOLID = ['number', 'own', 'bill', 'ref', 'pan', 'sku', 'phone', 'code', 'customs', 'kind', 'user', 'approved']
export const ROOMY = ['name', 'contact', 'account', 'item', 'narration', 'particulars', 'detail', 'finding', 'meaning', 'bank']

export const PLAIN = '(Blank)'

export const valueOf = v => (v == null || v === '' ? PLAIN : String(v))

/** Keeps the rows that pass every filter, and adds the totals up again when some are left out. */
export function narrow(data, filters, find, hideZero) {
  const on = Object.entries(filters).filter(([, v]) => v.length),
    t = find.trim().toLowerCase(),
    cols = data.columns
  const keep = r => on.every(([k, v]) => v.includes(valueOf(r[k])))
  const seen = r =>
    !t ||
    [...cols, ...(data.filterColumns ?? [])].some(c => {
      const v = r[c.key]
      return v != null && (isNum(c) ? (c.type === 'money' ? money(v) : c.type === 'qty' ? qtyText(v) : String(v)) : String(v)).toLowerCase().includes(t)
    })
  if ((!on.length && !t && !hideZero) || data.structured) return { rows: data.rows, totals: data.totals, partial: false }
  let rows
  if (data.entries) {
    const ok = new Set(data.rows.filter(r => (r._kind === 'entry' || !r._kind) && keep(r) && seen(r)).map(r => r._g))
    rows = data.rows.filter(r => ok.has(r._g))
  } else rows = data.rows.filter(r => keep(r) && seen(r) && !(hideZero && data.zero && !r[data.zero]))
  const count = data.entries ? rows.filter(r => !r._kind) : rows
  // a running balance cannot be added up, so those reports drop the total while rows are hidden
  const totals =
    data.totals && !data.running
      ? Object.fromEntries(Object.keys(data.totals).map(k => [k, count.reduce((s, r) => s + (r[k] || 0), 0)]))
      : data.running
        ? null
        : undefined
  return { rows, totals, partial: rows.length !== data.rows.length }
}

export const compare = c => (a, b) => {
  const x = a[c.key],
    y = b[c.key]
  if (x == null || x === '') return y == null || y === '' ? 0 : 1
  if (y == null || y === '') return -1
  return typeof x === 'number' && typeof y === 'number' ? x - y : String(x).localeCompare(String(y), 'en', { numeric: true })
}
