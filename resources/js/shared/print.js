// How bills look on paper. The choices live in resources/data/print.json, which the server checks against.
import data from '../../data/print.json'

export const TEMPLATES = data.templates
export const HEADINGS = data.headings
export const COPIES = data.copies
export const printOf = company => { try { return { ...data.defaults, ...JSON.parse(company.print || '{}') } } catch { return data.defaults } }
