<script setup>
import { computed, ref, watch } from 'vue'
import Copy from '@/components/super/Copy.vue'
import { Ask, Button, Check, Field, Panel } from '@/components/ui'
import { send, useAction } from '@/lib'

const { settings: s } = defineProps({ settings: Object })
const f = ref({ id: '', secret: '', on: true })
const ask = ref(false)
const [go, busy] = useAction()
watch(() => s, now => (f.value = { id: now.id, secret: '', on: now.on }), { immediate: true })
const live = computed(() => s.id && s.has_secret && s.on)
const save = () => send('/platform/google', 'put', { ...f.value, secret: f.value.secret || null })
const remove = async () => {
  await send('/platform/google', 'delete')
  ask.value = false
}
</script>

<template>
    <Panel title="Log in with Google">
      <template #action>
        <span class="status" :class="live ? 'ok' : 'warn'">{{ live ? 'Button is showing' : 'Button is hidden' }}</span>
      </template>
      <p>Visitors can sign up and log in with their Google account. The button shows on the log in and sign up pages once both values are saved.</p>
      <form class="stack" @submit.prevent="go(save, 'Saved. Now try the button in a private window')">
        <Field label="Client ID"><input v-model="f.id" required autocomplete="off" placeholder="….apps.googleusercontent.com" /></Field>
        <Field :label="s.has_secret ? 'Client secret (saved)' : 'Client secret'" hint="Paste it here only. It is kept scrambled and never shown again.">
          <input v-model="f.secret" type="password" autocomplete="off" :required="!s.has_secret" :placeholder="s.has_secret ? 'Leave empty to keep the saved one' : ''" />
        </Field>
        <Check v-model="f.on" label="Show the Google button" />
        <div class="actions">
          <Button v-if="s.has_secret" icon="bin" @click="ask = true">Remove</Button>
          <Button type="submit" kind="primary" :busy="busy">Save</Button>
        </div>
      </form>
    </Panel>
    <Panel title="How to get them">
      <ol class="sheet-steps">
        <li>Open <a href="https://console.cloud.google.com/auth/clients" target="_blank" rel="noopener noreferrer">Google Cloud, Clients</a>, log in with your Google account and make a project. It is free.</li>
        <li>Fill in the app name, your support email and your domain. Choose External, and publish the app so that everyone can use it.</li>
        <li>Create a client of the type Web application.</li>
        <li>Under Authorized redirect URIs, add exactly this address:<Copy :value="s.redirect" label="Redirect address" /></li>
        <li>Google shows a client ID and a client secret. Paste both above and press Save.</li>
      </ol>
      <p v-if="s.origin.startsWith('http://')" class="note">This is the address of your own computer. Your real domain has another one, so do these steps again after the site is online.</p>
    </Panel>
    <Ask
      v-if="ask"
      title="Remove Google log in?"
      text="The button disappears. People who only used Google can make a password with “Forgot your password?”."
      danger
      action="Remove"
      :yes="remove"
      @close="ask = false"
    />
</template>
