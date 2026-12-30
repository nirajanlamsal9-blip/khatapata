<script setup>
import Star from '@/components/organizations/Star.vue'
import { Field } from '@/components/ui'
import { INDUSTRIES } from '@/shared/industries.js'

defineProps({ must: Boolean })
const industry = defineModel()
</script>

<template>
  <Field>
    <template #label><Star v-if="must" />Industry</template>
    <select :required="must" v-model="industry">
      <option value="">{{ must ? 'Choose one' : 'Not set' }}</option>
      <option v-for="i in INDUSTRIES" :key="i">{{ i }}</option>
    </select>
  </Field>
</template>
