// Bikram Sambat <-> AD conversion. Dates travel through the app as ISO strings
// (YYYY-MM-DD); AD is what gets stored, BS is derived.
//
// Month lengths for BS 2000-2090 are in resources/data/calendar.json (the server reads the same file),
// one string per year, each digit = days - 29.
// Cross-checked against four published libraries: all agree for 2000-2084.
// From 2085 on the official patro is not published yet, so those years are the
// majority prediction. Update them here when the Panchanga Committee publishes.
import calendar from '../../data/calendar.json'

const TABLE = calendar.months
const START_YEAR = 2000
const EPOCH = Date.UTC(1943, 3, 14) // 2000-01-01 BS
const DAY = 86400000
export const MIN_BS = START_YEAR
export const MAX_BS = START_YEAR + TABLE.length - 1

export const BS_MONTHS = ['Baisakh', 'Jestha', 'Ashadh', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra']
export const BS_MONTHS_NP = ['बैशाख', 'जेठ', 'असार', 'साउन', 'भदौ', 'असोज', 'कात्तिक', 'मंसिर', 'पुस', 'माघ', 'फागुन', 'चैत']
export const AD_MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']

const yearStart = [0]
for (const row of TABLE) yearStart.push(yearStart.at(-1) + [...row].reduce((s, d) => s + 29 + +d, 0))

const p2 = n => String(n).padStart(2, '0')
export const iso = (y, m, d) => `${y}-${p2(m)}-${p2(d)}`
export const parts = s => s.split('-').map(Number)

export function daysInBsMonth(y, m) {
  const row = TABLE[y - START_YEAR]
  if (!row || m < 1 || m > 12) throw new RangeError('BS date out of range')
  return 29 + +row[m - 1]
}

/** True for a real calendar date in AD that this table can also express in BS. */
export function isValidAd(s) {
  if (typeof s !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(s)) return false
  const [y, m, d] = parts(s)
  const t = Date.UTC(y, m - 1, d)
  if (new Date(t).toISOString().slice(0, 10) !== s) return false
  const n = (t - EPOCH) / DAY
  return n >= 0 && n < yearStart.at(-1)
}
export function isValidBs(s) {
  if (typeof s !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(s)) return false
  const [y, m, d] = parts(s)
  return y >= MIN_BS && y <= MAX_BS && m >= 1 && m <= 12 && d >= 1 && d <= daysInBsMonth(y, m)
}

export function adToBs(s) {
  if (!isValidAd(s)) throw new RangeError(`Date out of range: ${s}`)
  const [y, m, d] = parts(s)
  let n = (Date.UTC(y, m - 1, d) - EPOCH) / DAY
  let i = Math.min(Math.floor(n / 365.25), TABLE.length - 1)
  while (yearStart[i] > n) i--
  while (yearStart[i + 1] <= n) i++
  n -= yearStart[i]
  let month = 0
  while (n >= 29 + +TABLE[i][month]) n -= 29 + +TABLE[i][month++]
  return iso(START_YEAR + i, month + 1, n + 1)
}

export function bsToAd(s) {
  if (!isValidBs(s)) throw new RangeError(`Date out of range: ${s}`)
  const [y, m, d] = parts(s)
  const i = y - START_YEAR
  let n = yearStart[i] + d - 1
  for (let k = 0; k < m - 1; k++) n += 29 + +TABLE[i][k]
  return new Date(EPOCH + n * DAY).toISOString().slice(0, 10)
}

export const addDays = (s, n) => new Date(Date.parse(s) + n * DAY).toISOString().slice(0, 10)
export const diffDays = (a, b) => Math.round((Date.parse(a) - Date.parse(b)) / DAY)

/** Today's date in Nepal, whatever the server's clock zone is. */
export const todayAd = (now = Date.now()) => new Date(now + 345 * 60000).toISOString().slice(0, 10)

/** Nepal's fiscal year runs 1 Shrawan to the end of Ashadh. */
export function fiscalYear(ad) {
  const [y, m] = parts(adToBs(ad))
  const s = m >= 4 ? y : y - 1
  return fiscalYearOf(s)
}
export function fiscalYearOf(s) {
  return {
    startYear: s,
    label: `${s}/${p2((s + 1) % 100)}`,
    start: bsToAd(iso(s, 4, 1)),
    end: bsToAd(iso(s + 1, 3, daysInBsMonth(s + 1, 3)))
  }
}
/** The twelve BS months of the fiscal year that starts in BS year s. */
export const fiscalMonths = s => Array.from({ length: 12 }, (_, i) => {
  const y = i < 9 ? s : s + 1, m = ((i + 3) % 12) + 1
  return { key: `${y}-${p2(m)}`, label: BS_MONTHS[m - 1], ...bsMonthRange(y, m) }
})
export const bsMonthRange = (y, m) => ({ start: bsToAd(iso(y, m, 1)), end: bsToAd(iso(y, m, daysInBsMonth(y, m))) })
