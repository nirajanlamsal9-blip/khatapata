import { money, qtyText, showTime } from '@/lib'

/** The words of one cell. d: how to write a date, from useDate(). */
export function cellText({ key, type, text }, row, d) {
  if (text) return text(row)
  const v = row[key]
  if (type === 'money' || type === 'qty') return v ? (type === 'money' ? money : qtyText)(v) : v === 0 ? '–' : ''
  if (type === 'date') return d(v)
  if (type === 'time') return v ? `${d(new Date(v + 345 * 6e4).toISOString().slice(0, 10))} ${showTime(v)}` : ''
  if (type === 'pct') return v == null ? '' : v.toFixed(1) + '%'
  return v ?? ''
}
