<script setup>
import { Check, SearchBox } from '@/components/ui'

/** Search and "show inactive" of a sheet from useSheet(). What the page adds goes between them. */
const { sheet } = defineProps({ sheet: Object })
function find(text) {
  sheet.search = text
  sheet.offset = 0
}
</script>

<template>
  <SearchBox :model-value="sheet.search" placeholder="Search by name or code" @update:model-value="find" />
  <slot />
  <Check v-model="sheet.inactive" label="Show inactive" />
</template>
