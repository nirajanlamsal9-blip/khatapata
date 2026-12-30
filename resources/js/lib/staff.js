import { BS_MONTHS, adToBs, parts, todayAd } from '@/lib'

export const label = p => {
  const [y, m] = p.split('-').map(Number)
  return `${BS_MONTHS[m - 1]} ${y}`
}

/** This BS month and the eleven before it. */
export const months = () => {
  let [y, m] = parts(adToBs(todayAd()))
  return Array.from({ length: 12 }, () => {
    const p = `${y}-${String(m).padStart(2, '0')}`
    if (--m < 1) {
      m = 12
      y--
    }
    return p
  })
}

export const NEXT = { '': 'absent', absent: 'half', half: 'leave', leave: '' }
export const SIGN = { absent: 'A', half: '½', leave: 'L' }
export const SAY = { '': 'present', absent: 'absent', half: 'half day', leave: 'on paid leave' }

export const stateOf = r => (r.status === 'approved' ? (r.pay_journal_id ? 'paid' : 'unpaid') : r.status)
