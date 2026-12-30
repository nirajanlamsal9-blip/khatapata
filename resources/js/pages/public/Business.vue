<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import DemoButton from '@/components/public/DemoButton.vue'
import Site from '@/components/public/Site.vue'
import { Button, Icon } from '@/components/ui'
import { useApp } from '@/lib'
import { BOOKS, EASY } from '@/lib/business.js'
import { KINDS } from '@/lib/kinds.js'

const { me } = useApp()
const open = computed(() => !me.value.id && me.value.signups !== false)
</script>

<template>
  <Site title="For business" class="biz-page">
    <section class="biz-top">
      <h1>For every kind of business, easy for everyone</h1>
      <p>From a corner shop to a factory, write your bills and Khatapataapp keeps the accounts. You do not need to know accounting.</p>
      <div class="hero-act centre">
        <Button v-if="me.id" kind="primary big" to="/organizations">Open my books</Button>
        <Button v-else-if="open" kind="primary big" to="/signup">Start free trial</Button>
        <Button v-else kind="primary big" to="/login">Log in</Button>
        <DemoButton kind="big" />
      </div>
    </section>
    <section id="kinds">
      <h2>Find your business</h2>
      <ul class="biz-kinds">
        <li v-for="[id, icon, name,, points, tone] in KINDS" :key="id" :id="id" class="panel">
          <span class="disc" :style="{ background: tone }"><Icon :name="icon" :size="26" /></span>
          <h3>{{ name }}</h3>
          <ul>
            <li v-for="p in points" :key="p"><Icon name="check" :size="17" />{{ p }}</li>
          </ul>
        </li>
      </ul>
      <p class="biz-note">Some of these need the Standard or Premium plan. <Link href="/pricing">See what each plan has</Link></p>
    </section>
    <section class="biz-easy" id="easy">
      <h2>Easy from the first day</h2>
      <ul>
        <li v-for="[i, t, d] in EASY" :key="t">
          <span class="disc g"><Icon :name="i" :size="22" /></span>
          <h3>{{ t }}</h3>
          <p>{{ d }}</p>
        </li>
      </ul>
    </section>
    <section class="biz-books" id="accountants">
      <h2>For accountants and auditors</h2>
      <p>Look after all your clients with one login, and spend the time on their numbers instead of collecting them.</p>
      <dl class="tool panel facts-list">
        <div v-for="[t, d] in BOOKS" :key="t"><dt>{{ t }}</dt><dd>{{ d }}</dd></div>
      </dl>
      <div class="hero-act">
        <Button v-if="open" kind="big" to="/signup">Create an accountant’s account</Button>
        <a v-if="me.support" class="btn big" :href="`mailto:${me.support}`">Write to us</a>
      </div>
    </section>
  </Site>
</template>
