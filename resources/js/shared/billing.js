// Subscription periods. They run in BS months, so a year paid on 13 Poush ends on 12 Poush.
import { adToBs, bsToAd, addDays, daysInBsMonth, iso, parts } from './nepali-date.js'
export const LENGTHS = [[1, '1 month'], [3, '3 months'], [6, '6 months'], [12, '1 year']]
/** The last day of a period of so many BS months that starts on `from`. */
export function periodEnd(from, months) {
  const [y, m, d] = parts(adToBs(from)), n = y * 12 + m - 1 + months, y2 = Math.floor(n / 12), m2 = (n % 12) + 1
  return addDays(bsToAd(iso(y2, m2, Math.min(d, daysInBsMonth(y2, m2)))), -1)
}
/** The usual price in paisa: the yearly price for a year, else month by month. */
export const usualPrice = (plan, months) => (months === 12 ? plan.year : plan.month * months) * 100
/** What state a subscription is in. c: { plan, trial_ends, paid_until, suspended } */
export function subState(c, today) {
  if (c.suspended) return 'paused'
  if (c.plan === 'free') return c.trial_ends >= today ? 'trial' : 'free'
  if (!c.paid_until) return 'paid'
  return c.paid_until < today ? 'ended' : c.paid_until <= addDays(today, 14) ? 'soon' : 'paid'
}
