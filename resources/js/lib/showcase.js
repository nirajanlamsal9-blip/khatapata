export const BARS = [
  ['Shr', 42, 30],
  ['Bha', 55, 44],
  ['Ash', 38, 35],
  ['Kar', 71, 40],
  ['Man', 64, 52],
  ['Pou', 80, 46]
]

export const PRODUCTS = [
  {
    id: 'accounting',
    icon: 'books',
    name: 'Accounting',
    line: 'Every bill writes its own ledger entry, and both sides always match.',
    points: ['Double-entry ledger', 'Journal vouchers', 'Chart of accounts', 'Opening balances', 'Trial balance, income statement and balance sheet']
  },
  {
    id: 'inventory',
    icon: 'stock',
    name: 'Inventory',
    line: 'Know what is on the shelf, what it cost you, and when to buy again.',
    points: [
      'Stock count that never goes below zero',
      'Real cost of every sale',
      'Several warehouses and transfers',
      'Variant items by size or colour',
      'Low-stock warnings'
    ]
  },
  {
    id: 'invoicing',
    icon: 'sales',
    name: 'Invoicing',
    line: 'From quotation to paid invoice without typing anything twice.',
    points: [
      'Quotations, orders and invoices',
      '13% VAT worked out for you',
      'Credit notes tied to the original bill',
      'Part payments and customer balances',
      'Print or save as PDF, with both dates'
    ]
  },
  {
    id: 'banking',
    icon: 'bank',
    name: 'Banking',
    line: 'Banks, cash counters, wallets and cheques in one place.',
    points: [
      'Commercial and development banks of Nepal',
      'Cheque register with post-dated cheques',
      'Matching with your bank statement',
      'Transfers between accounts',
      'Bounced cheques put the debt back'
    ]
  },
  {
    id: 'documents',
    icon: 'file',
    name: 'Documents',
    line: 'The scanned bill stays with the entry it belongs to.',
    points: [
      'PDF and photo attachments',
      'Drafts that wait for your approval',
      'Roles for sales staff, accountants and viewers',
      'A log of who did what',
      'Search across bills, items and people'
    ]
  },
  {
    id: 'reporting',
    icon: 'reports',
    name: 'Reporting',
    line: 'The answers you need for the tax office, the bank and yourself.',
    points: [
      'VAT summary, sales and purchase registers',
      'TDS report, Annex 5 and Annex 13',
      'Receivables and payables, with ageing',
      'Profit by item and month by month',
      'Export to Excel, Google Sheets or PDF'
    ]
  }
]

export const fromHash = () => {
  const m = location.hash.match(/^#product-(\w+)$/)
  return m && PRODUCTS.some(p => p.id === m[1]) ? m[1] : null
}
