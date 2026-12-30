export const CODE =
  'M0 0h2v1H0zM3 0h1v1H3zM5 0h3v1H5zM9 0h1v1H9zM12 0h2v1h-2zM15 0h1v1h-1zM17 0h3v1h-3zM21 0h1v1h-1zM24 0h2v1h-2zM27 0h1v1h-1zM29 0h3v1h-3zM33 0h1v1h-1zM36 0h2v1h-2zM39 0h1v1h-1z'

export const DAYS = 'PPPPPOPPPHPPOPPPPPPOPLPPPPOPPP'.split('')

// Where the small cards sit and how the lines run to the middle, on a 100 by 100 field.
export const SETS = {
  a: [
    [6, 5, 'M18 15V48H28'],
    [60, 7, 'M80 17V40H72'],
    [55, 87, 'M46 74V91H56']
  ],
  b: [
    [56, 5, 'M68 15V28'],
    [6, 86, 'M18 86V60H27'],
    [62, 87, 'M78 87V66H72']
  ],
  c: [
    [6, 6, 'M20 16V30H30'],
    [64, 8, 'M80 18V44H72'],
    [7, 86, 'M22 86V70H29'],
    [60, 88, 'M66 88V74']
  ],
  d: [
    [6, 7, 'M18 17V40H28'],
    [58, 88, 'M66 88V73'],
    [64, 4, 'M82 14V40H72']
  ]
}

/** [id, icon, colour, name, line, points, plan, picture] */
export const FEATURES = [
  [
    'pos',
    'wallet',
    'v',
    'POS for your counter',
    'Scan, take the money, and serve the next customer.',
    ['Works with a USB barcode scanner, and beeps for every item', 'Split one bill between cash, QR and card', 'Hold a bill and open it again later'],
    'growth'
  ],
  [
    'billing',
    'sales',
    'b',
    'VAT bills and invoices',
    'A proper tax invoice in less than a minute.',
    ['13% VAT, zero rated and exempt items on the same bill', 'Five designs on A4 or A5, with your logo', 'BS and AD dates on every bill'],
    'free'
  ],
  [
    'stock',
    'stock',
    'g',
    'Inventory and stock',
    'Know what is on the shelf and what it cost you.',
    ['Stock moves by itself with every sale and purchase', 'The real cost of everything you hold and sell', 'Sell by piece, kg, box, sack or litre'],
    'free'
  ],
  [
    'low-stock',
    'help',
    'r',
    'Low stock warnings',
    'Buy again before the shelf is empty.',
    ['Set a warning level for each item', 'The list waits on your Home page', 'Enter the purchase and the warning goes away'],
    'free'
  ],
  [
    'barcode',
    'grid',
    'v',
    'Barcode labels',
    'Make your own labels and scan them anywhere.',
    ['Codes for items that have none', 'Print on A4 stickers or a label roll', 'Scan in POS and in any search box'],
    'free'
  ],
  [
    'purchases',
    'purchase',
    'o',
    'Purchases and expenses',
    'See where the money goes.',
    ['Supplier bills, rent, fuel and small costs in one place', 'TDS held back and kept apart for you', 'VAT on purchases ready for the return'],
    'free'
  ],
  [
    'parties',
    'crm',
    'b',
    'Customers and suppliers',
    'Receivables and payables without a second notebook.',
    ['Opening and closing receivable for each customer', 'Unpaid bills sorted by how late they are', 'Credit days and credit limits'],
    'free'
  ],
  [
    'returns',
    'out2',
    'r',
    'Returns, done properly',
    'Goods come back, and the books stay right.',
    ['Credit and debit notes tied to the first bill', 'Stock, VAT and the balance change together', 'Nothing is erased; every change can be traced'],
    'free'
  ],
  [
    'orders',
    'file',
    'g',
    'Quotations and orders',
    'From a price offer to a bill, without typing twice.',
    ['Quotations, sales orders and purchase orders', 'One press turns a quotation into an invoice', 'See which offers are still open'],
    'growth'
  ],
  [
    'warehouses',
    'home',
    'o',
    'More than one warehouse',
    'One business, many stores, one khata.',
    ['Stock of every warehouse, side by side', 'Transfers with a record of what moved', 'Items by size and colour'],
    'growth'
  ],
  [
    'making',
    'grid',
    'v',
    'Manufacturing',
    'Know the real cost of what you make.',
    ['Recipes and work orders with job cards', 'A list of materials to buy', 'Wastage, labour and by-products in the cost'],
    'business'
  ],
  [
    'banking',
    'bank',
    'b',
    'Banks, wallets and cheques',
    'Cash, bank, Fonepay, eSewa and Khalti together.',
    ['The balance of every account at a glance', 'Post-dated and bounced cheques followed for you', 'Match with the bank statement (Standard and Premium)'],
    'free'
  ],
  [
    'tax',
    'file',
    'g',
    'VAT and tax reports',
    'The month’s VAT is worked out before you ask.',
    ['VAT summary, sales and purchase registers', 'TDS report, Annex 5 and Annex 13', 'Close the month after you file, so nothing changes'],
    'free'
  ],
  [
    'reports',
    'reports',
    'o',
    'Reports that answer questions',
    'More than 45 reports, from the day book to the balance sheet.',
    ['Sales by item and by customer, ageing, stock and tax', 'Export to Excel, Google Sheets and PDF', 'This year’s profit next to the same period last year'],
    'free'
  ],
  [
    'staff',
    'user',
    'r',
    'Staff and salaries',
    'Attendance today, salary sheet at the month’s end.',
    ['Mark absences on a BS calendar', 'SSF and salary tax worked out for you', 'Payslips ready to print'],
    'business'
  ],
  [
    'team',
    'lock',
    'v',
    'Your team, with limits',
    'Everyone gets a login. Nobody sees more than they should.',
    ['Owner, admin, accountant, sales and viewer', 'You tick which reports an accountant can open', 'Sales drafts wait for your approval'],
    'growth'
  ],
  [
    'scans',
    'file',
    'b',
    'Scanned bills kept with the entry',
    'The paper can fade. The record stays.',
    ['Add a PDF or a photo to any bill', 'Find it again from the entry it belongs to', 'All papers in one list for your auditor'],
    'growth'
  ],
  [
    'import',
    'in',
    'g',
    'Start with what you have',
    'Bring your old khata in, not years of typing.',
    ['Import customers, suppliers and items from a file', 'Enter opening balances once', 'If a row has a mistake, nothing is saved half'],
    'growth'
  ],
  [
    'helper',
    'spark',
    'r',
    'A helper on every screen',
    'Stuck? Ask, and get the steps.',
    ['Explains every feature in plain words', 'Links you to the right screen', 'Cannot see or change your books'],
    'free'
  ],
  [
    'safety',
    'lock',
    'b',
    'Safe, and always yours',
    'Locked like a cash box, open only to you.',
    [
      'A code to your email on every new device, and two-step login',
      'Bills cannot be changed in secret; the log shows who did what',
      'A copy of the database every day, and your own download any time'
    ],
    'free'
  ],
  [
    'devices',
    'grid',
    'g',
    'On any phone or computer',
    'Open the browser and start. Nothing to install.',
    ['The same books on phone, tablet and computer', 'Light and dark look', 'BS and AD dates with one press'],
    'free'
  ]
]
