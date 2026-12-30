<script setup>
import { ref } from 'vue'
import Qr from '@/components/settings/Qr.vue'
import { Button, Field, Modal } from '@/components/ui'
import { send, toast, useAction } from '@/lib'

const emit = defineEmits(['close'])
const step = ref(null)
const codes = ref(null)
const pw = ref('')
const code = ref('')
const [go, busy] = useAction()
const copy = () => navigator.clipboard.writeText(codes.value.join('\n')).then(() => toast('Codes copied'), () => {})
const start = async () => (step.value = await send('/auth/2fa/start', 'post', { password: pw.value }))
const enable = async () => (codes.value = (await send('/auth/2fa/enable', 'post', { code: code.value })).codes)
</script>

<template>
  <Modal title="Turn on two-step login" @close="emit('close')">
    <div v-if="codes">
      <p class="lead">Two-step login is on. Save these recovery codes somewhere safe. Each works once if you lose your phone, and they are not shown again.</p>
      <pre class="codes">{{ codes.join('\n') }}</pre>
      <footer><Button @click="copy">Copy codes</Button><Button kind="primary" @click="emit('close')">I saved them</Button></footer>
    </div>
    <form v-else-if="!step" @submit.prevent="go(start)">
      <Field label="Your password"><input v-model="pw" v-focus type="password" required autocomplete="current-password" /></Field>
      <footer><Button type="submit" kind="primary" :busy="busy">Continue</Button></footer>
    </form>
    <form v-else @submit.prevent="go(enable)">
      <p class="lead">Scan this with Google Authenticator, Microsoft Authenticator or a similar app.</p>
      <Qr :text="step.uri" />
      <p>Or type this key: <code>{{ step.secret.replace(/(.{4})/g, '$1 ') }}</code></p>
      <Field label="6-digit code from the app">
        <input v-model="code" v-focus required inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" />
      </Field>
      <footer><Button type="submit" kind="primary" :busy="busy">Turn on</Button></footer>
    </form>
  </Modal>
</template>
