export function downloadCsv(name, columns, rows) {
  // A leading = + - @ would run as a formula in Excel, so plain text is escaped.
  const cell = v => { let s = v == null ? '' : String(v); if (/^[=+\-@\t\r]/.test(s) && !/^-?[\d.]+$/.test(s)) s = "'" + s; return /[",\n]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s }
  const csv = '\ufeff' + [columns.map(c => c.label), ...rows.map(r => columns.map(c => c.csv(r)))].map(l => l.map(cell).join(',')).join('\r\n')
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' })); a.download = name.replace(/[^\w.-]+/g, '-') + '.csv'; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 5000)
}
export function parseCsv(text) {
  const rows = []; let row = [], cur = '', q = false; text = text.replace(/^\ufeff/, '')
  for (let i = 0; i < text.length; i++) {
    const ch = text[i]
    if (q) { if (ch === '"') { if (text[i + 1] === '"') { cur += '"'; i++ } else q = false } else cur += ch }
    else if (ch === '"') q = true
    else if (ch === ',') { row.push(cur); cur = '' }
    else if (ch === '\n' || ch === '\r') { if (ch === '\r' && text[i + 1] === '\n') i++; row.push(cur); if (row.some(c => c.trim())) rows.push(row); row = []; cur = '' }
    else cur += ch
  }
  row.push(cur); if (row.some(c => c.trim())) rows.push(row)
  return rows
}
