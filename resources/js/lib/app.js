import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { featureOf, reportGroup } from '@/shared/access.js'
import { can } from '@/shared/permissions.js'
import { send } from './server.js'
import { store } from './store.js'

/** Which calendar dates are shown in, BS or AD. */
export const dateMode = ref(store.get('dates', 'BS'))
export const theme = ref(document.documentElement.dataset.theme)

export function setDateMode(mode) {
  dateMode.value = mode
  store.set('dates', mode)
}
export function setTheme(name) {
  theme.value = name
  document.documentElement.dataset.theme = name
  store.set('theme', name)
}

/** The person who is signed in, the company that is open, and what they may see there. The server checks all of it again. */
export function useApp() {
  const page = usePage()
  const me = computed(() => page.props.me ?? {})
  const company = computed(() => me.value.companies?.find(c => c.id === page.props.company_id) ?? me.value.companies?.[0] ?? null)

  /** allowed('sales.write') a right · 'at:/pos' a part of the app · 'report:day-book' a report · 'platform' · 'pos' */
  function allowed(cap) {
    const c = company.value
    if (!cap) return true
    if (cap.startsWith('at:')) return !c?.off.includes(featureOf(cap.slice(3)))
    if (cap.startsWith('report:')) return !!c?.reports.includes(reportGroup(cap.slice(7))) && !c.off.includes(featureOf('/reports/' + cap.slice(7)))
    if (cap === 'platform') return !!me.value.platform_admin
    if (cap === 'pos') return !!c && !c.off.includes('pos') && (can(c.role, 'approve') || (!!c.pos_sales && can(c.role, 'sales.write')))
    return !!c && can(c.role, cap)
  }

  return { me, company, allowed, dateMode, setDateMode, theme, setTheme, logout, openCompany }
}

export const openCompany = (id, to = '/') => send(`/auth/open/${id}`, 'post', { to })
export const logout = to => send('/auth/logout', 'post', { to: to === '/signup' ? 'signup' : null })
