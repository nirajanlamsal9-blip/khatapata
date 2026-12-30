import { calcDoc, mulDiv } from '@/shared/calc.js'

export const VAT = n => calcDoc([{ qty: 1000, rate: n, tax: 'V13', disc_bp: 0 }])

/** Real postings, worked out with the same code the app uses. [account, debit, credit] */
export const EVENTS = [
  [
    'sell',
    'Sell goods',
    'You sell goods and add 13% VAT.',
    n => {
      const c = VAT(n)
      return [
        ['Accounts receivable', c.total, 0],
        ['Sales', 0, c.net],
        ['VAT on sales', 0, c.vat]
      ]
    }
  ],
  [
    'buy',
    'Buy stock',
    'You buy stock on credit from a supplier with a VAT bill.',
    n => {
      const c = VAT(n)
      return [
        ['Stock', c.net, 0],
        ['VAT on purchases', c.vat, 0],
        ['Accounts payable', 0, c.total]
      ]
    }
  ],
  [
    'rent',
    'Pay rent',
    'You pay shop rent and hold back 10% TDS for the tax office.',
    n => {
      const t = mulDiv(n, 1000, 10000)
      return [
        ['Rent', n, 0],
        ['Bank', 0, n - t],
        ['TDS payable', 0, t]
      ]
    }
  ],
  [
    'get',
    'Get paid',
    'A customer pays an old bill into your bank.',
    n => [
      ['Bank', n, 0],
      ['Accounts receivable', 0, n]
    ]
  ]
]

export const SHOTS = [
  ['home', 'Today at a glance', 'Dashboard with money in and out, sales, VAT and late invoices'],
  ['invoice', 'An invoice and its ledger entry', 'An invoice with the ledger entry it created'],
  ['vat', 'VAT ready to file', 'VAT summary for the period']
]

export const SAFE = [
  ['A code to your email', 'New accounts and new devices need a one-time code, so a stolen password alone does not open your books.'],
  ['Nothing is erased', 'Posted entries cannot be edited or deleted. Mistakes are cancelled with an opposite entry, and the log shows who did it.'],
  ['Companies stay apart', 'Every request is checked against your company and your role, on the server and again in the database.'],
  ['Your data is yours', 'Download every record in one file whenever you like.']
]
