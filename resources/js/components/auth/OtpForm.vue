<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import { Button, Check, Field } from '@/components/ui'
import { send, useAction } from '@/lib'

/** The emailed one-time code, for sign-up, new devices and confirming an address. */
const { start } = defineProps({ start: Object, back: Boolean })
const emit = defineEmits(['done', 'back'])
const code = ref('')
const trust = ref(true)
const left = ref(start.wait)
const sent = ref(start.emailed)
const [go, busy] = useAction()
let last = ''

async function check(v) {
  if (last === v) return
  last = v
  await go(async () => {
    try {
      emit('done', await send('/auth/otp', 'post', { challenge: start.challenge, code: v, trust: trust.value }))
    } catch (e) {
      code.value = last = ''
      throw e
    }
  })
}
function type(e) {
  code.value = e.target.value = e.target.value.replace(/\D/g, '').slice(0, 6)
  if (code.value.length === 6) check(code.value)
}
async function resend() {
  const r = await send('/auth/otp/resend', 'post', { challenge: start.challenge })
  sent.value = r.emailed
  left.value = r.wait
}

let clock
onMounted(() => (clock = setInterval(() => left.value > 0 && left.value--, 1000)))
onUnmounted(() => clearInterval(clock))
</script>

<template>
  <form @submit.prevent="check(code)">
    <p>
      <template v-if="sent">We sent a 6-digit code to <strong>{{ start.email }}</strong>. It works for 10 minutes. Look in the spam folder too.</template>
      <template v-else-if="start.mail_on">The email to <strong>{{ start.email }}</strong> could not be sent. Ask the person who runs this app for help, or try again.</template>
      <template v-else>Email is not set up on this app yet. The code for <strong>{{ start.email }}</strong> is in the file storage/logs/mail.log on the computer that runs the app.</template>
    </p>
    <Field label="Code">
      <input
        v-focus
        class="otp"
        required
        inputmode="numeric"
        autocomplete="one-time-code"
        pattern="\d{6}"
        maxlength="6"
        title="6 digits"
        placeholder="000000"
        :value="code"
        @input="type"
      />
    </Field>
    <Check v-if="start.kind === 'login'" v-model="trust" label="Remember this device for 30 days" hint="Only on a computer or phone that is yours." />
    <Button type="submit" kind="primary big" :busy="busy">Confirm code</Button>
    <p class="otp-more">
      <span v-if="left > 0">New code in {{ left }} seconds</span>
      <button
        v-else
        type="button"
        class="link"
        @click="go(resend, 'New code sent')"
      >Send a new code</button>
      <button v-if="back" type="button" class="link" @click="emit('back')">Start again</button>
    </p>
  </form>
</template>
