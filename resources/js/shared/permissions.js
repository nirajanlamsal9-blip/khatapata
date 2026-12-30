// Roles live in resources/data/roles.json, which the server reads too.
import data from '../../data/roles.json'

export const ROLES = data.roles
export const can = (role, cap) => !!data.can[role]?.includes(cap)
