<script setup>
import { Icon } from '@/components/ui'
import { chat, helperName as name } from './chat.js'
import ChatPanel from './ChatPanel.vue'
</script>

<!-- Public pages: the round button and its panel -->
<template>
  <div class="help"><button type="button" class="btn primary" :aria-expanded="chat.open" @click="chat.open = !chat.open"><Icon name="spark" :size="19" /><span>Ask {{ name }}</span></button></div>
  <ChatPanel />
</template>
