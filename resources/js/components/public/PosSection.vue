<script setup>
import { Link } from '@inertiajs/vue3'
import Till from '@/components/public/Till.vue'
import { Icon } from '@/components/ui'
import { POINTS } from '@/lib/pos-land.js'

</script>

<template>
  <section class="pos-land" id="pos">
    <header>
      <h2>A POS that writes your khata</h2>
      <p>Sell at the counter, and the ledger, stock and VAT are up to date before the customer leaves.</p>
    </header>
    <Till />
    <p class="pos-try">Try it: tap items, then press Pay and print, and watch the charts move. Sample figures.</p>
    <ul class="pos-points">
      <li v-for="[i, t, d] in POINTS" :key="t">
        <span class="disc a"><Icon :name="i" :size="22" /></span>
        <div><h3>{{ t }}</h3><p>{{ d }}</p></div>
      </li>
    </ul>
    <div class="hero-act centre"><slot name="start" /></div>
    <p class="pos-plan">POS is part of the Standard and Premium plans. <Link href="/pricing">See prices</Link></p>
  </section>
</template>
