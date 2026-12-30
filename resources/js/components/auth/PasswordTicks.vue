<script setup>
import { Icon } from '@/components/ui'
import { PASSWORD_RULES } from '@/shared/password.js'

/** The rules for a new password, each ticked once it is met. */
defineProps(['value'])
</script>

<template>
  <ul class="pw-ticks" aria-label="The password needs">
    <li v-for="[l, ok] in PASSWORD_RULES" :key="l" :class="{ met: ok(value) }"><Icon :name="ok(value) ? 'check' : 'x'" :size="15" />{{ l }}<span class="sr">{{ ok(value) ? ', done' : ', still needed' }}</span></li>
  </ul>
</template>
