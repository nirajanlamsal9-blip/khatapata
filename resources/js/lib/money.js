import { computed, ref, toValue } from 'vue'
import { addDays, presets, qs, todayAd, useLoad } from '@/lib'
import { METHODS } from '@/lib/papers.js'

export const PAY = {
  receipt: { one: 'Customer payment', many: 'Customer payments', who: 'Customer', kind: 'customer', docs: ['invoice'] },
  payment: { one: 'Supplier payment', many: 'Supplier payments', who: 'Supplier', kind: 'supplier', docs: ['bill', 'expense'] }
}

export const method = m => METHODS.find(x => x[0] === m)?.[1] ?? m

/** Oldest bill first, until the money is used up: { bill id: paisa } */
export const spread = (docs, total) => {
  const m = {}
  for (const d of docs) {
    const n = Math.min(d.due, total)
    if (n > 0) {
      m[d.id] = n
      total -= n
    }
  }
  return m
}

/** Unpaid bills of one party, oldest first. kinds: the types of paper; contact may be a ref or a getter. */
export function useOpenDocs(kinds, contact) {
  const lists = kinds.map(type => useLoad(() => '/documents' + qs({ type, contact_id: toValue(contact), unpaid: 1, limit: 200 }), () => !toValue(contact)))
  return computed(() =>
    lists.flatMap(l => l.data.value?.rows ?? [])
      .filter(d => d.contact_id === toValue(contact))
      .sort((a, b) => a.date.localeCompare(b.date) || a.id - b.id)
  )
}

export const toAlloc = m =>
  Object.entries(m)
    .filter(([, v]) => v > 0)
    .map(([k, v]) => ({ document_id: +k, amount: v }))

export const KIND = {
  journal: ['Journal voucher', 'Journal vouchers'],
  transfer: ['Cash transfer', 'Cash transfers'],
  quick_payment: ['Quick payment', 'Quick payments'],
  quick_receipt: ['Quick receipt', 'Quick receipts']
}

let lineKey = 1
export const jl = () => ({ k: lineKey++, account_id: null, contact_id: null, debit: 0, credit: 0, note: '' })

export const OTHER = '~other'

export function chequePeriods() {
  const t = todayAd(),
    [, , , month, last, fy] = presets(t)
  return [
    ['all', 'All dates', null, null],
    ['today', 'Today', t, t],
    ['next7', 'Next 7 days', t, addDays(t, 7)],
    ['next30', 'Next 30 days', t, addDays(t, 30)],
    ['month', month.label, month.from, month.to],
    ['last', last.label, last.from, last.to],
    ['fy', fy.label, fy.from, fy.to]
  ]
}

export const GROUP = {
  cash: 'Cash',
  bank: 'Bank accounts',
  current_asset: 'Other current assets',
  fixed_asset: 'Fixed assets',
  tax: 'Duties and taxes',
  current_liability: 'Current liabilities',
  loan: 'Loans',
  equity: 'Capital and equity',
  income: 'Sales and income',
  other_income: 'Other income',
  cogs: 'Cost of sales',
  expense: 'Operating expenses',
  depreciation: 'Depreciation',
  finance: 'Finance costs',
  income_tax: 'Income tax'
}

/** One page of a long sheet of boxes, with a search over it. components/money/SheetFilters.vue draws the search. */
export function useSheet(rows, match = () => true) {
  const search = ref(''), inactive = ref(false), offset = ref(0), limit = 50
  const hits = computed(() => {
    const words = search.value.trim().toLowerCase()
    return toValue(rows).filter(r => (inactive.value || r.active || r.filled) && match(r) && `${r.name} ${r.code}`.toLowerCase().includes(words))
  })
  const at = computed(() => Math.min(offset.value, Math.max(0, Math.floor((hits.value.length - 1) / limit) * limit)))
  return { search, inactive, offset, limit, total: computed(() => hits.value.length), page: computed(() => hits.value.slice(at.value, at.value + limit)) }
}
