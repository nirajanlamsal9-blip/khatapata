// Turns one table into an Excel workbook, a PDF or text for Google Sheets. Works in the browser and in Node, without packages.
//
// table = { org, title, sub, cols: [{ label, type }], rows: [{ kind, cells }] }
// cell  = { s: 'text as shown', n: number or undefined }    kind = '' | 'group' | 'strong' | 'total' | 'entry'
// A group or entry row has one cell that runs across the page.
const NUMERIC = ['money', 'qty', 'num', 'pct'], bytes = s => new TextEncoder().encode(s), clean = s => String(s ?? '').replace(/[\u0000-\u0008\u000b\u000c\u000e-\u001f\ufffe\uffff]|[\ud800-\udbff](?![\udc00-\udfff])|(?<![\ud800-\udbff])[\udc00-\udfff]/g, '')
export const isNumeric = c => NUMERIC.includes(c.type)
const join = parts => { const out = new Uint8Array(parts.reduce((s, p) => s + p.length, 0)); let at = 0; for (const p of parts) { out.set(p, at); at += p.length } return out }
const squeeze = async (data, how) => new Uint8Array(await new Response(new Blob([data]).stream().pipeThrough(new CompressionStream(how))).arrayBuffer())

// ---------- Google Sheets: tab-separated text for pasting
export function toTabs(t) {
  // A leading ' keeps a value as text, so = + - @ never start a formula and 0042 keeps its zeros.
  const text = s => { const v = clean(s).replace(/[\t\r\n]+/g, ' '); return /^[=+\-@']/.test(v) || /^0\d/.test(v) ? "'" + v : v }
  const cell = (c, col) => (typeof c?.n === 'number' ? String(col.type === 'pct' ? c.n + '%' : c.n) : text(c?.s))
  return [[t.org], [t.title], ...(t.sub ? [[t.sub]] : []), [], t.cols.map(c => c.label)].map(r => r.map(text).join('\t')).concat(t.rows.map(r => r.cells.map((c, i) => cell(c, t.cols[i])).join('\t'))).join('\n')
}

// ---------- zip
const CRC = Array.from({ length: 256 }, (_, n) => { for (let k = 0; k < 8; k++) n = n & 1 ? 0xedb88320 ^ (n >>> 1) : n >>> 1; return n >>> 0 })
const crc = d => { let c = 0xffffffff; for (const b of d) c = CRC[(c ^ b) & 255] ^ (c >>> 8); return (c ^ 0xffffffff) >>> 0 }
async function zip(files) {
  const out = [], list = []; let at = 0
  for (const [name, text] of files) {
    const n = bytes(name), d = bytes(text), z = await squeeze(d, 'deflate-raw'), h = new DataView(new ArrayBuffer(26))
    ;[[0, 20], [2, 0x800], [4, 8], [6, 0], [8, 33]].forEach(([o, v]) => h.setUint16(o, v, true)); h.setUint32(10, crc(d), true); h.setUint32(14, z.length, true); h.setUint32(18, d.length, true); h.setUint16(22, n.length, true)
    const head = new Uint8Array(h.buffer), tail = new DataView(new ArrayBuffer(14)); tail.setUint32(10, at, true)
    out.push(bytes('PK\x03\x04'), head, n, z); list.push(bytes('PK\x01\x02'), new Uint8Array([20, 0]), head, new Uint8Array(tail.buffer), n); at += 30 + n.length + z.length
  }
  const dir = join(list), e = new DataView(new ArrayBuffer(18)); e.setUint16(4, files.length, true); e.setUint16(6, files.length, true); e.setUint32(8, dir.length, true); e.setUint32(12, at, true)
  return join([...out, dir, bytes('PK\x05\x06'), new Uint8Array(e.buffer)])
}

// ---------- Excel
const xml = s => clean(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
const colName = i => (i > 25 ? colName(Math.floor(i / 26) - 1) : '') + String.fromCharCode(65 + (i % 26))
const FORMATS = [0, 0, 164, 165, 166], FMT = { money: 2, qty: 3, pct: 4 } // text, plain number, money, quantity, percent
const LOOKS = [[0, 0, 0], [1, 0, 0], [1, 2, 1], [3, 2, 0], [1, 0, 2]], LOOK = { '': 0, strong: 1, head: 2, group: 3, entry: 3, total: 4 } // [font, fill, border]
export async function toExcel(t) {
  const HEAD = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>\n', NS = 'http://schemas.openxmlformats.org/', wide = t.cols.map(c => c.label.length + 3)
  const text = (ref, s, style) => (s === '' || s == null ? `<c r="${ref}" s="${style}"/>` : `<c r="${ref}" s="${style}" t="inlineStr"><is><t xml:space="preserve">${xml(s)}</t></is></c>`)
  const top = [[t.org, 25], [t.title, 1 * 5], ...(t.sub ? [[t.sub, 26]] : []), null], h = top.length + 1, last = h + t.rows.length, end = colName(t.cols.length - 1)
  const lines = top.map((r, i) => (r ? `<row r="${i + 1}">${text('A' + (i + 1), r[0], r[1])}</row>` : ''))
  lines.push(`<row r="${h}" ht="20" customHeight="1">${t.cols.map((c, i) => text(colName(i) + h, c.label, LOOK.head * 5 + (isNumeric(c) ? 1 : 0))).join('')}</row>`)
  t.rows.forEach((r, j) => {
    const n = h + 1 + j, look = LOOK[r.kind || ''] * 5
    lines.push(`<row r="${n}">${t.cols.map((c, i) => { const x = r.cells[i], ref = colName(i) + n; if (x?.s && r.kind !== 'entry' && r.kind !== 'group') wide[i] = Math.max(wide[i], x.s.length + 2); return typeof x?.n === 'number' ? `<c r="${ref}" s="${look + (FMT[c.type] ?? 1)}"><v>${c.type === 'pct' ? x.n / 100 : x.n}</v></c>` : text(ref, x?.s, look + (isNumeric(c) ? 1 : 0)) }).join('')}</row>`)
  })
  const sheet = `${HEAD}<worksheet xmlns="${NS}spreadsheetml/2006/main"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><sheetViews><sheetView showGridLines="0" workbookViewId="0"><pane ySplit="${h}" topLeftCell="A${h + 1}" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>${wide.map((w, i) => `<col min="${i + 1}" max="${i + 1}" width="${Math.min(56, Math.max(9, w))}" customWidth="1"/>`).join('')}</cols><sheetData>${lines.join('')}</sheetData>${t.rows.some(r => r.kind && r.kind !== 'total') ? '' : `<autoFilter ref="A${h}:${end}${t.rows.at(-1)?.kind === 'total' ? last - 1 : last}"/>`}<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/><pageSetup paperSize="9" orientation="${t.cols.length > 7 ? 'landscape' : 'portrait'}" fitToHeight="0"/><ignoredErrors><ignoredError sqref="A1:${end}${last}" numberStoredAsText="1"/></ignoredErrors></worksheet>`
  const money = '[&gt;=10000000]##\\,##\\,##\\,##0.00;[&gt;=100000]##\\,##\\,##0.00;#,##0.00', font = (x, size = 11, color = 'FF2A1231') => `<font>${x}<sz val="${size}"/><color rgb="${color}"/><name val="Calibri"/><family val="2"/></font>`, line = (side, s) => `<${side} style="${s}"><color rgb="FF6E2C7A"/></${side}>`
  const xf = (f, fill, b, n, right) => `<xf numFmtId="${n}" fontId="${f}" fillId="${fill}" borderId="${b}" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"${right ? ' applyAlignment="1"><alignment horizontal="right"/></xf>' : '/>'}`
  const styles = `${HEAD}<styleSheet xmlns="${NS}spreadsheetml/2006/main"><numFmts count="3"><numFmt numFmtId="164" formatCode="${money}"/><numFmt numFmtId="165" formatCode="#,##0.###"/><numFmt numFmtId="166" formatCode="0.0%"/></numFmts><fonts count="5">${font('')}${font('<b/>')}${font('<b/>', 15)}${font('<b/>', 11, 'FF6E2C7A')}${font('', 11, 'FF59455F')}</fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF1E7F3"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border><border><left/><right/><top/>${line('bottom', 'medium')}<diagonal/></border><border><left/><right/>${line('top', 'thin')}${line('bottom', 'double')}<diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="27">${LOOKS.flatMap(l => FORMATS.map((n, i) => xf(...l, n, i))).join('')}${xf(2, 0, 0, 0)}${xf(4, 0, 0, 0)}</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>`
  const part = (n, k) => `<Override PartName="/xl/${n}.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.${k}+xml"/>`, rel = (id, k, to) => `<Relationship Id="${id}" Type="${NS}officeDocument/2006/relationships/${k}" Target="${to}"/>`, rels = x => `${HEAD}<Relationships xmlns="${NS}package/2006/relationships">${x}</Relationships>`
  const name = clean(t.title).replace(/[\\/?*[\]:]/g, ' ').replace(/^'+|'+$/g, '').trim().slice(0, 31) || 'Sheet1', titles = `'${name.replace(/'/g, "''")}'!$${h}:$${h}`
  return zip([['[Content_Types].xml', `${HEAD}<Types xmlns="${NS}package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>${part('workbook', 'sheet.main')}${part('worksheets/sheet1', 'worksheet')}${part('styles', 'styles')}</Types>`],
    ['_rels/.rels', rels(rel('rId1', 'officeDocument', 'xl/workbook.xml'))], ['xl/_rels/workbook.xml.rels', rels(rel('rId1', 'worksheet', 'worksheets/sheet1.xml') + rel('rId2', 'styles', 'styles.xml'))],
    ['xl/workbook.xml', `${HEAD}<workbook xmlns="${NS}spreadsheetml/2006/main" xmlns:r="${NS}officeDocument/2006/relationships"><sheets><sheet name="${xml(name)}" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm.Print_Titles" localSheetId="0">${xml(titles)}</definedName></definedNames></workbook>`], ['xl/styles.xml', styles], ['xl/worksheets/sheet1.xml', sheet]])
}

// ---------- PDF. Helvetica is built into every PDF reader; its letter widths, in thousandths of the size:
const WIDTHS = ['278 278 355 556 556 889 667 191 333 333 389 584 278 333 278 278 556 556 556 556 556 556 556 556 556 556 278 278 584 584 584 556 1015 667 667 722 722 667 611 778 722 278 500 667 556 833 722 778 667 778 722 667 611 722 667 944 667 667 611 278 278 278 469 556 333 556 556 500 556 556 278 556 556 222 222 500 222 833 556 556 556 556 333 500 278 556 500 722 500 500 500 334 260 334 584 350 556 350 222 556 333 1000 556 556 333 1000 667 333 1000 350 611 350 350 222 222 333 333 350 556 1000 333 1000 500 333 944 350 500 667 278 333 556 556 556 556 260 556 333 737 370 556 584 333 737 333 400 584 333 333 333 556 537 278 333 333 365 556 834 834 834 611 667 667 667 667 667 667 1000 722 667 667 667 667 278 278 278 278 722 722 778 778 778 778 778 584 778 722 722 722 722 667 667 611 556 556 556 556 556 556 889 500 556 556 556 556 278 278 278 278 556 556 556 556 556 556 556 584 611 556 556 556 556 500 556 500', '278 333 474 556 556 889 722 238 333 333 389 584 278 333 278 278 556 556 556 556 556 556 556 556 556 556 333 333 584 584 584 611 975 722 722 722 722 667 611 778 722 278 556 722 611 833 722 778 667 778 722 667 611 722 667 944 667 667 611 333 278 333 584 556 333 556 611 556 611 556 333 611 611 278 278 556 278 889 611 611 611 611 389 556 333 611 556 778 556 556 500 389 280 389 584 350 556 350 278 556 500 1000 556 556 333 1000 667 333 1000 350 611 350 350 278 278 500 500 350 556 1000 333 1000 556 333 944 350 500 667 278 333 556 556 556 556 280 556 333 737 370 556 584 333 737 333 400 584 333 333 333 611 556 278 333 333 365 556 834 834 834 611 722 722 722 722 722 722 1000 722 667 667 667 667 278 278 278 278 722 722 778 778 778 778 778 584 778 722 722 722 722 667 667 611 556 556 556 556 556 556 889 556 556 556 556 556 278 278 278 278 611 611 611 611 611 611 611 584 611 611 611 611 611 556 611 556'].map(s => s.split(' ').map(Number))
const EXTRA = { '€': 128, '‚': 130, '„': 132, '…': 133, '‘': 145, '’': 146, '“': 147, '”': 148, '•': 149, '–': 150, '—': 151, '™': 153, '−': 45, '\u200b': 32, '\t': 32, '\n': 32 }
const code = ch => { const n = ch.codePointAt(0); return (n >= 32 && n < 127) || (n >= 160 && n < 256) ? n : EXTRA[ch] }, latin = s => { for (const ch of s) if (code(ch) === undefined) return false; return true }
const esc = s => { let o = ''; for (const ch of s) { const n = code(ch) ?? 63; o += n === 40 || n === 41 || n === 92 ? '\\' + String.fromCharCode(n) : String.fromCharCode(n) } return o }, raw = s => Uint8Array.from(s, c => c.charCodeAt(0))

/** ink(text, bold) draws text Helvetica has no letters for, such as Nepali: { width (in ems), w, h, bits }. */
/* The picture is one bit a pixel, 128 pixels to the em and one and a half ems high, with the baseline 0.45 em from its foot. */
export async function toPdf(t, { ink, made = '' } = {}) {
  const pics = new Map(), pic = (s, bold) => { const k = +bold + s; if (!pics.has(k)) pics.set(k, { id: 'I' + pics.size, ...ink(s, bold) }); return pics.get(k) }
  const measure = (s, size, bold) => { s = clean(s); if (ink && !latin(s)) return pic(s, bold).width * size; let n = 0; for (const ch of s) n += WIDTHS[+bold][(code(ch) ?? 63) - 32]; return (n * size) / 1000 }
  const wrap = (s, room, size, bold) => {
    s = clean(s); if (!s || measureQuick(s, size, bold) <= room) return [s]
    const out = []; let line = ''
    for (let word of s.split(/\s+/)) {
      if (line && measureQuick(line + ' ' + word, size, bold) <= room) { line += ' ' + word; continue }
      if (line) out.push(line)
      while (measureQuick(word, size, bold) > room && word.length > 1) { let n = word.length - 1; while (n > 1 && measureQuick(word.slice(0, n), size, bold) > room) n--; out.push(word.slice(0, n)); word = word.slice(n) }
      line = word
    }
    if (line) out.push(line); return out
  }
  // Width without keeping a picture, for trying out line breaks.
  const measureQuick = (s, size, bold) => (ink && !latin(s) ? ink(s, bold, true).width * size : measure(s, size, bold))

  // Fit the columns: upright if it can be, then sideways, then a page drawn larger and printed smaller.
  const PAD = 4, M = 34, bold = r => !!r.kind, plain = t.rows.filter(r => !['group', 'entry'].includes(r.kind)), sample = plain.length > 1500 ? plain.filter((r, i) => r.kind || i % Math.ceil(plain.length / 1500) === 0) : plain
  const need = size => t.cols.map((c, i) => {
    const all = [measureQuick(c.label, size, true), ...sample.map(r => measureQuick(clean(r.cells[i]?.s), size, bold(r)))].reduce((a, b) => Math.max(a, b), 0) + PAD * 2
    const words = Math.max(...c.label.split(/\s+/).map(w => measure(w, size, true))) + PAD * 2, body = sample.reduce((m, r) => Math.max(m, measureQuick(clean(r.cells[i]?.s), size, bold(r))), 0) + PAD * 2, text = !isNumeric(c) && !['date', 'time', 'status'].includes(c.type)
    return { all, min: text ? Math.min(all, Math.max(words, Math.min(body, i === 0 ? 105 : 84))) : Math.max(words, body) }
  })
  let size = 9, W = 595.28, H = 841.89, w
  for (const [s, side] of [[9, 0], [8, 0], [9, 1], [8, 1], [7, 1]]) { size = s; w = need(s); [W, H] = side ? [841.89, 595.28] : [595.28, 841.89]; const least = w.reduce((a, x) => a + x.min, 0); if (least <= W - 2 * M) { w.fits = true; break } }
  const least = w.reduce((a, x) => a + x.min, 0); let zoom = 1
  if (!w.fits) { zoom = (W - 2 * M) / least; W /= zoom; H /= zoom }
  const m = M / zoom, room = W - 2 * m, want = w.reduce((a, x) => a + x.all - x.min, 0), spare = room - least, share = want ? Math.min(1, spare / want) : 0
  let widths = w.map(x => x.min + (x.all - x.min) * share); const left = room - widths.reduce((a, b) => a + b, 0), texts = t.cols.map((c, i) => (isNumeric(c) ? 0 : widths[i])), tsum = texts.reduce((a, b) => a + b, 0)
  if (left > 0) widths = widths.map((x, i) => x + left * (tsum ? texts[i] / tsum : 1 / widths.length))
  const xs = widths.reduce((a, x) => [...a, a.at(-1) + x], [m])

  const pages = []; let out, y
  const put = (s, x, base, sz, b, right, color = '0.16 0.07 0.19') => {
    s = clean(s); if (!s) return
    const wide = measure(s, sz, b); if (right) x -= wide
    if (ink && !latin(s)) { const p = pic(s, b); out.push(`q ${color} rg ${((p.w / 128) * sz).toFixed(2)} 0 0 ${(1.5 * sz).toFixed(2)} ${x.toFixed(2)} ${(base - 0.45 * sz).toFixed(2)} cm /${p.id} Do Q`) } else out.push(`BT ${color} rg /${b ? 'B' : 'R'} ${sz} Tf ${x.toFixed(2)} ${base.toFixed(2)} Td (${esc(s)}) Tj ET`)
  }
  const rule = (yy, thick, color = '0.43 0.17 0.48') => out.push(`${color} RG ${thick} w ${m.toFixed(2)} ${yy.toFixed(2)} m ${(W - m).toFixed(2)} ${yy.toFixed(2)} l S`), LH = size * 1.28, FLOOR = m + 16
  const box = (top, h, color) => out.push(`${color} rg ${m.toFixed(2)} ${(top - h).toFixed(2)} ${room.toFixed(2)} ${h.toFixed(2)} re f`)
  const heads = t.cols.map((c, i) => wrap(c.label, widths[i] - PAD * 2 + 0.01, size, true)), headH = Math.max(...heads.map(h => h.length)) * LH + 7
  const heading = () => { box(y, headH, '0.945 0.906 0.953'); heads.forEach((h, i) => h.forEach((s, j) => put(s, isNumeric(t.cols[i]) ? xs[i + 1] - PAD : xs[i] + PAD, y - size - 3 - j * LH, size, true, isNumeric(t.cols[i])))); y -= headH; rule(y, 1) }
  const page = first => {
    out = []; pages.push(out); y = H - m
    if (first) for (const [s, sz, b, gap] of [[t.org, 14, true, 4], [t.title, 11, true, 3], [t.sub, 9, false, 6]]) for (const l of s ? wrap(s, room, sz, b) : []) { y -= sz; put(l, m, y, sz, b); y -= gap }
    y -= first ? 4 : 0; heading()
  }
  page(true)
  for (const r of t.rows) {
    const across = ['group', 'entry'].includes(r.kind), b = bold(r), cells = across ? [wrap(r.cells[0]?.s, room - PAD * 2, size, true)] : t.cols.map((c, i) => wrap(r.cells[i]?.s, widths[i] - PAD * 2 + 0.01, size, b))
    const h = Math.max(1, ...cells.map(c => c.length)) * LH + 5; if (y - h - (across ? LH * 2 : 0) < FLOOR) page(false)
    if (r.kind === 'total') rule(y, 0.8)
    cells.forEach((c, i) => c.forEach((s, j) => put(s, !across && isNumeric(t.cols[i]) ? xs[i + 1] - PAD : xs[i] + PAD, y - size - 1.5 - j * LH, size, b, !across && isNumeric(t.cols[i]), across ? '0.43 0.17 0.48' : undefined)))
    y -= h; if (r.kind === 'total') rule(y, 1.4); else rule(y, 0.4, '0.86 0.82 0.87')
  }
  pages.forEach((p, i) => { out = p; put(made, m, m - 4, 8 / zoom, false, false, '0.35 0.27 0.37'); put(`Page ${i + 1} of ${pages.length}`, W - m, m - 4, 8 / zoom, false, true, '0.35 0.27 0.37') })

  // Objects: 1 catalog, 2 page list, 3 and 4 fonts, then pictures, then a page and its drawing for each page.
  const obj = [], stream = async (dict, data) => { const z = await squeeze(data, 'deflate'); return [raw(`<< ${dict} /Filter /FlateDecode /Length ${z.length} >>\nstream\n`), z, raw('\nendstream')] }, used = [...pics.values()], P0 = 5 + used.length
  const font = n => [raw(`<< /Type /Font /Subtype /Type1 /BaseFont /${n} /Encoding /WinAnsiEncoding >>`)], scale = zoom === 1 ? '' : `${zoom.toFixed(5)} 0 0 ${zoom.toFixed(5)} 0 0 cm\n`
  obj.push([raw('<< /Type /Catalog /Pages 2 0 R /ViewerPreferences << /DisplayDocTitle true >> >>')], [raw(`<< /Type /Pages /Count ${pages.length} /Kids [${pages.map((_, i) => `${P0 + i * 2} 0 R`).join(' ')}] >>`)], font('Helvetica'), font('Helvetica-Bold'))
  for (const p of used) obj.push(await stream(`/Type /XObject /Subtype /Image /ImageMask true /Width ${p.w} /Height ${p.h} /BitsPerComponent 1 /Decode [1 0]`, p.bits))
  for (const [i, p] of pages.entries()) { obj.push([raw(`<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${(W * zoom).toFixed(2)} ${(H * zoom).toFixed(2)}] /Contents ${P0 + i * 2 + 1} 0 R /Resources << /Font << /R 3 0 R /B 4 0 R >>${used.length ? ` /XObject << ${used.map((x, k) => `/${x.id} ${5 + k} 0 R`).join(' ')} >>` : ''} >> >>`)]); obj.push(await stream('', raw(scale + p.join('\n')))) }
  const utf16 = '<FEFF' + Array.from(clean(`${t.title}, ${t.org}`), c => [...Array(c.length).keys()].map(i => c.charCodeAt(i).toString(16).padStart(4, '0')).join('')).join('') + '>'; obj.push([raw(`<< /Title ${utf16} /Producer (Khatapataapp) >>`)])
  const file = [raw('%PDF-1.4\n%\xe2\xe3\xcf\xd3\n')], where = []; let at = file[0].length
  const add = b => { file.push(b); at += b.length }
  obj.forEach((o, i) => { where.push(at); add(raw(`${i + 1} 0 obj\n`)); o.forEach(add); add(raw('\nendobj\n')) })
  const xref = at; add(raw(`xref\n0 ${obj.length + 1}\n0000000000 65535 f \n${where.map(n => String(n).padStart(10, '0') + ' 00000 n \n').join('')}trailer\n<< /Size ${obj.length + 1} /Root 1 0 R /Info ${obj.length} 0 R >>\nstartxref\n${xref}\n%%EOF`))
  return join(file)
}
