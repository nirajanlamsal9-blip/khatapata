<script setup>
import { onMounted, onUnmounted, ref, useTemplateRef, watch } from 'vue'
import { Icon, Pop } from '@/components/ui'
import { nav, qs, useCompanyApi } from '@/lib'

/** Finds customers, items, bills and pages, from anywhere. */
const call = useCompanyApi()
const box = useTemplateRef('box'), input = useTemplateRef('input')
const q = ref(''), hits = ref(null), at = ref(0)

watch(q, (text, _, onCleanup) => {
  if (text.trim().length < 2) return (hits.value = null)
  let live = true
  const wait = setTimeout(async () => {
    const found = await call('/search' + qs({ q: text.trim() })).catch(() => null)
    if (live && found) [hits.value, at.value] = [found, 0]
  }, 200)
  onCleanup(() => {
    live = false
    clearTimeout(wait)
  })
})

function go(hit) {
  if (!hit) return
  nav(hit.link)
  q.value = ''
  hits.value = null
  input.value.blur()
}
function key(e) {
  if (!hits.value) return
  if (e.key === 'ArrowDown') {
    e.preventDefault()
    at.value = Math.min(at.value + 1, hits.value.length - 1)
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    at.value = Math.max(0, at.value - 1)
  } else if (e.key === 'Enter') go(hits.value[at.value])
  else if (e.key === 'Escape') hits.value = null
}

function shortcut(e) {
  if ((e.ctrlKey || e.metaKey) && (e.key === '/' || e.key === 'k')) {
    e.preventDefault()
    input.value.focus()
  }
}
onMounted(() => addEventListener('keydown', shortcut))
onUnmounted(() => removeEventListener('keydown', shortcut))
</script>

<template>
  <div ref="box" class="find">
    <Icon name="search" :size="18" />
    <input ref="input" v-model="q" type="search" placeholder="Search customers, items, bills" aria-label="Search everything" @keydown="key" />
    <kbd>Ctrl /</kbd>
    <Pop v-if="hits" :anchor="box" class="options" @close="hits = null">
      <ul role="listbox">
        <li v-for="(h, i) in hits" :key="h.link + i" role="option" :aria-selected="i === at" @pointerenter="at = i" @pointerdown.prevent="go(h)"><span>{{ h.title }}</span><small>{{ h.sub }}</small></li>
        <li v-if="!hits.length" class="none">Nothing found for “{{ q }}”</li>
      </ul>
    </Pop>
  </div>
</template>
