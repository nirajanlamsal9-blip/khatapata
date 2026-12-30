import { fiscalYear, fiscalYearOf, todayAd } from '@/lib'

export const LIST = [
  [
    'Accounting',
    'books a',
    [
      ['trial-balance', 'Trial balance'],
      ['income-statement', 'Income statement'],
      ['balance-sheet', 'Balance sheet'],
      ['cash-flow', 'Cash flow summary'],
      ['day-book', 'Day book'],
      ['transactions', 'Transaction list'],
      ['journal', 'Journal report'],
      ['gl-summary', 'General ledger summary'],
      ['gl-detail', 'Detail general ledger'],
      ['gl-master', 'GL master report']
    ]
  ],
  [
    'Receivable',
    'in g',
    [
      ['customer-summary', 'Customer receivable summary'],
      ['customer-ageing', 'Customer ageing summary'],
      ['invoice-age', 'Invoice age'],
      ['customer-statement', 'Customer statement'],
      ['receipt-matching', 'Customer payment allocation']
    ]
  ],
  [
    'Payable',
    'out2 o',
    [
      ['supplier-summary', 'Supplier payable summary'],
      ['supplier-ageing', 'Supplier ageing summary'],
      ['bill-age', 'Purchase bill age'],
      ['supplier-statement', 'Supplier statement'],
      ['payment-matching', 'Supplier payment allocation']
    ]
  ],
  [
    'Sales report',
    'sales g',
    [
      ['sales-summary', 'Sales summary by day'],
      ['sales-by-customer', 'Sales by customer'],
      ['sales-by-item', 'Sales by item'],
      ['sales-by-customer-monthly', 'Sales by customer, monthly'],
      ['sales-by-item-monthly', 'Sales by item, monthly'],
      ['sales-master', 'Sales master report']
    ]
  ],
  [
    'Purchase report',
    'purchase o',
    [
      ['purchase-by-supplier', 'Purchase by supplier'],
      ['purchase-by-item', 'Purchase by item'],
      ['purchase-by-supplier-monthly', 'Purchase by supplier, monthly'],
      ['purchase-by-item-monthly', 'Purchase by item, monthly'],
      ['purchase-master', 'Purchase master report']
    ]
  ],
  [
    'Tax report',
    'file v',
    [
      ['vat-summary', 'VAT summary'],
      ['sales-register', 'Sales register'],
      ['sales-return-register', 'Sales return register'],
      ['purchase-register', 'Purchase register'],
      ['purchase-return-register', 'Purchase return register'],
      ['tds', 'TDS report'],
      ['annex-13', 'Annex 13'],
      ['annex-5', 'Annex 5 materialised view']
    ]
  ],
  [
    'Inventory report',
    'stock v',
    [
      ['inventory-position', 'Inventory position'],
      ['inventory-ageing', 'Inventory ageing'],
      ['inventory-movement', 'Inventory movement'],
      ['inventory-ledger', 'Inventory ledger'],
      ['product-profitability', 'Product profitability'],
      ['inventory-master', 'Inventory master report']
    ]
  ],
  [
    'Analytics',
    'reports a',
    [
      ['ratios', 'Ratio analysis'],
      ['net-trading-assets', 'Net trading assets'],
      ['exceptions', 'Exceptions and integrity']
    ]
  ],
  [
    'System',
    'gear o',
    [
      ['activity-log', 'Activity log'],
      ['user-log', 'User log']
    ],
    'admin'
  ]
]

export const NONE = {}

export const same = (a, b) => JSON.stringify(a) === JSON.stringify(b)

export const NEED = { account: 'account_id', customer: 'contact_id', supplier: 'contact_id', product: 'product_id', warehouse: 'warehouse_id' }

/** Fiscal years for the yearly reports. The current one stops today. */
export const years = () => {
  const today = todayAd(),
    now = fiscalYear(today).startYear
  return Array.from({ length: 6 }, (_, i) => fiscalYearOf(now - i)).map(f => ({ ...f, to: f.end < today ? f.end : today }))
}

export const SRC = {
  account: ['accounts', '', 'Account'],
  customer: ['contacts', '&kind=customer', 'Customer'],
  supplier: ['contacts', '&kind=supplier', 'Supplier'],
  product: ['products', '', 'Item'],
  warehouse: ['warehouses', '', 'Warehouse']
}
