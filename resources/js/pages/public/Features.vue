<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import DemoButton from '@/components/public/DemoButton.vue'
import FeatureArt from '@/components/public/FeatureArt.vue'
import Site from '@/components/public/Site.vue'
import { Button, Icon } from '@/components/ui'
import { useApp } from '@/lib'
import { PLANS } from '@/shared/plans.js'
import { FEATURES } from '@/lib/features.js'

const { me } = useApp()
const open = computed(() => me.value.signups !== false)
</script>

<template>
  <Site title="Features" class="fx-page">
    <header class="fx-top">
      <h1>Everything your business needs, in one khata</h1>
      <p>From the counter to the balance sheet. Look at what is inside, and turn on only what you use.</p>
      <div class="hero-act centre">
        <Button v-if="me.id" kind="primary big" to="/organizations">Open my books</Button>
        <Button v-else-if="open" kind="primary big" to="/signup">Start free trial</Button>
        <Button v-else kind="primary big" to="/login">Log in</Button>
        <DemoButton kind="big" />
      </div>
      <nav aria-label="Features">
        <a v-for="[id, icon,, name] in FEATURES" :key="id" :href="'#' + id"><Icon :name="icon" :size="16" />{{ name }}</a>
      </nav>
    </header>
    <section v-for="[id,, tone, name, line, points, plan] in FEATURES" :key="id" :id="id" :class="`fx-row t-${tone}`">
      <FeatureArt :id="id" />
      <div class="fx-text">
        <h2>{{ name }}</h2>
        <p>{{ line }}</p>
        <ul>
          <li v-for="p in points" :key="p"><Icon name="check" :size="18" />{{ p }}</li>
        </ul>
        <small>{{ plan === 'free' ? 'In every plan' : plan === 'growth' ? `In ${PLANS.growth.label} and ${PLANS.business.label}` : `In ${PLANS.business.label}` }}</small>
      </div>
    </section>
    <section class="last">
      <h2>See it with your own eyes</h2>
      <p>The demo opens sample books at once. No account needed.</p>
      <div class="hero-act centre">
        <Button v-if="me.id" kind="primary big" to="/organizations">Open my books</Button>
        <Button v-else-if="open" kind="primary big" to="/signup">Start free trial</Button>
        <Button v-else kind="primary big" to="/login">Log in</Button>
        <DemoButton kind="big" />
      </div>
      <p class="biz-note"><Link href="/pricing">See what each plan costs</Link></p>
    </section>
  </Site>
</template>
