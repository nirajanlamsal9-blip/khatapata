import { todayAd } from '@/lib'

export const DOCS = {
  quotation: { one: 'Quotation', many: 'Quotations', side: 'sales', next: ['sales_order', 'invoice'] },
  sales_order: { one: 'Sales order', many: 'Sales orders', side: 'sales', next: ['invoice'] },
  invoice: { one: 'Invoice', many: 'Invoices', side: 'sales', posts: true, note: 'credit_note' },
  credit_note: { one: 'Credit note', many: 'Credit notes', side: 'sales', posts: true, noteFor: ['invoice'] },
  purchase_order: { one: 'Purchase order', many: 'Purchase orders', side: 'purchase', next: ['bill'] },
  bill: { one: 'Purchase bill', many: 'Purchase bills', side: 'purchase', posts: true, note: 'debit_note' },
  expense: { one: 'Expense', many: 'Expenses', side: 'purchase', posts: true, note: 'debit_note' },
  debit_note: { one: 'Debit note', many: 'Debit notes', side: 'purchase', posts: true, noteFor: ['bill', 'expense'] }
}

/** The number that the other side gave this paper. */
export const refLabel = type => (type === 'bill' ? 'Supplier Invoice Reference No' : DOCS[type].side === 'sales' ? 'Their order no.' : DOCS[type].posts ? 'Their bill no.' : 'Reference')

export const COST_NAMES = ['Freight', 'Customs duty', 'Insurance', 'Clearing agent', 'Loading and unloading', 'Other']

export const METHODS = [
  ['cash', 'Cash'],
  ['bank', 'Bank transfer'],
  ['cheque', 'Cheque'],
  ['fonepay', 'Fonepay QR'],
  ['esewa', 'eSewa'],
  ['khalti', 'Khalti'],
  ['card', 'Card']
]

/** The word shown for a paper: paid, late, waiting for approval and so on. */
export const stateOf = d =>
  d.status !== 'approved' || !['invoice', 'bill', 'expense'].includes(d.type)
    ? d.status === 'approved' && !DOCS[d.type].posts
      ? 'open'
      : d.status
    : d.due <= 0
      ? 'paid'
      : d.due_date && d.due_date < todayAd()
        ? 'late'
        : d.due < d.payable
          ? 'part'
          : 'unpaid'

let last = 0
/** A key for a line on screen, different for every line. */
export const lineKey = () => ++last

export const blank = () => ({ k: lineKey(), pick: null, description: '', qty: 1000, rate: 0, disc_bp: 0, tax: 'EX', unit: '' })
