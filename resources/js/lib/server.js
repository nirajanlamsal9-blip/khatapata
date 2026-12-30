import { computed, getCurrentInstance, onUnmounted, ref, toValue, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

/** { q: 'tea', page: null } -> "?q=tea" */
export const qs = o => {
  const s = new URLSearchParams(Object.entries(o).filter(([, v]) => v !== undefined && v !== null && v !== '')).toString()
  return s ? '?' + s : ''
}

/** Opens a page. Nothing happens when it is already open, such as after a save that led there. */
export const nav = (to, options) => (to === -1 ? history.back() : to === location.pathname + location.search ? undefined : router.visit(to, options))

/**
 * Sends a change with an Inertia visit. The server answers with a page (this one again with fresh props, or the next
 * one); the promise gives what it flashed as "result", or fails with words for the person.
 */
export function send(path, method = 'post', data = {}, options = {}) {
  const from = usePage().component, at = location.pathname + location.search
  return new Promise((resolve, reject) => {
    router.visit('/api' + path, {
      method: method.toLowerCase(),
      data,
      preserveScroll: true,
      preserveState: page => page.component === from && page.url === at,
      ...options,
      onSuccess: page => resolve(page.flash?.result ?? {}),
      onError: errors => reject(new Error(errors.message ?? Object.values(errors)[0] ?? 'That did not work')),
      onHttpException: () => (reject(new Error('The server sent something unexpected. Try again')), false),
      onNetworkError: () => (reject(new Error('Cannot reach the server. Check your connection and try again')), false)
    })
  })
}

/** Data for a part of a screen: search boxes, pop-ups, a list inside a form. No page change. */
export async function api(path, { method = 'GET', body } = {}) {
  let r
  const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1]
  try {
    r = await fetch('/api' + path, {
      method,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', ...(method !== 'GET' && token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {}), ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}) },
      body: body !== undefined ? JSON.stringify(body) : undefined
    })
  } catch {
    throw new Error('Cannot reach the server. Check your connection and try again')
  }
  const data = await r.json().catch(() => ({ error: 'The server sent something unexpected. Try again' }))
  if (r.status === 401 && !path.startsWith('/auth/')) router.visit('/login')
  if (!r.ok) throw Object.assign(new Error(data.error || 'That did not work'), { status: r.status })
  return data
}

/** Requests about the open company. Reading is a plain request; a change is an Inertia visit, or a plain request too when it is "quiet". */
export function useCompanyApi() {
  const props = usePage().props, id = props.company_id ?? props.me?.companies?.[0]?.id
  return (path, { method = 'GET', body, quiet } = {}) => (method === 'GET' || quiet ? api(`/c/${id}${path}`, { method, body }) : send(`/c/${id}${path}`, method, body))
}

/** Loads something that is not one of the page's props. Keeps the old data on screen while refreshing. */
export function useLoad(path, skip = false) {
  const call = useCompanyApi(), data = ref(null), error = ref(null), loading = ref(!toValue(skip))
  let turn = 0
  async function reload() {
    if (toValue(skip)) return
    const mine = ++turn
    loading.value = true
    try {
      const got = await call(toValue(path))
      if (mine === turn) [data.value, error.value] = [got, null]
    } catch (e) {
      if (mine === turn) [data.value, error.value] = [null, e]
    }
    if (mine === turn) loading.value = false
  }
  watch(() => [toValue(path), toValue(skip)], reload, { immediate: true })
  if (getCurrentInstance()) onUnmounted(() => turn++)
  return { data, error, loading, reload }
}

/** A whole list, for pickers. */
export function useAll(name, extra = '') {
  const list = useLoad(() => `/${name}?all=1${toValue(extra)}`)
  return { ...list, rows: computed(() => list.data.value?.rows ?? []) }
}

const same = (a, b) => JSON.stringify(a) === JSON.stringify(b)
/**
 * Filters of a list, kept in the address of the page so that Back and reload keep them.
 * A change asks the server for only the named props again. const { f, loading } = useFilters({ q: '', offset: 0 }, ['list'])
 */
export function useFilters(defaults, only) {
  const now = Object.fromEntries(new URLSearchParams(location.search))
  const read = ([k, v]) => [k, now[k] === undefined ? v : typeof v === 'number' ? Number(now[k]) || 0 : now[k]]
  const f = ref(Object.fromEntries(Object.entries(defaults).map(read))), loading = ref(false)
  watch(f, value => {
    const query = Object.fromEntries(Object.entries({ ...now, ...value }).filter(([k, v]) => v !== null && v !== '' && !same(v, defaults[k])))
    delete query.new
    delete query.edit
    router.get(location.pathname, query, { only, preserveState: true, preserveScroll: true, replace: true, onStart: () => (loading.value = true), onFinish: () => (loading.value = false) })
  }, { deep: true })
  return { f, loading }
}
