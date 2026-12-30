import { diffDays, todayAd } from '@/lib'
import { subState } from '@/shared/billing.js'

export const WAYS = { cash: 'Cash', bank: 'Bank transfer', esewa: 'eSewa', khalti: 'Khalti', fonepay: 'Fonepay QR', cheque: 'Cheque', free: 'Free of charge' }

export const STATE = {
  trial: ['Free trial', ''],
  free: ['Free plan', ''],
  paid: ['Paid', 'ok'],
  soon: ['Ends soon', 'warn'],
  ended: ['Ended', 'bad'],
  paused: ['Paused', 'bad']
}

export const stateOf = c => (c.mine ? 'mine' : subState(c, todayAd()))
export const endOf = c => ({ trial: c.trial_ends, free: null })[subState({ ...c, suspended: 0 }, todayAd())] ?? (c.plan === 'free' ? null : c.paid_until)

export const left = c => {
  const e = endOf(c)
  if (!e || c.mine) return ''
  const n = diffDays(e, todayAd())
  return n < 0 ? `${-n} ${n === -1 ? 'day' : 'days'} ago` : n === 0 ? 'Last day' : `${n} ${n === 1 ? 'day' : 'days'} left`
}
