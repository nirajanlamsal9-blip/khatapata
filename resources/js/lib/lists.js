import { money, qtyText } from '@/lib'
import { TAX_CODES, taxChoices } from '@/shared/calc.js'

export const SUB = {
  cash: 'Cash',
  bank: 'Bank or wallet',
  current_asset: 'Other current asset',
  fixed_asset: 'Fixed asset',
  receivable: 'Receivable',
  inventory: 'Inventory',
  tax: 'Tax payable',
  current_liability: 'Current liability',
  loan: 'Loan',
  payable: 'Payable',
  equity: 'Equity',
  income: 'Sales and income',
  other_income: 'Other income',
  cogs: 'Cost of sales',
  expense: 'Operating expense',
  depreciation: 'Depreciation',
  finance: 'Finance cost',
  income_tax: 'Income tax'
}

export const GROUPS = {
  asset: ['cash', 'bank', 'current_asset', 'fixed_asset'],
  liability: ['tax', 'current_liability', 'loan'],
  equity: ['equity'],
  income: ['income', 'other_income'],
  expense: ['cogs', 'expense', 'depreciation', 'finance', 'income_tax']
}

export const TYPE = { asset: 'Asset', liability: 'Liability', equity: 'Equity', income: 'Income', expense: 'Expense' }

export const STAGE = { new: 'New', talking: 'Talking', offer: 'Offer sent', won: 'Won', lost: 'Lost' }
export const TASK = { open: 'To do', doing: 'Doing', done: 'Done' }

export const taxOpts = Object.fromEntries(taxChoices().map(([k, v]) => [k, v.label]))

/** Field: [key, label, kind, options]. Kinds: text, area, money, qty, int, date, check, select, ref:<list> */
/**
 * Every simple list: its words, the right to change it, a new record, the form and the columns.
 * A field: [key, label, kind, options]
 */
