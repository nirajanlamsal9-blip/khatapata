<script setup>
import { onMounted, ref } from 'vue'
import Code from '@/components/auth/Code.vue'
import Frame from '@/components/auth/Frame.vue'
import OtpForm from '@/components/auth/OtpForm.vue'
import Password from '@/components/auth/Password.vue'
import { Button, Empty, Field, Loading } from '@/components/ui'
import { api, send, useAction } from '@/lib'
import { hashToken } from '@/lib/login.js'
import { ROLES } from '@/shared/permissions.js'

const token = hashToken()
const info = ref(null)
const err = ref(null)
const f = ref({ name: '', password: '', code: '' })
const need = ref(false)
const otp = ref(null)
const [go, busy] = useAction()

onMounted(async () => {
  try {
    info.value = await api('/auth/invite', { method: 'POST', body: { token } })
  } catch (e) {
    err.value = e
  }
})
// Once the invite is accepted the server opens the books of that company.
async function join() {
  const r = await send('/auth/invite/accept', 'post', { token, ...f.value, code: f.value.code || null })
  if (r.need_code) need.value = true
  else if (r.need_otp) otp.value = r
}
</script>

<template>
  <Frame v-if="err" title="Invite">
    <Empty :title="err.message">
      <template #action>
        <Button to="/">Go to login</Button>
      </template>
    </Empty>
  </Frame>
  <Loading v-else-if="!info" />
  <Frame v-else-if="otp" title="Check your email"><OtpForm :start="otp" /></Frame>
  <Frame v-else :title="`Join ${info.company}`">
    <p>You are invited as <strong>{{ ROLES[info.role].label }}</strong> with {{ info.email }}. <template v-if="info.existing">Enter your usual password to join.</template></p>
    <form @submit.prevent="go(join)">
      <Field v-if="!info.existing" label="Your name">
        <input v-focus required autocomplete="name" v-model="f.name" />
      </Field>
      <Password :fresh="!info.existing" v-model="f.password" />
      <Code v-if="need" v-model="f.code" />
      <Button type="submit" kind="primary big" :busy="busy">Join the team</Button>
    </form>
  </Frame>
</template>
