<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import Code from '@/components/auth/Code.vue'
import Frame from '@/components/auth/Frame.vue'
import GoogleButton from '@/components/auth/GoogleButton.vue'
import GoogleCode from '@/components/auth/GoogleCode.vue'
import OtpForm from '@/components/auth/OtpForm.vue'
import Password from '@/components/auth/Password.vue'
import TryDemo from '@/components/auth/TryDemo.vue'
import { Button, Field } from '@/components/ui'
import { send, useAction, useApp } from '@/lib'
import { GOOGLE } from '@/lib/login.js'

const { why } = defineProps(['why'])
const { me } = useApp()
const f = ref({ email: '', password: '', code: '' })
const need = ref(false)
const otp = ref(null)
const [go, busy] = useAction()

// When nothing more is needed the server answers with the list of organizations.
async function login() {
  const r = await send('/auth/login', 'post', { ...f.value, code: f.value.code || null })
  if (r.need_code) need.value = true
  else if (r.need_otp) otp.value = r
}
</script>

<template>
  <GoogleCode v-if="why === 'code'" />
  <Frame v-else-if="otp" title="Check your email"><OtpForm :start="otp" back @back="otp = null" /></Frame>
  <Frame v-else title="Log in">
    <p v-if="GOOGLE[why]" class="note bad" role="alert">{{ GOOGLE[why] }}</p>
    <GoogleButton>Log in with Google</GoogleButton>
    <form @submit.prevent="go(login)">
      <Field label="Email"><input v-focus type="email" required autocomplete="username" v-model="f.email" /></Field>
      <Password v-model="f.password" />
      <Code v-if="need" v-model="f.code" />
      <Button type="submit" kind="primary big" :busy="busy">Log in</Button>
    </form>
    <p><Link href="/forgot">Forgot your password?</Link></p>
    <p v-if="me.signups !== false">New here? <Link href="/signup">Create your account</Link></p>
    <TryDemo />
  </Frame>
</template>
