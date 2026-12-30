<script setup>
import { computed, ref, watch } from 'vue'
import { helperIs, openChat } from '@/components/chat'
import { Ask, Button, Check, Field, Panel } from '@/components/ui'
import { send, useAction } from '@/lib'

const { settings: s } = defineProps({ settings: Object })
const f = ref({ key: '', on: true, limit: 300 })
const ask = ref(false)
const [go, busy] = useAction()
watch(() => s, now => {
  f.value = { key: '', on: now.on, limit: now.limit }
  helperIs(now.has_key && now.on)
}, { immediate: true })
const live = computed(() => s.has_key && s.on)
const save = () => send('/platform/assistant', 'put', { ...f.value, key: f.value.key || null })
const remove = async () => {
  await send('/platform/assistant/key', 'delete')
  ask.value = false
}
</script>

<template>
    <Panel title="AI helper">
      <template #action>
        <span class="status" :class="live ? 'ok' : 'warn'">{{ live ? 'AI is answering' : 'Built-in guide is answering' }}</span>
      </template>
      <p>The chat on your website and in the app always works. Without a key it answers from a built-in guide, in English. With a key, Claude answers in full sentences, also in Nepali.</p>
      <p v-if="s.last_error" class="note bad">The last question could not reach the AI, so the guide answered: {{ s.last_error }}</p>
      <form class="stack" @submit.prevent="go(save, 'AI helper saved')">
        <Field
          :label="s.has_key ? `API key (saved, ends in ${s.ends})` : 'API key'"
          hint="Paste it here only. It is kept scrambled and never shown again. A short test runs when you save."
        >
          <input v-model="f.key" type="password" autocomplete="off" :placeholder="s.has_key ? 'Leave empty to keep the saved key' : 'sk-ant-…'" />
        </Field>
        <Field label="Most AI answers in one day" :hint="`Protects you from a large bill. Used today: ${s.used}. After this number the built-in guide answers.`">
          <input type="number" min="0" max="100000" required :value="f.limit" @input="f = { ...f, limit: Math.max(0, parseInt($event.target.value) || 0) }" />
        </Field>
        <Check v-model="f.on" label="Let the AI answer" />
        <div class="actions">
          <Button v-if="s.has_key" icon="bin" @click="ask = true">Remove key</Button>
          <Button @click="openChat()">Try the chat</Button>
          <Button type="submit" kind="primary" :busy="busy">Save</Button>
        </div>
      </form>
    </Panel>
    <Panel title="How to get a key">
      <ol class="sheet-steps">
        <li>Open <a href="https://platform.claude.com" target="_blank" rel="noopener noreferrer">platform.claude.com</a> and make an account. It is separate from a Claude chat subscription.</li>
        <li>Add a small amount of credit under Billing, and set a monthly limit there too.</li>
        <li>Under API keys, create a key and copy it.</li>
        <li>Paste it above and press Save.</li>
      </ol>
    </Panel>
    <Ask
      v-if="ask"
      title="Remove the key?"
      text="The built-in guide answers from now on. Also delete the key on platform.claude.com if you do not need it."
      danger
      action="Remove key"
      :yes="remove"
      @close="ask = false"
    />
</template>
