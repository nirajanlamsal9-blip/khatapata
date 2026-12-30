<script setup>
import Calculator from '@/components/public/Calculator.vue'
import CompareMark from '@/components/public/CompareMark.vue'
import DemoButton from '@/components/public/DemoButton.vue'
import Site from '@/components/public/Site.vue'
import { Button } from '@/components/ui'
import { showDate, useApp } from '@/lib'
import { limit, rs } from '@/lib/compare.js'
import { CHECKED, MATRIX, SOURCES, VENDORS } from '@/shared/compare.js'

const { me } = useApp()
const date = `${showDate(CHECKED, 'BS', true)} BS (${showDate(CHECKED, 'AD', true)})`
</script>

<template>
  <Site title="Compare accounting software prices in Nepal" class="compare-page">
    <header>
      <h1>Compare accounting software prices in Nepal</h1>
      <p>Yearly prices of four cloud programs made for businesses here, taken from each company’s own website on {{ date }}.</p>
    </header>
    <Calculator />
    <section>
      <h2>Every plan, side by side</h2>
      <p>Prices in rupees for one year, paid at once.</p>
      <div class="price-lists">
        <div v-for="v in VENDORS" :key="v.id" class="panel" :class="{ ours: v.ours }">
          <h3>{{ v.name }}</h3>
          <table>
            <thead>
              <tr>
                <th>Plan</th>
                <th class="r">A year</th>
                <th class="r">People</th>
                <th class="r">Items</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in v.plans" :key="p.name">
                <td>{{ p.name }}<small v-if="p.note">{{ p.note }}</small></td>
                <td class="r">{{ p.year ? rs(p.year) : 'Free' }}<small v-if="p.more">+ {{ rs(p.more) }} a person</small></td>
                <td class="r">{{ limit(p.people) }}</td>
                <td class="r">{{ limit(p.items) }}</td>
              </tr>
            </tbody>
          </table>
          <p v-if="v.extra || v.note">{{ [v.extra && v.extra + ' to these prices.', v.note].filter(Boolean).join(' ') }}</p>
        </div>
      </div>
    </section>
    <section>
      <h2>What you get</h2>
      <p>A plan name means the feature starts at that plan. “Not found” means we did not see it on their website, not that they lack it.</p>
      <div class="panel versus">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Feature</th>
                <th>Khatapataapp</th>
                <th>Tigg</th>
                <th>Hisab Kitab</th>
              </tr>
            </thead>
            <tbody>
              <template v-for="[g, rows] in MATRIX" :key="g">
                <tr class="group"><td colspan="4">{{ g }}</td></tr>
                <tr v-for="r in rows" :key="r[0]">
                  <td v-for="(c, i) in r" :key="i"><CompareMark :v="c" /></td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>
    </section>
    <section class="sources">
      <h2>Where the numbers come from</h2>
      <p><a v-for="[t, u] in SOURCES" :key="u + t" :href="u" target="_blank" rel="noopener noreferrer">{{ t }}</a></p>
      <p>Prices and features change, and each company may offer discounts we cannot see. Check with them before you decide. Names belong to their owners, and Khatapataapp is not connected to them.</p>
    </section>
    <section v-if="!me.id" class="last">
      <h2>See it before you choose</h2>
      <p>The demo opens sample books at once. No account needed.</p>
      <div class="hero-act centre">
        <DemoButton kind="primary big" />
        <Button v-if="me.signups !== false" kind="big" to="/signup">Start free trial</Button>
      </div>
    </section>
  </Site>
</template>
