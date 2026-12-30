// The first year this app has salary tax rates for. The rates are in resources/data/tax.json; the server works out the salaries.
import tax from '../../data/tax.json'

export const FIRST_TAX_YEAR = Math.min(...Object.keys(tax.salary_tax_bands).map(Number))
