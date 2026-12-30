<script setup>
import { computed } from 'vue'
import { Icon } from '@/components/ui'

/** A coloured disc with the bank's initials. The banks' own logos belong to them, so they are not copied here. */
const { name } = defineProps(['name', 'kind'])
const w = computed(() =>
  name
    .replace(/\b(Ltd|Limited|Bank|Bikas|Bikash|Development|International)\b\.?/gi, ' ')
    .trim()
    .split(/\s+/)
    .filter(Boolean)
)
const t = computed(() =>
  /^[A-Z]{2,4}$/.test(w.value[0] ?? '') ? w.value[0] : ((w.value[0]?.[0] ?? 'B') + (w.value[1]?.[0] ?? w.value[0]?.[1] ?? '')).toUpperCase()
)
</script>

<template>
  <span v-if="kind === 'cash'" class="badge cash"><Icon name="wallet" :size="24" /></span>
  <span v-else :class="`badge b${[...name].reduce((s, ch) => (s * 31 + ch.charCodeAt(0)) % 997, 7) % 6}`" aria-hidden="true">{{ t }}</span>
</template>
