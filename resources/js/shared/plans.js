// Prices, features and trial length live in resources/data/plans.json, which the server reads too.
import data from '../../data/plans.json'

export const TRIAL_DAYS = data.trial_days
export const PLANS = data.plans
/** What each paid plan adds. The server refuses these on a smaller plan; anything already saved stays readable. */
export const FEATURES = data.features
const RANK = Object.keys(PLANS)
export const has = (plan, feature) => RANK.indexOf(plan) >= RANK.indexOf(FEATURES[feature].plan)
/** The lines on each plan card. The Free list is what every plan can do. */
export const INCLUDES = {
  free: data.includes.free,
  growth: Object.values(FEATURES).filter(f => f.plan === 'growth').map(f => f.label),
  business: data.includes.business
}
