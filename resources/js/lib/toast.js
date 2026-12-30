import { ref } from 'vue'

/** Short messages at the bottom of the screen. components/ui/Toasts.vue draws them. */
export const toasts = ref([])
export function toast(text, bad = false) {
  const t = { text, bad, id: Math.random() }
  toasts.value = [...toasts.value.slice(-2), t]
  setTimeout(() => (toasts.value = toasts.value.filter(x => x.id !== t.id)), bad ? 7000 : 3500)
}

/** Runs a save, shows what went wrong, and blocks double clicks. const [go, busy] = useAction() */
export function useAction() {
  const busy = ref(false)
  async function go(work, done) {
    if (busy.value) return
    busy.value = true
    try {
      const result = await work()
      if (done) toast(done)
      return result
    } catch (e) {
      toast(e.message, true)
    } finally {
      busy.value = false
    }
  }
  return [go, busy]
}
