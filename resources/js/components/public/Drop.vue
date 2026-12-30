<script setup>
import { ref, useTemplateRef } from 'vue'
import { Icon, Pop } from '@/components/ui'

/** A menu of the bar at the top. A class given to it goes to the panel that opens. */
defineOptions({ inheritAttrs: false })
defineProps({ label: String, tone: String })
const open = ref(false)
const b = useTemplateRef('b')
const choose = e => e.target.closest('a') && (open.value = false)
</script>

<template>
  <button ref="b" type="button" :class="tone" :aria-expanded="open" @click="open = !open">{{ label }}<Icon name="down" :size="16" /></button>
  <Pop v-if="open" :anchor="b" width="auto" class="drop" v-bind="$attrs" @close="open = false">
    <div @click="choose"><slot /></div>
  </Pop>
</template>
