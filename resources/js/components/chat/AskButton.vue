<script setup>
import { Icon } from '@/components/ui'
import { chat, helperName as name } from './chat.js'
</script>

<!-- Inside the app: a button in the bar at the top -->
<template>
  <button type="button" class="btn ask-ai" :title="`Ask ${name}`" :aria-label="`Ask ${name}`" @click="chat.open = !chat.open"><Icon name="spark" :size="18" /><span>Ask</span></button>
</template>
