<script setup>
import { Button } from '@/components/ui'
import { send, useAction, useApp } from '@/lib'

/** Opens the look-only demo. Shown on the sign-in pages, the landing page and here. */
defineProps({ kind: String })
const { me } = useApp()
const [go, busy] = useAction()
</script>

<template>
  <Button
    v-if="me.demo_on"
    :kind="kind"
    :busy="busy"
    @click="go(() => send('/auth/demo'))"
  >
    <slot>Explore the demo</slot>
  </Button>
</template>
