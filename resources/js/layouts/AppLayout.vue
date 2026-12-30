<script setup>
import { computed, onErrorCaptured, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { ChatPanel } from '@/components/chat'
import { Button, Empty } from '@/components/ui'
import { diffDays, logout, todayAd, useApp } from '@/lib'
import OrgFrame from './OrgFrame.vue'
import SideMenu from './SideMenu.vue'
import TopBar from './TopBar.vue'

/** The frame around every screen of an open company. Someone without a company gets the plain frame. */
const page = usePage()
const { company, me, allowed } = useApp()
const path = computed(() => page.url.split('?')[0])
const menu = ref(false), broken = ref(false)
watch(path, () => {
  menu.value = false
  broken.value = false
})
onErrorCaptured((error, _, where) => {
  console.error(error)
  if (/render|setup/.test(where)) broken.value = true // a mistake in one screen must not take the menu away
  return false
})

/** A line for owners when the plan they pay for is about to end, or has ended. */
const news = computed(() => {
  if (!company.value) return ''
  const plan = company.value.plan
  if (!allowed('admin') || company.value.suspended) return ''
  if (plan.ended) return `Your ${plan.ended} plan has ended, so you are on Free. Nothing is deleted.`
  const days = plan.until ? diffDays(plan.until, todayAd()) : 99
  return days <= 7 ? `Your ${plan.label} plan ends ${days <= 0 ? 'today' : days === 1 ? 'tomorrow' : `in ${days} days`}.` : ''
})
const reload = () => location.reload()
</script>

<template>
  <main v-if="!me.id" id="main"><slot /></main>
  <OrgFrame v-else-if="path === '/super' || !company">
    <template #action><Button to="/organizations">My organizations</Button></template>
    <slot />
  </OrgFrame>
  <div v-else class="shell" :class="{ rail: path.startsWith('/reports/'), bare: path === '/pos' }">
    <a class="skip" href="#main">Skip to content</a>
    <SideMenu :open="menu" @close="menu = false" />
    <div v-if="menu" class="scrim" @click="menu = false" />
    <div class="body">
      <TopBar @menu="menu = !menu" />
      <ChatPanel inside />
      <main id="main" tabindex="-1">
        <div v-if="me.demo" class="banner demo-bar">
          <span>You are looking at sample books. Open anything you like; nothing can be saved.</span>
          <Button kind="small primary" @click="logout('/signup')">Create my own account</Button>
        </div>
        <div v-if="news" class="banner demo-bar">
          <span>{{ news }}</span>
          <Button kind="small primary" to="/settings/subscription">Renew</Button>
        </div>
        <div v-if="company.suspended" class="banner">This company is paused. You can look at the books, but not change them.</div>
        <Empty v-if="broken" title="This page could not be shown">
          Your saved work is safe.
          <template #action><Button @click="reload">Reload</Button></template>
        </Empty>
        <Empty v-else-if="!allowed('at:' + path)" title="This is not part of your account">
          It is switched off for this business. Contact support if you need it.
          <template #action><Button to="/settings/subscription">See your plan</Button></template>
        </Empty>
        <slot v-else />
      </main>
    </div>
  </div>
</template>
