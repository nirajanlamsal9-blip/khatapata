import { addDays, showDate, todayAd } from '@/lib'
import { DOCS } from '@/lib/papers.js'

export const WAY = {
  cash: 'Cash',
  fonepay: 'Fonepay QR',
  esewa: 'eSewa',
  khalti: 'Khalti',
  card: 'Card',
  bank: 'Bank transfer',
  cheque: 'Cheque',
  credit: 'On credit',
  mixed: 'Split'
}

export const logoOf = c => c.logo && `/api/c/${c.id}/logo?v=${c.logo}`

export const titleOf = (p, company, o) => (p.type !== 'invoice' ? DOCS[p.type].one : company.vat_registered ? 'Tax invoice' : o.heading)

export const datesOf = o => x => (o.dates === 'both' ? `${showDate(x, 'BS')} BS (${showDate(x, 'AD')} AD)` : `${showDate(x, o.dates)} ${o.dates}`)

/** A made-up invoice for the previews */
export const SAMPLE = {
  type: 'invoice',
  status: 'approved',
  number: 'INV-SAMPLE',
  date: todayAd(),
  due_date: addDays(todayAd(), 30),
  created_at: Date.now(),
  print_count: 0,
  reference: 'PO-118',
  notes: 'Deliver before Friday',
  inclusive: 0,
  created_by_name: 'Sample user',
  contact: { name: 'Sample Kirana Pasal', address: 'Baneshwor, Kathmandu', phone: '9800000000', pan: '600000000' },
  lines: [
    {
      id: 1,
      description: 'Basmati rice 5 kg',
      sku: 'RICE-5',
      hs_code: '1006.30',
      qty: 2000,
      unit: 'bag',
      rate: 85000,
      disc_bp: 0,
      tax: 'V13',
      entered: 170000
    },
    { id: 2, description: 'Mustard oil 1 L', sku: 'OIL-1', hs_code: '1514.91', qty: 3000, unit: 'btl', rate: 28000, disc_bp: 500, tax: 'V13', entered: 79800 }
  ],
  subtotal: 249800,
  discount: 9800,
  exempt: 0,
  zero: 0,
  taxable: 240000,
  vat: 31200,
  total: 271200
}

export const PLAIN = { ...SAMPLE, taxable: 0, vat: 0, exempt: 240000, total: 240000 }

export const sampleOf = c => (c.vat_registered ? SAMPLE : PLAIN)
export const PAID = p => ({
  pays: [{ method: 'cash', amount: p.total }],
  tendered: Math.ceil(p.total / 50000) * 50000,
  change_due: Math.ceil(p.total / 50000) * 50000 - p.total,
  due: 0
})
