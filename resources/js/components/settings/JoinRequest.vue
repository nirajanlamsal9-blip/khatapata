<script setup>
import { ref } from 'vue'
import { Button } from '@/components/ui'
import { useAction, useCompanyApi } from '@/lib'

/** Someone who typed the company code and waits to be let in. */
const { r } = defineProps({ r: Object, roles: Array })
const call = useCompanyApi()
const role = ref('viewer')
const [go, busy] = useAction()
const answer = (method, words) => go(() => call(`/team/requests/${r.id}`, { method, body: method === 'POST' ? { role: role.value } : undefined }), words)
</script>

<template>
  <div class="join">
    <span><strong>{{ r.name }}</strong><small class="block">{{ r.email }}</small></span>
    <select v-model="role" :aria-label="`Role for ${r.name}`">
      <option v-for="[k, x] in roles" :key="k" :value="k">{{ x.label }}</option>
    </select>
    <Button
      kind="primary small"
      :busy="busy"
      @click="answer('POST', `${r.name} is on the team`)"
    >Accept</Button>
    <Button kind="small" :busy="busy" @click="answer('DELETE', 'Request declined')">Decline</Button>
  </div>
</template>
