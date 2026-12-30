<script setup>
import { computed, ref } from 'vue'
import { DateInput } from '@/components/ui'
import { diffDays, fiscalYear, showDate, todayAd, useApp } from '@/lib'

const ad = ref(todayAd())
const { dateMode, setDateMode } = useApp()
const fy = computed(() => fiscalYear(ad.value))
const day = computed(() => new Date(ad.value).toLocaleDateString('en-GB', { weekday: 'long', timeZone: 'UTC' }))
const left = computed(() => diffDays(fy.value.end, ad.value))
</script>

<template>
  <section class="tool panel" id="date">
    <div>
      <h2>Your date</h2>
      <div class="seg wide" role="group" aria-label="Type the date in">
        <button v-for="[k, l] in [['BS', 'Bikram Sambat'], ['AD', 'AD']]" :key="k" type="button" :aria-pressed="dateMode === k" @click="setDateMode(k)">{{ l }}</button>
      </div>
      <div class="field"><span>Date</span><DateInput :key="dateMode" v-model="ad" label="Date" /></div>
    </div>
    <dl class="tool-out">
      <div><dt>Bikram Sambat</dt><dd>{{ showDate(ad, 'BS', true) }}</dd></div>
      <div><dt>AD, {{ day }}</dt><dd>{{ showDate(ad, 'AD', true) }}</dd></div>
      <div><dt>Fiscal year</dt><dd>{{ fy.label }}, {{ left === 0 ? 'last day' : `${left} days left` }}</dd></div>
    </dl>
  </section>
</template>
