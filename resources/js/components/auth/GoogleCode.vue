<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import Code from '@/components/auth/Code.vue'
import Frame from '@/components/auth/Frame.vue'
import { Button } from '@/components/ui'
import { send, useAction } from '@/lib'

const code = ref('')
const [go, busy] = useAction()
</script>

<template>
  <Frame title="Two-step login">
    <p>Google knows who you are. One more step: the code from your authenticator app.</p>
    <form @submit.prevent="go(() => send('/auth/google/code', 'post', { code }))">
      <Code v-model="code" />
      <Button type="submit" kind="primary big" :busy="busy">Log in</Button>
    </form>
    <p><Link href="/login">Start again</Link></p>
  </Frame>
</template>
