import { todayAd } from '@/lib'
import { PLANS, has } from '@/shared/plans.js'

export const level = c => (c.mine || (c.plan === 'free' && c.trial_ends >= todayAd()) ? 'business' : c.paid_until && c.paid_until < todayAd() ? 'free' : c.plan)
export const hasIt = (c, f) => c.features[f] ?? has(level(c), f)

export const planName = c => (c.mine ? 'Yours' : c.plan === 'free' && c.trial_ends >= todayAd() ? 'Trial' : PLANS[c.plan].label)
