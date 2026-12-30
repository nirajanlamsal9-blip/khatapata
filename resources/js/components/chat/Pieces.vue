<script setup>
import { Link } from '@inertiajs/vue3'
import { chat, pieces } from './chat.js'

defineProps({ text: String })
const close = to => (to.includes('#') || innerWidth < 700) && (chat.open = false)
</script>

<template>
  <template v-for="(p, i) in pieces(text)" :key="i"><strong v-if="p.bold">{{ p.bold }}</strong><a v-else-if="p.to?.includes('#')" :href="p.to" @click="close(p.to)">{{ p.text }}</a><Link v-else-if="p.to" :href="p.to" @click="close(p.to)">{{ p.text }}</Link><template v-else>{{ p.text }}</template></template>
</template>
