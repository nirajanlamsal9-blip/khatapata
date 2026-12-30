import { computed, reactive } from 'vue'
import { api } from '@/lib'

/** The helper chat. One conversation is shared by the panel, the landing page and the app until the page is reloaded. */
export const chat = reactive({ list: [], busy: false, open: false, ai: undefined, more: false })

/** Its name says "AI" only when an AI really answers. */
export const helperName = computed(() => (chat.ai ? 'Khata AI' : 'Khata helper'))
let asked
export const learn = () => (asked ??= api('/assistant').then(r => (chat.ai = r.ai), () => (asked = null)))
/** After the super admin saves or removes the key. */
export const helperIs = ai => (chat.ai = ai)

export function openChat(question) {
  chat.open = true
  if (question) ask(question)
}
export async function ask(text) {
  const t = text.trim()
  if (!t || chat.busy) return
  const mine = { role: 'user', text: t }
  chat.list.push(mine)
  chat.busy = true
  try {
    const messages = chat.list.filter(m => !m.bad).slice(-9)
    const r = await api('/assistant', { method: 'POST', body: { messages } })
    chat.list.push({ role: 'assistant', text: r.text })
  } catch (e) {
    chat.list.at(-1).bad = true
    chat.list.push({ role: 'assistant', text: e.message, bad: true })
  } finally {
    chat.busy = false
  }
}

/** The answer as blocks: [['p', text], ['ul', [text]], ['ol', [text]]] */
export function blocks(text) {
  const out = []
  let list = null
  for (const raw of text.split('\n')) {
    const t = raw.trim(), item = t.match(/^(?:[-*•]|(\d+)[.)])\s+(.*)$/)
    if (item) {
      const kind = item[1] ? 'ol' : 'ul'
      if (list?.[0] !== kind) out.push((list = [kind, []]))
      list[1].push(item[2])
    } else if (t) {
      list = null
      out.push(['p', t.replace(/^#+\s*/, '')])
    }
  }
  return out
}
/** **bold** and [links](/to). Only pages of this site become links. */
export const pieces = text =>
  text.split(/(\*\*[^*]+\*\*|\[[^\]]+\]\([^)\s]+\))/).filter(Boolean).map(part => {
    const bold = part.match(/^\*\*(.+)\*\*$/), link = part.match(/^\[([^\]]+)\]\(([^)\s]+)\)$/)
    if (bold) return { bold: bold[1] }
    if (!link) return { text: part }
    return /^\/(?!\/)[\w\-./#?=&]*$/.test(link[2]) ? { text: link[1], to: link[2] } : { text: link[1] }
  })
