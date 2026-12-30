<script setup>
import { Icon } from '@/components/ui'

defineProps(['list'])
</script>

<template>
  <a v-for="[to, t, d, icon] in list" :key="to" :href="to">
    <span v-if="icon" class="disc a"><Icon :name="icon" :size="20" /></span>
    <span><strong>{{ t }}</strong><small>{{ d }}</small></span>
  </a>
</template>
