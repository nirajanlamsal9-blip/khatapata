<script setup>
import { computed } from 'vue'
import { useDate } from '@/lib'
import { cellText } from './cell-text.js'

/** One value of a table, written the way its type wants. */
const { column, row } = defineProps({ column: Object, row: Object })
const d = useDate()
const v = computed(() => row[column.key])
const text = computed(() => cellText(column, row, d))
</script>

<template>
  <span v-if="column.type === 'status'" class="status" :class="v === 'OK' ? 'ok' : 'warn'">{{ v }}</span>
  <span v-else-if="column.tone?.(row)" :class="column.tone(row)">{{ text }}</span>
  <template v-else>{{ text }}</template>
</template>
