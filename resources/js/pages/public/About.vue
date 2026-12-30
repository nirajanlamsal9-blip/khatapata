<script setup>
import { Link } from '@inertiajs/vue3'
import DemoButton from '@/components/public/DemoButton.vue'
import Site from '@/components/public/Site.vue'
import { Icon } from '@/components/ui'
import { useApp } from '@/lib'
import { ABOUT, BELIEFS } from '@/lib/blog.js'

const { me } = useApp()
</script>

<template>
  <Site title="About us" class="about-page">
    <header><h1>We make accounts easy for every business in Nepal</h1><p>{{ ABOUT }}</p></header>
    <section>
      <h2>What we believe</h2>
      <ul class="beliefs">
        <li v-for="[i, t, d] in BELIEFS" :key="t">
          <span class="disc a"><Icon :name="i" :size="22" /></span>
          <h3>{{ t }}</h3>
          <p>{{ d }}</p>
        </li>
      </ul>
    </section>
    <section class="panel about-us">
      <h2>Who it is for</h2>
      <p>A kirana shop that wants to know today’s cash. A wholesaler with credit customers. A noodle factory that needs the real cost of a packet. An accountant who looks after many clients. Each one gets the parts they need, and nothing they do not.</p>
      <Link href="/business">See your kind of business</Link>
    </section>
    <section class="last">
      <h2>Talk to us</h2>
      <p>{{ me.support ? 'Tell us what your business needs. We read every message.' : 'Try it with sample books first. No account needed.' }}</p>
      <div class="hero-act centre">
        <a v-if="me.support" class="btn primary big" :href="`mailto:${me.support}`">Write to us</a>
        <DemoButton kind="big" />
      </div>
    </section>
  </Site>
</template>