export const L = {
  contacts: {
    one: 'contact',
    many: 'Contacts',
    cap: 'crm.write',
    def: { kind: 'customer', name: '', pan: '', phone: '', email: '', address: '', group_id: null, credit_days: 0, credit_limit: 0, notes: '', active: true },
    fields: [
      ['name', 'Name', 'text', { required: true, w: 2 }],
      ['kind', 'Type', 'select', { customer: 'Customer', supplier: 'Supplier', both: 'Customer and supplier', lead: 'Lead' }],
      ['pan', 'PAN or VAT number', 'text', { pattern: '\\d{9}', title: '9 digits' }],
      ['phone', 'Phone', 'text'],
      ['email', 'Email', 'text'],
      ['address', 'Address', 'text', { w: 2 }],
      ['group_id', 'Group', 'ref:contact-groups'],
      ['credit_days', 'Credit days', 'int'],
      ['credit_limit', 'Credit limit', 'money', { hint: 'Empty means no limit' }],
      ['notes', 'Notes', 'area'],
      ['active', 'Active', 'check']
    ],
    cols: b => [
      { key: 'name', label: 'Name' },
      { key: 'pan', label: 'PAN' },
      { key: 'phone', label: 'Phone' },
      { key: 'address', label: 'Address' },
      ...(b
        ? [
            { key: 'receivable', label: 'Receivable', type: 'money' },
            { key: 'payable', label: 'Payable', type: 'money' }
          ]
        : [])
    ],
    link: r => `/contact/${r.id}`
  },
  'contact-groups': {
    one: 'contact group',
    many: 'Contact groups',
    cap: 'crm.write',
    def: { name: '' },
    fields: [['name', 'Name', 'text', { required: true, w: 2 }]],
    cols: () => [{ key: 'name', label: 'Name' }]
  },
  categories: {
    one: 'category',
    many: 'Categories',
    cap: 'inventory.write',
    def: { name: '' },
    fields: [['name', 'Name', 'text', { required: true, w: 2 }]],
    cols: () => [{ key: 'name', label: 'Name' }]
  },
  units: {
    one: 'unit',
    many: 'Units of measurement',
    cap: 'inventory.write',
    def: { name: '', symbol: '' },
    fields: [
      ['name', 'Name', 'text', { required: true }],
      ['symbol', 'Short form', 'text', { required: true, maxLength: 12 }]
    ],
    cols: () => [
      { key: 'name', label: 'Name' },
      { key: 'symbol', label: 'Short form' }
    ]
  },
  warehouses: {
    one: 'warehouse',
    many: 'Warehouses',
    cap: 'inventory.write',
    def: { name: '', address: '' },
    fields: [
      ['name', 'Name', 'text', { required: true }],
      ['address', 'Address', 'text']
    ],
    cols: () => [
      { key: 'name', label: 'Name' },
      { key: 'address', label: 'Address' }
    ]
  },
  products: {
    one: 'item',
    many: 'Items',
    cap: 'inventory.write',
    def: {
      sku: '',
      barcode: '',
      name: '',
      hs_code: '',
      track_stock: true,
      category_id: null,
      unit_id: null,
      sale_rate: 0,
      purchase_rate: 0,
      tax: 'V13',
      reorder_level: 0,
      active: true
    },
    fields: [
      ['name', 'Name', 'text', { required: true, w: 2 }],
      ['sku', 'Item code', 'text', { required: true, maxLength: 60 }],
      ['barcode', 'Barcode', 'text', { maxLength: 40, hint: 'Click here, then scan the packet' }],
      ['category_id', 'Category', 'ref:categories'],
      ['unit_id', 'Unit', 'ref:units'],
      ['hs_code', 'HS code', 'text', { maxLength: 20 }],
      ['sale_rate', 'Selling rate', 'money'],
      ['purchase_rate', 'Buying rate', 'money'],
      ['tax', 'VAT', 'select', taxOpts],
      ['track_stock', 'Keep stock count', 'check', { hint: 'Turn off for services.' }],
      ['reorder_level', 'Warn when stock falls to', 'qty', { when: f => f.track_stock }],
      ['active', 'Active', 'check']
    ],
    cols: b => [
      { key: 'name', label: 'Name' },
      { key: 'sku', label: 'Code' },
      { key: 'tax', label: 'VAT', text: r => TAX_CODES[r.tax].label },
      { key: 'sale_rate', label: 'Selling rate', type: 'money' },
      {
        key: 'qty',
        label: 'In stock',
        type: 'qty',
        text: r => (r.track_stock ? qtyText(r.qty) || '0' : 'Service'),
        tone: r => (r.track_stock && r.reorder_level && r.qty <= r.reorder_level ? 'neg' : undefined)
      },
      ...(b ? [{ key: 'value', label: 'Stock value', type: 'money' }] : [])
    ]
  },
  employees: {
    one: 'employee',
    many: 'Employees',
    cap: 'accounting.write',
    def: {
      name: '',
      post: '',
      pan: '',
      phone: '',
      join_date: null,
      left_date: null,
      basic: 0,
      allowance: 0,
      ssf: false,
      ssf_no: '',
      bank_name: '',
      bank_account: '',
      leave_days: 0,
      active: true
    },
    fields: [
      ['name', 'Name', 'text', { required: true, maxLength: 120 }],
      ['post', 'Job title', 'text', { maxLength: 80 }],
      ['basic', 'Basic salary a month', 'money'],
      ['allowance', 'Allowance a month', 'money'],
      ['ssf', 'In the Social Security Fund', 'check', { hint: '11% from the employee and 20% from you, on basic salary.' }],
      ['ssf_no', 'SSF number', 'text', { maxLength: 40, when: f => f.ssf }],
      ['pan', 'PAN', 'text', { pattern: '\\d{9}', title: '9 digits' }],
      ['phone', 'Phone', 'text', { maxLength: 40 }],
      ['join_date', 'Joined', 'date'],
      ['left_date', 'Left', 'date'],
      ['leave_days', 'Paid leave days a year', 'int'],
      ['bank_name', 'Bank', 'text', { maxLength: 120 }],
      ['bank_account', 'Account number', 'text', { maxLength: 60 }],
      ['active', 'Active', 'check']
    ],
    cols: () => [
      { key: 'name', label: 'Name' },
      { key: 'post', label: 'Job title' },
      { key: 'phone', label: 'Phone' },
      { key: 'join_date', label: 'Joined', type: 'date' },
      { key: 'basic', label: 'Basic', type: 'money' },
      { key: 'allowance', label: 'Allowance', type: 'money' },
      { key: 'ssf', label: 'SSF', text: r => (r.ssf ? 'Yes' : 'No') },
      { key: 'active', label: 'Status', text: r => (r.active ? 'Active' : 'Left') }
    ]
  },
  accounts: {
    one: 'account',
    many: 'Chart of accounts',
    cap: 'accounting.write',
    def: { code: '', name: '', type: 'expense', subtype: 'expense', bank_name: '', bank_account: '', active: true },
    fields: [
      ['name', 'Name', 'text', { required: true, w: 2 }],
      ['code', 'Code', 'text', { required: true, maxLength: 12, auto: 'Left empty, the next free number is used' }],
      ['type', 'Type', 'select', TYPE],
      ['subtype', 'Group', 'subtype'],
      ['bank_name', 'Bank', 'text', { when: f => f.subtype === 'bank' }],
      ['bank_account', 'Account number', 'text', { when: f => f.subtype === 'bank' }],
      ['active', 'Active', 'check']
    ],
    cols: () => [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Account' },
      { key: 'type', label: 'Type', text: r => TYPE[r.type] },
      { key: 'subtype', label: 'Group', text: r => SUB[r.subtype] },
      { key: 'balance', label: 'Balance', type: 'money', text: r => (r.balance ? `${money(Math.abs(r.balance))} ${r.balance > 0 ? 'Dr' : 'Cr'}` : '–') }
    ]
  },
  deals: {
    one: 'deal',
    many: 'Deals',
    cap: 'crm.write',
    tabs: ['stage', STAGE],
    def: { title: '', contact_id: null, stage: 'new', amount: 0, closing_date: null, assignee_id: null, notes: '' },
    fields: [
      ['title', 'Title', 'text', { required: true, w: 2 }],
      ['contact_id', 'Contact', 'ref:contacts'],
      ['stage', 'Stage', 'select', STAGE],
      ['amount', 'Expected amount', 'money'],
      ['closing_date', 'Expected closing', 'date'],
      ['assignee_id', 'Handled by', 'team'],
      ['notes', 'Notes', 'area']
    ],
    cols: () => [
      { key: 'title', label: 'Deal' },
      { key: 'stage', label: 'Stage', text: r => STAGE[r.stage] },
      { key: 'closing_date', label: 'Expected closing', type: 'date' },
      { key: 'amount', label: 'Expected amount', type: 'money' }
    ]
  },
  tasks: {
    one: 'task',
    many: 'Tasks',
    cap: 'crm.write',
    tabs: ['status', TASK],
    def: { title: '', due_date: null, status: 'open', assignee_id: null, notes: '' },
    fields: [
      ['title', 'Task', 'text', { required: true, w: 2 }],
      ['due_date', 'Due', 'date'],
      ['status', 'Status', 'select', TASK],
      ['assignee_id', 'Given to', 'team'],
      ['notes', 'Notes', 'area']
    ],
    cols: () => [
      { key: 'title', label: 'Task' },
      { key: 'due_date', label: 'Due', type: 'date' },
      { key: 'status', label: 'Status', text: r => TASK[r.status] }
    ]
  }
}

export const size = n => (n > 1e6 ? (n / 1e6).toFixed(1) + ' MB' : Math.ceil(n / 1e3) + ' KB')

/** Asks for a PDF or picture and gives it, or nothing when the person changes their mind. */
export const pickFile = () =>
  new Promise((resolve, reject) => {
    const input = Object.assign(document.createElement('input'), { type: 'file', accept: '.pdf,.png,.jpg,.jpeg,.webp' })
    input.onchange = () => (input.files[0]?.size > 5e6 ? reject(new Error('Files can be up to 5 MB')) : resolve(input.files[0]))
    input.oncancel = () => resolve(undefined)
    input.click()
  })
