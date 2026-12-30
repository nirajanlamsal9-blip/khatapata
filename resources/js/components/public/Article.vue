<script setup>
import { computed } from 'vue'

/** Plain text to a page: an empty line starts a paragraph, "## " a heading and "- " a list. */
const { text } = defineProps({ text: String })
const parts = computed(() => {
  const out = []
  let list = null
  for (const line of text.split(/\r?\n/).map(l => l.trim())) {
    if (line.startsWith('- ')) {
      if (!list) out.push((list = ['ul', []]))
      list[1].push(line.slice(2))
      continue
    }
    list = null
    if (line.startsWith('## ')) out.push(['h2', line.slice(3)])
    else if (line) out.push(['p', line])
  }
  return out
})
</script>

<template>
  <div class="article">
    <template v-for="([tag, x], i) in parts" :key="i">
      <ul v-if="tag === 'ul'">
        <li v-for="(y, j) in x" :key="j">{{ y }}</li>
      </ul>
      <component :is="tag" v-else>{{ x }}</component>
    </template>
  </div>
</template>
