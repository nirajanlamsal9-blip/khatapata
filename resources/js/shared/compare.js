// The "Compare prices" page. Read from each company's own public pages on the date below.
// Prices change: open the sources, correct the numbers here and move the date, or the page will mislead people.
import { PLANS } from './plans.js'
export const CHECKED = '2026-12-27' // AD
export const SOURCES = [
  ['Tigg pricing', 'https://tiggapp.com/pricing'], ['Tigg features', 'https://tiggapp.com/'],
  ['Hisab Kitab pricing', 'https://hisab-kitab.app/pricing'], ['Hisab Kitab features', 'https://hisab-kitab.app/'],
  ['SmartBooks pricing', 'https://thulo.com/accounting-software']
]
const ANY = Infinity
/**
 * year: rupees for one year. three: rupees for three years paid at once, when they publish one.
 * people, items, parties: limits. null means their page does not say.
 * more: rupees a year for each extra person. has: what the plan is said to include.
 */
export const VENDORS = [
  { id: 'khatapata', name: 'Khatapataapp', ours: true, plans: [
    { name: PLANS.free.label, year: PLANS.free.year, people: 2, items: ANY, parties: ANY, has: ['stock'], note: 'You and your accountant' },
    { name: PLANS.growth.label, year: PLANS.growth.year, people: ANY, items: ANY, parties: ANY, has: ['stock', 'pos'] },
    { name: PLANS.business.label, year: PLANS.business.year, people: ANY, items: ANY, parties: ANY, has: ['stock', 'pos', 'make', 'staff'] }] },
  { id: 'tigg', name: 'Tigg', extra: '13% VAT is added', note: 'Accounting plans. Tigg also sells separate Retail and Restaurant plans.', plans: [
    { name: 'Basic', year: 15000, three: 35000, people: ANY, items: 1000, parties: null, has: [], note: 'For services: no stock' },
    { name: 'Standard', year: 20000, three: 50000, people: ANY, items: 5000, parties: null, has: ['stock'] },
    { name: 'Professional', year: 32000, three: 80000, people: ANY, items: 10000, parties: null, has: ['stock', 'pos', 'make'] }] },
  { id: 'hisab', name: 'Hisab Kitab', note: 'POS and staff tools are on their feature list. The price page does not tie them to a plan.', plans: [
    { name: 'Basic', year: 6000, people: 3, items: 300, parties: 100, has: ['stock', 'pos', 'staff'] },
    { name: 'Premium', year: 12000, people: 16, items: 1000, parties: 1000, has: ['stock', 'pos', 'staff'] },
    { name: 'Platinum', year: 24000, people: ANY, items: ANY, parties: ANY, has: ['stock', 'pos', 'staff'] }] },
  { id: 'smartbooks', name: 'SmartBooks', note: 'Shown by Thulo as a monthly price when paid yearly. We took one person as included, since the page does not say.', plans: [
    { name: 'Entrepreneur', year: 9000, three: 18000, people: 1, items: 250, parties: null, has: ['stock'] },
    { name: 'Business Starter', year: 18000, three: 36000, people: 1, more: 4500, more3: 9000, items: ANY, parties: null, has: ['stock'] },
    { name: 'Business Growth', year: 90000, three: 180000, people: 1, more: 9000, more3: 18000, items: null, parties: null, has: ['stock'] }] }
]
export const NEEDS = [['stock', 'Stock count'], ['pos', 'POS'], ['make', 'Manufacturing'], ['staff', 'Attendance and payroll']]

const cost = (p, people, years) => {
  const extra = Math.max(0, people - p.people)
  if (extra && !p.more) return null
  return years === 3 ? (p.three != null ? p.three + extra * (p.more3 ?? 0) : (p.year + extra * (p.more ?? 0)) * 3) : p.year + extra * (p.more ?? 0)
}
/** The cheapest plan of a company that covers the need, or null when nothing on its price page does. */
export function cheapest(v, { people, items, parties, needs, years }) {
  return v.plans.filter(p => (p.items ?? Infinity) >= items && (p.parties ?? Infinity) >= parties && needs.every(n => p.has.includes(n)))
    .map(p => ({ plan: p, cost: cost(p, people, years) })).filter(x => x.cost != null).sort((a, b) => a.cost - b.cost)[0] ?? null
}

/** Y yes, N no, ? not found on their pages, or a short text. Order: Khatapataapp, Tigg, Hisab Kitab. */
export const MATRIX = [
  ['Selling and buying', [
    ['Invoices, purchase bills and returns', 'Y', 'Y', 'Y'], ['Quotations', PLANS.growth.label, 'Y', 'Y'], ['POS', PLANS.growth.label, 'Professional', 'Y'],
    ['Barcode labels and scanning', 'Y', 'Y', 'Y'], ['Online shop', 'N', 'Links to Daraz and Blanxer', 'Y']]],
  ['Books and tax', [
    ['Double-entry ledger', 'Y', 'Y', '?'], ['VAT, TDS and Annex 13 reports', 'Y', 'Y', '?'], ['IRD-approved billing', 'N', 'Add-on, Rs 15,000 once', '?'],
    ['Bank statement matching', PLANS.growth.label, 'Y', '?'], ['Automatic bank feed', 'N', 'Y', '?'], ['More than one currency', 'N', 'Y', '?'], ['Bills read by AI', 'N', 'Y', '?']]],
  ['Stock and staff', [
    ['Stock count and value', 'Y', 'Standard', 'Y'], ['More than one warehouse', PLANS.growth.label, 'Standard', '?'], ['Manufacturing', PLANS.business.label, 'Professional', '?'],
    ['Attendance and payroll', PLANS.business.label, '?', 'Y']]],
  ['Using it', [
    ['Free plan', 'Y', 'Free trial', '?'], ['Unlimited people', PLANS.growth.label, 'Y', 'Platinum'], ['Phone app', 'In the browser', 'Android and iPhone', 'Android'], ['Demo without signing up', 'Y', 'Y', '?']]]
]
