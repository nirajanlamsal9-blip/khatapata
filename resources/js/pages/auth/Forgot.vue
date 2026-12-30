<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import Frame from '@/components/auth/Frame.vue'
import { Button, Field } from '@/components/ui'
import { send, useAction } from '@/lib'

const email = ref('')
const sent = ref(null)
const [go, busy] = useAction()
const ask = async () => (sent.value = await send('/auth/forgot', 'post', { email: email.value }))
</script>

<template>
  <Frame title="Forgot your password?">
    <p v-if="sent">
      <template v-if="sent.mail_on">If an account uses <strong>{{ email }}</strong>, a link to set a new password is on its way. It works for one hour.</template>
      <template v-else>Email is not set up on this app yet. If an account uses <strong>{{ email }}</strong>, the link is in the file storage/logs/mail.log on the computer that runs the app.</template>
    </p>
    <form v-else @submit.prevent="go(ask)">
      <Field label="Your email">
        <input v-model="email" v-focus type="email" required autocomplete="username" />
      </Field>
      <Button type="submit" kind="primary big" :busy="busy">Send me a link</Button>
    </form>
    <p><Link href="/login">Back to log in</Link></p>
  </Frame>
</template>
