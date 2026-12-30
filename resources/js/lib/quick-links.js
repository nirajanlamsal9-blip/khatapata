/** [id, name, path, icon, capability] */
export const GROUPS = [
  [
    'Sales',
    [
      ['invoice', 'New invoice', '/paper/new/invoice', 'sales', 'sales.write'],
      ['pos', 'POS', '/pos', 'wallet', 'pos'],
      ['quotation', 'New quotation', '/paper/new/quotation', 'file', 'sales.write'],
      ['order', 'New sales order', '/paper/new/sales_order', 'list', 'sales.write'],
      ['credit', 'New credit note', '/paper/new/credit_note', 'sales', 'sales.write'],
      ['receive', 'Receive money', '/money/receipt/new', 'in', 'accounting.write'],
      ['customers', 'Customers', '/contacts/customers', 'crm']
    ]
  ],
  [
    'Purchase',
    [
      ['bill', 'New purchase bill', '/paper/new/bill', 'purchase', 'purchase.write'],
      ['expense', 'New expense', '/paper/new/expense', 'wallet', 'purchase.write'],
      ['porder', 'New purchase order', '/paper/new/purchase_order', 'list', 'purchase.write'],
      ['pay', 'Pay supplier', '/money/payment/new', 'out2', 'accounting.write'],
      ['suppliers', 'Suppliers', '/contacts/suppliers', 'crm', 'books.read']
    ]
  ],
  [
    'Accounting',
    [
      ['journal', 'Journal voucher', '/journals/journal/new', 'books', 'accounting.write'],
      ['transfer', 'Cash transfer', '/journals/transfer/new', 'bank', 'accounting.write'],
      ['banks', 'Bank accounts', '/accounting/banks', 'bank', 'books.read'],
      ['cheques', 'Cheque register', '/accounting/cheques', 'cal', 'books.read'],
      ['approvals', 'Transaction approval', '/approvals', 'check', 'approve']
    ]
  ],
  [
    'Stock and work',
    [
      ['items', 'Items', '/inventory/products', 'stock'],
      ['adjust', 'Stock adjustment', '/stock/adjustment/new', 'edit', 'inventory.write'],
      ['labels', 'Barcode labels', '/inventory/labels', 'grid'],
      ['works', 'Work orders', '/work-orders', 'work', 'books.read'],
      ['tasks', 'Tasks', '/list/tasks', 'check'],
      ['payroll', 'Payroll', '/payroll', 'user', 'accounting.write']
    ]
  ],
  [
    'Reports',
    [
      ['reports', 'All reports', '/reports', 'reports', 'reports'],
      ['vat', 'VAT summary', '/reports/vat-summary', 'file', 'reports'],
      ['daybook', 'Day book', '/reports/day-book', 'books', 'reports'],
      ['receivable', 'Customer receivable summary', '/reports/customer-summary', 'in', 'reports'],
      ['payable', 'Supplier payable summary', '/reports/supplier-summary', 'out2', 'reports'],
      ['owed', 'Customer ageing', '/reports/customer-ageing', 'cal', 'reports'],
      ['stockrep', 'Inventory position', '/reports/inventory-position', 'stock', 'reports']
    ]
  ]
]

export const FIRST = ['invoice', 'bill', 'receive', 'pay', 'journal', 'customers', 'items', 'receivable']
