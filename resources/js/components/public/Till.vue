<script setup>
import { computed, ref } from 'vue'
import Donut from '@/components/public/Donut.vue'
import ItemPicture from '@/components/public/ItemPicture.vue'
import SalesChart from '@/components/public/SalesChart.vue'
import { Icon } from '@/components/ui'
import { beep } from '@/lib/beep.js'
import { ITEMS, START, WAYS, all, rs, sum } from '@/lib/pos-land.js'

const bill = ref([
  [0, 1],
  [1, 2]
])
const way = ref('qr')
const day = ref(START)
const last = ref({
  n: 64,
  bill: [
    [2, 1],
    [5, 2]
  ],
  way: 'cash'
})
const total = computed(() => sum(bill.value))
const add = i => {
  beep()
  bill.value = bill.value.some(x => x[0] === i) ? bill.value.map(x => (x[0] === i ? [i, Math.min(99, x[1] + 1)] : x)) : [...bill.value, [i, 1]]
}
const pay = () => {
  day.value = {
    hours: day.value.hours.map((v, i) => (i === day.value.hours.length - 1 ? v + total.value : v)),
    ways: { ...day.value.ways, [way.value]: day.value.ways[way.value] + total.value },
    sold: day.value.sold.map((n, i) => n + (bill.value.find(x => x[0] === i)?.[1] ?? 0)),
    bills: day.value.bills + 1
  }
  last.value = { n: last.value.n + 1, bill: bill.value, way: way.value }
  bill.value = []
}
const best = computed(() =>
  day.value.sold
    .map((n, i) => [i, n])
    .sort((a, b) => b[1] - a[1])
    .slice(0, 5)
)
const today = computed(() => all(day.value.hours))
</script>

<template>
  <div class="pl-stage" role="group" aria-label="A POS you can try">
    <div class="pl-side">
      <section class="pl-card">
        <h3>Sales today</h3>
        <p :key="today" class="pl-big" aria-live="polite">Rs {{ rs(today) }}</p>
        <p class="pl-sub">{{ day.bills }} bills</p>
        <SalesChart :hours="day.hours" />
      </section>
      <section class="pl-card">
        <h3>Best sellers</h3>
        <ul class="pl-bars">
          <li v-for="[i, n] in best" :key="i">
            <span>{{ ITEMS[i][0] }}</span>
            <b>{{ n }}</b>
            <i><u :style="{ width: `${n / best[0][1] * 100}%` }" /></i>
          </li>
        </ul>
      </section>
    </div>
    <div class="pl-device">
      <div class="pl-screen">
        <header>
          <strong>POS</strong>
          <span><Icon name="search" :size="15" />Scan or search items</span>
        </header>
        <div class="pl-work">
          <div class="pl-items">
            <button v-for="([name, price, a, b], i) in ITEMS" :key="name" type="button" :class="{ in: bill.find(x => x[0] === i)?.[1] }" @click="add(i)">
              <span class="pl-pic" :style="{ background: `linear-gradient(150deg, ${a}, ${b})` }">
                <svg viewBox="-32 -30 64 60" aria-hidden="true"><ItemPicture :name="name" /></svg>
              </span>
              <span>{{ name }}</span>
              <small>Rs {{ price }}</small>
              <em v-if="bill.find(x => x[0] === i)?.[1]" :key="bill.find(x => x[0] === i)?.[1]">{{ bill.find(x => x[0] === i)?.[1] }}</em>
            </button>
          </div>
          <div class="pl-bill">
            <h3>Bill {{ last.n + 1 }}</h3>
            <ul>
              <li v-for="[i, n] in bill" :key="i">
                <span>{{ ITEMS[i][0] }}<small>{{ n }} × {{ ITEMS[i][1] }}</small></span>
                <b>{{ rs(ITEMS[i][1] * n) }}</b>
              </li>
              <li v-if="!bill.length" class="none">Paid. Tap an item for the next customer.</li>
            </ul>
            <p class="pl-total"><span>Total</span><strong>Rs {{ rs(total) }}</strong></p>
            <div class="pl-ways" role="group" aria-label="Paid by">
              <button v-for="[k, l] in WAYS" :key="k" type="button" :aria-pressed="way === k" @click="way = k">{{ l }}</button>
            </div>
            <button type="button" class="pl-pay" :disabled="!bill.length" @click="pay">Pay and print</button>
          </div>
        </div>
      </div>
    </div>
    <div class="pl-side">
      <section class="pl-card">
        <h3>How they paid</h3>
        <Donut :ways="day.ways" />
      </section>
      <section class="pl-roll" aria-label="Receipt">
        <div :key="last.n" class="pl-paper">
          <strong>Your shop</strong>
          <small>Bill {{ last.n }}</small>
          <ul>
            <li v-for="[i, n] in last.bill.slice(0, 4)" :key="i"><span>{{ n }} × {{ ITEMS[i][0] }}</span><b>{{ rs(ITEMS[i][1] * n) }}</b></li>
            <li v-if="last.bill.length > 4"><span>and {{ last.bill.length - 4 }} more</span></li>
          </ul>
          <p><span>Total</span><b>Rs {{ rs(sum(last.bill)) }}</b></p>
          <small>Paid by {{ WAYS.find(w => w[0] === last.way)[1] }}. Thank you!</small>
          <svg viewBox="0 0 80 14" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 0h3v14H0zM5 0h1v14H5zM8 0h4v14H8zM14 0h1v14h-1zM17 0h2v14h-2zM21 0h1v14h-1zM24 0h4v14h-4zM30 0h2v14h-2zM34 0h1v14h-1zM37 0h3v14h-3zM42 0h1v14h-1zM45 0h4v14h-4zM51 0h1v14h-1zM54 0h2v14h-2zM58 0h4v14h-4zM64 0h1v14h-1zM67 0h3v14h-3zM72 0h1v14h-1zM75 0h5v14h-5z" />
          </svg>
        </div>
      </section>
    </div>
  </div>
</template>
