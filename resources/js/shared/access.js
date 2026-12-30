// Two kinds of permission that sit beside the roles: which reports a role may open, and which features a business has.
// The lists live in resources/data/access.json, which the server reads too.
import data from '../../data/access.json'
import plans from '../../data/plans.json'

/** [name, what it shows, report keys]. Every report must be in one. */
export const REPORT_GROUPS = data.report_groups
const GROUP_OF = Object.fromEntries(Object.entries(REPORT_GROUPS).flatMap(([g, [, , keys]]) => keys.map(k => [k, g])))
export const reportGroup = key => (Object.hasOwn(GROUP_OF, key) ? GROUP_OF[key] : undefined)
/** Roles whose reports the owner can limit. Profit and sales analysis stay closed until the owner ticks them. */
export const LIMITED = data.limited
export const REPORTS_AT_FIRST = data.reports_at_first

/** Which screens belong to a feature, so that a feature that is off disappears from the menu. */
const LIST = Object.entries(data.screens).flatMap(([f, l]) => l.map(p => [p, f]))
export const featureOf = path => LIST.find(([p]) => path === p || path.startsWith(p + '/'))?.[1]
export const FEATURE_NAMES = plans.feature_names
