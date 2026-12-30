<script setup>
import { Field } from '@/components/ui'

const code = defineModel()
</script>

<template>
  <Field label="Code from your authenticator app" hint="Lost your phone? Type a recovery code instead.">
    <input v-focus v-model="code" required autocomplete="one-time-code" maxlength="40" />
  </Field>
</template>
