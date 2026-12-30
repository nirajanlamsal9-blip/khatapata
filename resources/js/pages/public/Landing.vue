<script setup>
import { computed, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import { AskPill, AskSection, openChat } from '@/components/chat'
import DemoButton from '@/components/public/DemoButton.vue'
import LiveKhata from '@/components/public/LiveKhata.vue'
import MoreTools from '@/components/public/MoreTools.vue'
import PosSection from '@/components/public/PosSection.vue'
import Shots from '@/components/public/Shots.vue'
import Showcase from '@/components/public/Showcase.vue'
import Site from '@/components/public/Site.vue'
import { Button, Icon } from '@/components/ui'
import { nav, useApp } from '@/lib'
import { TRIAL_DAYS } from '@/shared/plans.js'
import { PAGE_FAQ } from '@/shared/faq.js'
import { SAFE } from '@/lib/landing.js'

const { me } = useApp()
const open = computed(() => me.value.signups !== false)
const showProducts = () => document.getElementById('products').scrollIntoView()
onMounted(() => {
  if (location.hash === '#pricing') nav('/pricing', { replace: true })
})
</script>

<template>
  <Site>
    <section class="hero">
      <div>
        <AskPill />
        <h1>You run the business. We keep the accounts.</h1>
        <p>Make VAT bills, sell at the counter, and follow your stock, bank and receivables in one place. It is made for Nepal, with BS dates, 13% VAT and TDS built in, and you do not need to know accounting.</p>
        <div class="hero-act">
          <Button v-if="open" kind="primary big" to="/signup">Start free trial</Button>
          <Button v-else kind="primary big" to="/login">Log in</Button>
          <Button kind="big" @click="showProducts">See what it does</Button>
          <DemoButton kind="big" />
        </div>
        <p class="hero-note">Free for {{ TRIAL_DAYS }} days. No card needed.</p>
      </div>
      <LiveKhata />
    </section>
    <Shots />
    <PosSection>
      <template #start>
        <Button v-if="open" kind="primary big" to="/signup">Start free trial</Button>
        <Button v-else kind="primary big" to="/login">Log in</Button>
      </template>
    </PosSection>
    <AskSection />
    <Showcase>
      <template #start>
        <Button v-if="open" kind="primary big" to="/signup">Start free trial</Button>
        <Button v-else kind="primary big" to="/login">Log in</Button>
      </template>
    </Showcase>
    <MoreTools />
    <section class="steps">
      <h2>Start in one sitting</h2>
      <ol>
        <li
          v-for="[t, d] in [['Create your account', 'Type the code we email you and add your business name and PAN.'], ['Bring your old khata', 'Enter opening balances and stock, or import them from Excel (CSV).'], ['Write your first bill', 'Print it or save it as a PDF. The ledger, stock and VAT are already up to date.']]"
          :key="t"
        >
          <h3>{{ t }}</h3>
          <p>{{ d }}</p>
        </li>
      </ol>
    </section>
    <section class="safe panel" id="security">
      <div>
        <span class="disc g"><Icon name="lock" :size="24" /></span>
        <h2>Kept like a locked cash box</h2>
        <p>Your books hold what you earn, owe and own. These are the rules the app keeps.</p>
      </div>
      <dl>
        <div v-for="[t, d] in SAFE" :key="t"><dt>{{ t }}</dt><dd>{{ d }}</dd></div>
      </dl>
    </section>
    <section class="faq" id="questions">
      <h2>Questions people ask</h2>
      <div>
        <details v-for="[q, a] in PAGE_FAQ" :key="q" class="panel">
          <summary>{{ q }}<Icon name="down" :size="18" /></summary>
          <p>{{ a }}</p>
        </details>
        <p class="faq-more">More questions? <button type="button" class="link" @click="openChat()">Ask in the chat</button></p>
      </div>
    </section>
    <section class="band">
      <div><h2>Are you an accountant or auditor?</h2><p>Keep the books of all your clients with one login. Your access is free.</p></div>
      <Link class="btn big" href="/business#accountants">See how it works</Link>
    </section>
    <section class="last">
      <h2>Open your khata today</h2>
      <p>You can fill it with sample data first and look around.</p>
      <Button v-if="open" kind="primary big" to="/signup">Start free trial</Button>
      <Button v-else kind="primary big" to="/login">Log in</Button>
    </section>
  </Site>
</template>
