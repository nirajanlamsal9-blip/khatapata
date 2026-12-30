<script setup>
import { computed, ref } from 'vue'
import { useApp } from '@/lib'
import { SHOTS } from '@/lib/landing.js'

const { theme } = useApp()
const n = ref('home')
const s = computed(() => SHOTS.find(x => x[0] === n.value))
</script>

<template>
  <section class="shots" id="look">
    <div class="tabs" role="tablist">
      <button v-for="[k, l] in SHOTS" :key="k" type="button" role="tab" :aria-selected="n === k" @click="n = k">{{ l }}</button>
    </div>
    <img :src="`/shots/${n}-${theme === 'dark' ? 'dark' : 'light'}.webp`" width="1280" height="820" :alt="s[2]" />
    <p>Screens from the app, with sample data.</p>
  </section>
</template>
