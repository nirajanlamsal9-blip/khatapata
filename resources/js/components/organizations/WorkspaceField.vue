<script setup>
import Star from '@/components/organizations/Star.vue'
import { Field } from '@/components/ui'

defineProps({ must: Boolean })
const slug = defineModel()
const host = location.host
</script>

<template>
  <Field class="w-all" hint="The short link your team opens to reach these books. 5 to 20 letters or numbers.">
    <template #label><Star v-if="must" />Workspace name</template>
    <span class="joined">
      <em>{{ host }}/w/</em>
      <input
        :required="must"
        pattern="[A-Za-z0-9]{5,20}"
        title="5 to 20 letters or numbers"
        maxlength="20"
        placeholder="yourcompany"
        autocapitalize="none"
        :spellcheck="false"
        :value="slug"
        @input="slug = $event.target.value = $event.target.value.toLowerCase().replace(/[^a-z0-9]/g, '')"
      />
    </span>
  </Field>
</template>
