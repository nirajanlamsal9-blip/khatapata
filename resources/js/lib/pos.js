export const WAYS = ['cash', 'fonepay', 'esewa', 'khalti', 'card', 'bank']

export const newKey = () => Array.from(crypto.getRandomValues(new Uint8Array(12)), b => b.toString(16).padStart(2, '0')).join('')

export const EMPTY = { lines: [], contact_id: null, dv: 0, pct: false, notes: '', hold: null }

export const slot = id => `kp-pos-${id}`
export const recall = id => {
  try {
    return { ...EMPTY, ...JSON.parse(localStorage.getItem(slot(id)) || '{}') }
  } catch {
    return EMPTY
  }
}
