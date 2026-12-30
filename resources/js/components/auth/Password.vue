<script setup>
import { ref } from 'vue'
import PasswordTicks from '@/components/auth/PasswordTicks.vue'
import { Field } from '@/components/ui'
import { PASSWORD_PATTERN } from '@/shared/password.js'

const { label = 'Password' } = defineProps({ fresh: Boolean, label: String })
const password = defineModel()
const see = ref(false)
</script>

<template>
  <Field :label="label">
    <div class="reveal">
      <input
        :type="see ? 'text' : 'password'"
        required
        :pattern="fresh ? PASSWORD_PATTERN : undefined"
        :title="fresh ? 'At least 10 characters, with a small letter, a capital letter, a number and a symbol' : undefined"
        maxlength="200"
        :autocomplete="fresh ? 'new-password' : 'current-password'"
        v-model="password"
      />
      <button type="button" @click="see = !see">{{ see ? 'Hide' : 'Show' }}</button>
    </div>
  </Field>
  <PasswordTicks v-if="fresh" :value="password" />
</template>
