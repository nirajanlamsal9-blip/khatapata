<script setup>
import { Link } from '@inertiajs/vue3'
import Icon from './Icon.vue'

/** A button, or a link that looks like one when "to" is given. */
defineProps({ kind: { type: String, default: '' }, icon: String, busy: Boolean, disabled: Boolean, to: null })
</script>

<template>
  <Link v-if="to" class="btn" :class="kind" :href="to"><Icon v-if="icon" :name="icon" :size="18" /><slot /></Link>
  <button v-else type="button" class="btn" :class="kind" :disabled="busy || disabled" :aria-busy="busy || undefined"><Icon v-if="icon" :name="icon" :size="18" /><slot /></button>
</template>
