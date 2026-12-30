<script setup>
import { computed } from 'vue'
import Bars from '@/components/making/Bars.vue'
import Rows from '@/components/print/Rows.vue'
import { inWords, money, qtyText, showTime } from '@/lib'
import { WAY, datesOf, logoOf, titleOf } from '@/lib/print.js'
import { printOf } from '@/shared/print.js'

/** The small receipt for a thermal printer. r: how it was paid, when it came from POS. */
const { p, r, company, o: chosen } = defineProps({ p: Object, r: Object, company: Object, o: Object })
const o = computed(() => chosen ?? printOf(company))
const vat = computed(() => company.vat_registered && p.type === 'invoice')
const on = computed(() => datesOf(o.value))
const sums = computed(() => [
  ['Subtotal', money(p.subtotal)],
  p.discount > 0 && ['Discount', money(p.discount)],
  vat.value && p.exempt + p.zero > 0 && ['Non-taxable', money(p.exempt + p.zero)],
  vat.value && ['Taxable', money(p.taxable) || '0.00'],
  vat.value && [p.inclusive ? 'VAT (inside the price)' : 'VAT', money(p.vat) || '0.00'],
  ['Total Rs', money(p.total), true],
  ...(r?.pays.map(x => [WAY[x.method], money(x.amount)]) ?? []),
  r?.tendered > 0 && ['Cash received', money(r.tendered)],
  r?.tendered > 0 && ['Change', money(r.change_due) || '0.00'],
  r?.due > 0 && ['Left to pay', money(r.due)]
])
</script>

<template>
  <div :class="`rcpt w${o.receipt}`">
    <div class="mid">
      <img v-if="o.receipt_logo && company.logo" :src="logoOf(company)" alt="" />
      <h1>{{ company.name }}</h1>
      <p v-if="o.address">{{ company.address }}</p>
      <p v-if="o.phone">{{ company.phone }}</p>
      <p v-if="company.pan && (o.pan || vat)">{{ company.vat_registered ? 'VAT' : 'PAN' }} no. {{ company.pan }}</p>
      <h2>{{ titleOf(p, company, o) }}</h2>
      <p v-if="p.print_count > 1">Copy of original ({{ p.print_count - 1 }})</p>
      <p v-if="p.status === 'void'">Cancelled</p>
    </div>
    <div>
      <p>{{ p.number }}</p>
      <p>{{ on(p.date) }}</p>
      <p>{{ showTime(p.created_at) }}</p>
      <p>{{ p.contact?.name }}{{ p.contact?.pan ? `, PAN ${p.contact.pan}` : '' }}</p>
    </div>
    <table>
      <thead>
        <tr><th>Item</th><th class="r">Amount</th></tr>
      </thead>
      <tbody>
        <tr v-for="l in p.lines" :key="l.id">
          <td>{{ l.description }}<br />{{ qtyText(l.qty) }} {{ l.unit }} × {{ money(l.rate) }}{{ l.disc_bp ? `, less ${l.disc_bp / 100}%` : '' }}</td>
          <td class="r">{{ money(l.entered) }}</td>
        </tr>
      </tbody>
    </table>
    <Rows :items="sums" />
    <p v-if="o.receipt_words">{{ inWords(p.total) }}</p>
    <p v-if="p.notes">{{ p.notes }}</p>
    <div v-if="o.receipt_barcode && p.number" class="mid code"><Bars :text="p.number" /></div>
    <div class="mid"><p v-if="o.prepared">Served by {{ p.created_by_name }}</p><p>{{ company.invoice_footer || 'Thank you' }}</p></div>
  </div>
</template>
