<script setup>
import { computed, ref, useTemplateRef } from 'vue'
import { Icon, Pop } from '@/components/ui'

/** Tick any number of values. Nothing ticked means all of them. */
const { options } = defineProps({ label: String, options: Array })
const values = defineModel({ type: Array })
const box = useTemplateRef('box')
const open = ref(false)
const q = ref('')
const t = computed(() => q.value.trim().toLowerCase())
const list = computed(() => options.filter(o => o.toLowerCase().includes(t.value)))
const now = computed(() => (!values.value.length ? 'All' : values.value.length === 1 ? values.value[0] : `${values.value.length} selected`))
function onKeydown(e) {
  if (e.key === 'Escape' && open.value) {
    e.preventDefault()
    open.value = false
    q.value = ''
    box.value.focus()
  }
}
</script>

<template>
  <div class="many" @keydown="onKeydown">
    <span>{{ label }}</span>
    <button ref="box" type="button" :aria-label="`Filter by ${label.toLowerCase()}: ${now}`" :aria-expanded="open" :class="{ on: values.length }" @click="open = !open">
      <em>{{ now }}</em>
      <Icon name="down" :size="16" />
    </button>
    <Pop v-if="open" :anchor="box" :width="280" class="options many-pop" @close="open = false; q = ''">
      <input v-if="options.length > 8" v-model="q" v-focus type="search" placeholder="Find" :aria-label="`Find in ${label.toLowerCase()}`" />
      <ul>
        <li v-for="o in list.slice(0, 200)" :key="o">
          <label>
            <input type="checkbox" :checked="values.includes(o)" @change="values = $event.target.checked ? [...values, o] : values.filter(x => x !== o)" />
            <span>{{ o }}</span>
          </label>
        </li>
        <li v-if="!list.length" class="none">Nothing matches</li>
      </ul>
      <button v-if="values.length > 0" type="button" class="new" @click="values = []">Show all</button>
    </Pop>
  </div>
</template>
