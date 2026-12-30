import { money, qtyText, showDate, showTime } from '@/lib'

export const files = () => import('@/shared/export-file.js')

const when = (v, mode) => (v ? `${showDate(new Date(v + 345 * 6e4).toISOString().slice(0, 10), mode)} ${showTime(v)}` : '')

/** One cell: `s` is what people read, `n` the number a spreadsheet can add up. */
export function cellOf(c, r, mode, forPaper) {
  const v = c.value ? c.value(r) : r[c.key],
    br = (n, f) => (forPaper ? (!n ? '–' : n < 0 ? `(${f(-n)})` : f(n)) : f(n).replace('−', '-'))
  if (['money', 'qty', 'pct'].includes(c.type))
    return typeof v !== 'number'
      ? { s: '' }
      : c.type === 'money'
        ? { n: v / 100, s: br(v, money) }
        : c.type === 'qty'
          ? { n: v / 1000, s: br(v, qtyText) }
          : { n: Math.round(v * 100) / 100, s: br(v, x => x.toFixed(1) + '%') }
  if (c.type === 'date') return { s: showDate(v, mode) }
  if (c.type === 'time') return { s: when(v, mode) }
  if (c.type === 'num' && typeof v === 'number') return { n: v, s: v.toLocaleString('en-IN') }
  if (c.text && !c.value) return { s: String(c.text(r)) }
  return { s: v == null ? '' : String(v) }
}

export const tableOf = (columns, rows, mode, forPaper) => ({
  cols: columns.map(c => ({ label: c.label, type: c.type })),
  rows: rows.map(r => ({ kind: r._kind || '', cells: r._across !== undefined ? [{ s: r._across }] : columns.map(c => cellOf(c, r, mode, forPaper)) }))
})

/** Nepali and other letters that a PDF's own font lacks are drawn by the browser and placed as sharp one-bit pictures. */
const EM = 128
let pen

export function ink(text, bold, onlyWidth) {
  pen ??= document.createElement('canvas').getContext('2d', { willReadFrequently: true })
  const font = `${bold ? 600 : 400} ${EM}px "Source Sans 3 Variable", "Noto Sans Devanagari", "Kohinoor Devanagari", "Nirmala UI", Mangal, sans-serif`
  pen.font = font
  const width = pen.measureText(text).width / EM
  if (onlyWidth) return { width }
  const w = Math.min(8000, Math.ceil(width * EM) + 8),
    h = EM * 1.5,
    row = Math.ceil(w / 8),
    bits = new Uint8Array(row * h)
  pen.canvas.width = w
  pen.canvas.height = h
  pen.font = font
  pen.fillText(text, 0, h - 0.45 * EM)
  const d = pen.getImageData(0, 0, w, h).data
  for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) if (d[(y * w + x) * 4 + 3] > 110) bits[y * row + (x >> 3)] |= 128 >> (x & 7)
  return { width, w, h, bits }
}

export function save(data, name, type) {
  const a = document.createElement('a')
  a.href = URL.createObjectURL(new Blob([data], { type }))
  a.download = name
  a.click()
  setTimeout(() => URL.revokeObjectURL(a.href), 30000)
}

export async function copy(text) {
  if (navigator.clipboard && isSecureContext) return navigator.clipboard.writeText(text)
  const t = document.createElement('textarea')
  t.value = text
  ;(document.querySelector('dialog[open]') ?? document.body).append(t)
  t.select()
  const ok = document.execCommand('copy')
  t.remove()
  if (!ok) throw new Error('Your browser did not allow copying')
}
