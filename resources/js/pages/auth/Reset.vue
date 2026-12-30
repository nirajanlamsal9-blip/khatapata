<script setup>
import { ref } from 'vue'
import Frame from '@/components/auth/Frame.vue'
import Password from '@/components/auth/Password.vue'
import { Button } from '@/components/ui'
import { send, useAction } from '@/lib'
import { hashToken } from '@/lib/login.js'

const token = hashToken(), password = ref('')
const [go, busy] = useAction()
</script>

<template>
  <Frame title="Set a new password">
    <form @submit.prevent="go(() => send('/auth/reset', 'post', { token, password }), 'Password changed. Log in with the new one')">
      <Password fresh label="New password" v-model="password" />
      <Button type="submit" kind="primary big" :busy="busy">Save password</Button>
    </form>
  </Frame>
</template>
