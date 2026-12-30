<script setup>
import { Mark } from '@/components/ui'
import { showDate, todayAd, useApp } from '@/lib'
import { PRODUCTS } from '@/lib/showcase.js'

const { me } = useApp()
const y = showDate(todayAd(), 'BS').slice(0, 4)
const cols = [
  ['Products', PRODUCTS.map(p => [`/#product-${p.id}`, p.name])],
  [
    'Help',
    [
      ['/#questions', 'Questions'],
      ['/#security', 'Security'],
      ['/tools', 'Date converter']
    ]
  ],
  [
    'Khatapataapp',
    [
      ['/about', 'About us'],
      ['/blog', 'Blog'],
      ['/features', 'Features'],
      ['/pricing', 'Pricing'],
      ['/business', 'For business'],
      ['/business#accountants', 'For accountants and auditors'],
      ['/privacy', 'Privacy'],
      ['/terms', 'Terms'],
      ['/login', 'Log in']
    ]
  ]
]
</script>

<template>
  <footer class="land-foot">
    <div>
      <span class="org-brand"><Mark :size="32" />Khatapataapp</span>
      <p>Double-entry accounting for businesses in Nepal.</p>
      <a v-if="me.support" :href="`mailto:${me.support}`">{{ me.support }}</a>
      <p>{{ y }} BS</p>
    </div>
    <nav v-for="[t, l] in cols" :key="t" :aria-label="t"><h2>{{ t }}</h2><a v-for="[to, n] in l" :key="to" :href="to">{{ n }}</a></nav>
  </footer>
</template>
