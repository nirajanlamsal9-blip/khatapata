<script setup>
import { nextTick, onMounted, ref, useTemplateRef, watch } from 'vue'
import { Icon } from '@/components/ui'
import { ask, chat, helperName as name, learn } from './chat.js'
import ReadyQuestions from './ReadyQuestions.vue'
import Said from './Said.vue'

const { focus } = defineProps({ inside: Boolean, focus: Boolean })
const text = ref(''), log = useTemplateRef('log'), input = useTemplateRef('input')

onMounted(() => {
  learn()
  if (focus) input.value.focus({ preventScroll: true })
})
watch(() => [chat.list.length, chat.busy, chat.more], async () => {
  await nextTick()
  if (log.value && (chat.list.length || chat.busy)) log.value.scrollTop = log.value.scrollHeight
}, { immediate: true })

function send() {
  if (chat.busy) return
  ask(text.value)
  text.value = ''
}
</script>

<template>
  <div class="chat">
    <div ref="log" class="chat-log" role="log" aria-live="polite" :aria-label="`Talk with ${name}`">
      <div class="said"><p>Namaste! I am {{ name }}. Ask me how anything in Khatapataapp works{{ chat.ai ? ', in English or Nepali' : '' }}.</p></div>
      <div v-for="(m, i) in chat.list" :key="i" :class="m.role === 'user' ? 'mine' : ['said', { bad: m.bad }]"><p v-if="m.role === 'user'">{{ m.text }}</p><Said v-else :text="m.text" /></div>
      <div v-if="chat.busy" class="said dots" role="status"><i /><i /><i /><span class="sr">Writing an answer</span></div>
      <ReadyQuestions :inside="inside" />
    </div>
    <form @submit.prevent="send">
      <input ref="input" v-model="text" maxlength="600" placeholder="Ask a question" aria-label="Your question" />
      <button type="submit" class="chat-send" aria-label="Send" :disabled="chat.busy || !text.trim()"><Icon name="send" :size="19" /></button>
    </form>
    <button v-if="chat.list.length && !chat.more" type="button" class="link chat-more" @click="chat.more = true">More questions</button>
    <small>It can make mistakes, and it cannot see your books. Never type a password here.</small>
  </div>
</template>
