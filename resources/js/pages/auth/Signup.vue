<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import Frame from '@/components/auth/Frame.vue'
import GoogleButton from '@/components/auth/GoogleButton.vue'
import OtpForm from '@/components/auth/OtpForm.vue'
import Password from '@/components/auth/Password.vue'
import TryDemo from '@/components/auth/TryDemo.vue'
import { Button, Field } from '@/components/ui'
import { send, useAction, useApp } from '@/lib'

const { me } = useApp()
const f = ref({ name: '', email: '', password: '' })
const otp = ref(null)
const [go, busy] = useAction()
const create = async () => (otp.value = await send('/auth/signup', 'post', f.value))
</script>

<template>
  <Frame v-if="otp" title="Confirm your email"><OtpForm :start="otp" back @back="otp = null" /></Frame>
  <Frame v-else-if="me.signups === false" title="Sign-ups are closed">
    <p>Ask your company owner for an invite link.</p>
    <p><Link href="/login">Log in</Link></p>
  </Frame>
  <Frame v-else title="Create your account">
    <GoogleButton>Sign up with Google</GoogleButton>
    <form @submit.prevent="go(create)">
      <Field label="Your name">
        <input v-focus required maxlength="100" autocomplete="name" v-model="f.name" />
      </Field>
      <Field label="Email"><input type="email" required autocomplete="username" v-model="f.email" /></Field>
      <Password fresh v-model="f.password" />
      <Button type="submit" kind="primary big" :busy="busy">Create account</Button>
    </form>
    <p>Already have an account? <Link href="/login">Log in</Link></p>
    <TryDemo />
  </Frame>
</template>
