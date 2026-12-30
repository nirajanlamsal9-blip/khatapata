<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import ProductArt from '@/components/public/ProductArt.vue'
import { Button, Icon } from '@/components/ui'
import { PRODUCTS, fromHash } from '@/lib/showcase.js'

const id = ref(fromHash() ?? 'accounting')
const p = computed(() => PRODUCTS.find(x => x.id === id.value))
const key = e => {
  const i = PRODUCTS.findIndex(x => x.id === id.value),
    n = { ArrowRight: 1, ArrowLeft: -1 }[e.key]
  if (n) {
    const x = PRODUCTS[(i + n + PRODUCTS.length) % PRODUCTS.length].id
    id.value = x
    document.getElementById('tab-' + x).focus()
  }
}
const look = () => document.getElementById('look').scrollIntoView()
function follow() {
  const h = fromHash()
  if (!h) return
  id.value = h
  document.getElementById('products').scrollIntoView()
}
onMounted(() => {
  follow()
  addEventListener('hashchange', follow)
})
onUnmounted(() => removeEventListener('hashchange', follow))
</script>

<template>
  <section class="showcase" id="products">
    <h2>One khata for every part of the business</h2>
    <div class="pill panel" role="tablist" aria-label="Products" @keydown="key">
      <button
        v-for="x in PRODUCTS"
        :key="x.id"
        type="button"
        role="tab"
        :id="'tab-' + x.id"
        :aria-selected="x.id === id"
        aria-controls="product"
        :tabindex="x.id === id ? 0 : -1"
        @click="id = x.id"
      >{{ x.name }}</button>
    </div>
    <div class="product" id="product" role="tabpanel" :aria-labelledby="'tab-' + id">
      <div :key="id" class="art"><ProductArt :id="id" /></div>
      <div class="about">
        <h3>{{ p.name }}</h3>
        <p>{{ p.line }}</p>
        <ul>
          <li v-for="t in p.points" :key="t"><Icon name="check" :size="20" />{{ t }}</li>
        </ul>
        <div class="hero-act"><slot name="start" /><Button kind="big" @click="look">See the screens</Button></div>
      </div>
    </div>
  </section>
</template>
