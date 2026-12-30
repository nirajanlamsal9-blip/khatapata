/** Small things remembered in this browser. */
export const store = { get(k, d) { try { return JSON.parse(localStorage.getItem('kp-' + k)) ?? d } catch { return d } }, set(k, v) { try { localStorage.setItem('kp-' + k, typeof v === 'string' && k === 'theme' ? v : JSON.stringify(v)) } catch { /* private window */ } } }
