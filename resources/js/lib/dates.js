import { AD_MONTHS, BS_MONTHS, addDays, adToBs, bsMonthRange, fiscalYear, fiscalYearOf, parts, todayAd } from '@/shared/nepali-date.js'
import { dateMode } from './app.js'

export function showDate(iso, mode, long) {
  if (!iso) return ''
  let s = iso; if (mode === 'BS') try { s = adToBs(iso) } catch { return iso }
  if (!long) return s
  const [y, m, d] = parts(s); return `${d} ${(mode === 'BS' ? BS_MONTHS : AD_MONTHS)[m - 1]} ${y}`
}
/** A date in the calendar that is picked at the top of the page. */
export const useDate = () => (iso, long) => showDate(iso, dateMode.value, long)
export const showTime = ms => new Date(ms + 345 * 60000).toISOString().slice(11, 16)

export function presets(today = todayAd()) {
  const fy = fiscalYear(today), [y, m] = parts(adToBs(today)), prev = m === 1 ? [y - 1, 12] : [y, m - 1], last = fiscalYearOf(fy.startYear - 1), th = bsMonthRange(y, m), pm = bsMonthRange(...prev)
  return [
    { key: 'fytd', label: 'This fiscal year to date', from: fy.start, to: today }, { key: 'today', label: 'Today', from: today, to: today },
    { key: 'week', label: 'Last 7 days', from: addDays(today, -6), to: today }, { key: 'month', label: `This month (${BS_MONTHS[m - 1]})`, from: th.start, to: today },
    { key: 'last', label: `Last month (${BS_MONTHS[prev[1] - 1]})`, from: pm.start, to: pm.end }, { key: 'fy', label: `Full year ${fy.label}`, from: fy.start, to: fy.end }, { key: 'lastfy', label: `Last year ${last.label}`, from: last.start, to: last.end }
  ]
}
