// Questions people ask. The list is in resources/data/faq.json; the helper chat knows them all, the landing page shows a few.
import data from '../../data/faq.json'

export const PAGE_FAQ = data.questions.filter(([q]) => data.on_page.includes(q))
