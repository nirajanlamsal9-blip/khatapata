import { showDate } from '@/lib'

export const LOOKS = [
  ['books', 'Khata', 0],
  ['edit', 'Writing', 3],
  ['wallet', 'Money', 6],
  ['file', 'Tax', 1],
  ['stock', 'Stock', 2],
  ['crm', 'People', 4]
]

export const day = ms => {
  const iso = new Date(ms + 345 * 6e4).toISOString().slice(0, 10)
  return `${showDate(iso, 'BS', true)} BS (${showDate(iso, 'AD', true)})`
}

export const BELIEFS = [
  ['edit', 'Simple words', 'If a shop owner needs an accountant to read a screen, we wrote it badly. We use the words you use.'],
  ['books', 'Real accounting', 'Every bill becomes a proper double entry, so your accountant and your bank can trust the numbers.'],
  ['cal', 'Made for Nepal', 'BS dates, 13% VAT, TDS, Annex 5 and 13, Fonepay, eSewa and Khalti are part of the app, not extras.'],
  ['lock', 'Your books are yours', 'We do not sell your data or show you advertising. Download everything whenever you like.']
]

export const ABOUT =
  'Khatapataapp is accounting software made in Nepal for the people who run shops, factories, offices and farms here. We started from a simple thought: the owner should write a bill once, and the stock, the bank, the VAT and the ledger should follow by themselves.'
