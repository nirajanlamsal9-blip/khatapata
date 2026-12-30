<script setup>
import { computed } from 'vue'
import { ask, chat } from './chat.js'
import { READY } from './ready.js'

const { inside } = defineProps({ inside: Boolean })
const sets = computed(() => READY[inside ? 'app' : 'site'])
const first = computed(() => [...sets.value[0][1], ...(chat.ai && !inside ? ['VAT report kasari nikalne?'] : [])])
function choose(q) {
  chat.more = false
  ask(q)
}
</script>

<template>
  <div v-if="!chat.list.length || chat.more" class="chat-ready">
    <div v-if="!chat.list.length" class="chat-first"><button v-for="q in first" :key="q" type="button" :disabled="chat.busy" @click="choose(q)">{{ q }}</button></div>
    <template v-if="chat.more">
      <div v-for="[title, questions] in sets.slice(1)" :key="title">
        <h3>{{ title }}</h3>
        <div class="chat-first"><button v-for="q in questions" :key="q" type="button" :disabled="chat.busy" @click="choose(q)">{{ q }}</button></div>
      </div>
    </template>
    <button v-else type="button" class="link" @click="chat.more = true">More questions</button>
  </div>
</template>
