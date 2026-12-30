import { qtyText } from '@/lib'

export const codeOf = p => p.barcode || p.sku

export const stockOptions = rows => rows.filter(p => p.track_stock).map(p => ({ id: p.id, label: p.name, sub: `${qtyText(p.qty) || 0} in stock` }))

export const TABS = [
  ['open', 'Open'],
  ['done', 'Finished'],
  ['cancelled', 'Cancelled'],
  ['all', 'All']
]
export const lacks = w => w.lines.filter(l => l.qty > l.stock)
