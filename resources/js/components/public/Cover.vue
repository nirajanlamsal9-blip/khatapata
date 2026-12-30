<script setup>
import { Icon } from '@/components/ui'
import { LOOKS } from '@/lib/blog.js'
import { KINDS } from '@/lib/kinds.js'

defineProps({ look: null, big: Boolean })
</script>

<template>
  <span class="post-cover" :class="{ big }" :style="{ background: KINDS[LOOKS[look][2]][5] }" aria-hidden="true">
    <Icon :name="LOOKS[look][0]" :size="big ? 72 : 46" />
  </span>
</template>
