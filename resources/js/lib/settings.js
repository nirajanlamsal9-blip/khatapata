import { parseDecimal } from '@/lib'

export const HEAD = {
  contacts: ['name', 'kind', 'pan', 'phone', 'email', 'address', 'credit_days', 'credit_limit'],
  products: ['name', 'sku', 'hs_code', 'sale_rate', 'purchase_rate', 'tax', 'track_stock', 'reorder_level', 'barcode']
}

export const SAMPLE = {
  contacts: ['Sample Traders', 'customer', '123456789', '9800000000', '', 'Kathmandu', '30', '100000'],
  products: ['Sample item', 'ITEM-1', '', '250.00', '180.00', 'V13', 'yes', '10', '']
}

export function toRecord(what, head, row) {
  const g = k => (row[head.indexOf(k)] ?? '').trim(),
    num = (k, d) => {
      const n = parseDecimal(g(k), d)
      if (n === null) throw new Error(`"${g(k)}" in ${k} is not a number`)
      return n
    }
  return what === 'contacts'
    ? {
        name: g('name'),
        kind: g('kind').toLowerCase() || 'customer',
        pan: g('pan'),
        phone: g('phone').replace(/^'/, ''),
        email: g('email'),
        address: g('address'),
        credit_days: num('credit_days', 0),
        credit_limit: num('credit_limit', 2)
      }
    : {
        name: g('name'),
        sku: g('sku'),
        hs_code: g('hs_code'),
        sale_rate: num('sale_rate', 2),
        purchase_rate: num('purchase_rate', 2),
        tax: g('tax').toUpperCase() || 'V13',
        track_stock: !/^(no|0|false)$/i.test(g('track_stock')),
        reorder_level: num('reorder_level', 3),
        barcode: g('barcode')
      }
}

export const device = ua =>
  `${/Edg/.test(ua) ? 'Edge' : /Chrome/.test(ua) ? 'Chrome' : /Firefox/.test(ua) ? 'Firefox' : /Safari/.test(ua) ? 'Safari' : 'Browser'} on ${/Android/.test(ua) ? 'Android' : /iPhone|iPad/.test(ua) ? 'iPhone or iPad' : /Mac/.test(ua) ? 'Mac' : /Windows/.test(ua) ? 'Windows' : 'Linux'}`
