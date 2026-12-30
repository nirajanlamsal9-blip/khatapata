<script setup>
import { Icon } from '@/components/ui'
import { helperName as name, openChat } from './chat.js'
</script>

<!-- Landing page: the line above the headline -->
<template>
  <button type="button" class="ask-pill" @click="openChat()"><Icon name="spark" :size="16" />New: ask {{ name }} anything<Icon name="right" :size="14" /></button>
</template>
