<script setup>
import { onBeforeUnmount, ref, watch } from 'vue'
import Icon from './Icon.vue'

defineProps({ placeholder: { type: String, default: 'Search' } })
const value = defineModel({ type: String })
const text = ref(value.value)
let wait
watch(text, t => {
  clearTimeout(wait)
  wait = setTimeout(() => (value.value = t), 250)
})
onBeforeUnmount(() => clearTimeout(wait))
</script>

<template>
  <div class="search-box"><Icon name="search" :size="18" /><input v-model="text" type="search" :placeholder="placeholder" :aria-label="placeholder" /></div>
</template>
