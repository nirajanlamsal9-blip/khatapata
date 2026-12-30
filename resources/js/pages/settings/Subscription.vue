<script setup>
import { computed } from 'vue'
import PlanCards from '@/components/plans/PlanCards.vue'
import { Button, Page } from '@/components/ui'
import { useAction, useApp, useCompanyApi, useDate } from '@/lib'
import { FEATURE_NAMES } from '@/shared/access.js'
import { PLANS } from '@/shared/plans.js'

const { usage } = defineProps(['usage'])
const { me, company } = useApp()
const d = useDate()
const call = useCompanyApi()
const [go, busy] = useAction()
const p = computed(() => usage.plan)
const mine = id => !p.value.trial && p.value.key === id
const ask = (plan, words) => go(() => call('/ask-plan', { method: 'POST', body: { plan } }), words)
const about = computed(() => {
  if (p.value.trial) return `Free trial of Premium until ${d(p.value.trial_ends, true)}. After that you move to Free, and nothing is deleted.`
  if (p.value.ended) return `Your ${p.value.ended} plan ended on ${d(p.value.until, true)}, so you are on Free. Nothing is deleted. Ask below to renew.`
  return `You are on ${p.value.label}${p.value.until ? ` until ${d(p.value.until, true)}` : ''}. ${(usage.storage / 1e6).toFixed(1)} MB of 1 GB file space used.`
})
</script>

<template>
  <Page title="Subscription" :sub="about">
    <PlanCards :current="p.trial ? null : p.key">
      <template #action="{ id }">
        <span v-if="mine(id) && !(id !== 'free' && p.until)" class="status ok">Your plan</span>
        <template v-else-if="id !== 'free'">
          <span v-if="usage.wanted === id" class="status warn">Asked for. We will contact you</span>
          <Button v-else-if="mine(id)" :busy="busy" @click="ask(id, 'We got your request to renew')">Ask to renew</Button>
          <Button v-else :busy="busy" @click="ask(id, `We got your request for ${PLANS[id].label}`)">Ask for {{ PLANS[id].label }}</Button>
        </template>
      </template>
    </PlanCards>
    <p v-if="usage.off.length > 0" class="note">Not switched on for your kind of business: {{ usage.off.map(k => FEATURE_NAMES[k]).join(', ') }}. <a v-if="me.support" :href="`mailto:${me.support}?subject=${encodeURIComponent(`Features for ${company.name}`)}`">Ask us to add them</a><template v-else>Contact the person who runs this Khatapataapp to add them.</template></p>
    <p v-if="me.support" class="note">Questions about payment? <a :href="`mailto:${me.support}`">{{ me.support }}</a></p>
  </Page>
</template>
