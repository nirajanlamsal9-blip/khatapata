<script setup>
import { computed } from 'vue'
import Rows from '@/components/print/Rows.vue'
import { inWords, money, qtyText } from '@/lib'
import { DOCS } from '@/lib/papers.js'
import { datesOf, logoOf, titleOf } from '@/lib/print.js'
import { TAX_CODES } from '@/shared/calc.js'
import { printOf } from '@/shared/print.js'

/** One full-size bill. Black on white with fixed sizes, so the preview and the paper are the same. */
const { p, company, o: chosen } = defineProps({ p: Object, company: Object, o: Object, copy: String })
const o = computed(() => chosen ?? printOf(company))
const D = computed(() => DOCS[p.type])
const invoice = computed(() => p.type === 'invoice')
const vatBill = computed(() => company.vat_registered && invoice.value)
const on = computed(() => datesOf(o.value))
const tint = computed(() => (o.value.template === 'letterhead' ? { '--ink-top': o.value.color } : undefined))

// [class, heading, words of a line]
const cols = computed(() => [
  ['sn', 'S.N.', (l, i) => i + 1],
  ['it', 'Particulars', named],
  o.value.hs && ['hs', 'HS code', l => l.hs_code],
  ['r', 'Quantity', l => `${qtyText(l.qty)} ${l.unit || ''}`],
  ['r', 'Rate', l => money(l.rate)],
  o.value.discount && ['r', 'Less', l => (l.disc_bp ? `${l.disc_bp / 100}%` : '')],
  o.value.vat && ['r', 'VAT', l => TAX_CODES[l.tax].label],
  ['r', 'Amount', l => money(l.entered)]
].filter(Boolean))
/** The item, with what has no column of its own */
const named = l => l.description + (!TAX_CODES[l.tax].bp && vatBill.value && !o.value.vat ? ` (${TAX_CODES[l.tax].label})` : '') + (!o.value.discount && l.disc_bp ? `, less ${l.disc_bp / 100}%` : '')
const vatShown = computed(() => company.vat_registered || p.vat > 0)
const about = computed(() => [
  ['Number', p.number || 'Draft'],
  ['Date', on.value(p.date)],
  p.due_date && D.value.posts && ['Due', on.value(p.due_date)],
  p.ref && ['Against', p.ref.number],
  p.reason && ['Reason', p.reason],
  p.reference && ['Reference', p.reference],
  p.trade_country && [p.is_import ? 'Import from' : 'Export to', p.trade_country],
  p.customs_no && ['Customs no.', p.customs_no],
  p.customs_date && ['Customs date', on.value(p.customs_date)]
])
// what the supplier charges on top; costs paid to others are not part of this bill
const owed = computed(() => (p.costs ?? []).filter(x => !x.account_id).reduce((s, x) => s + x.amount, 0))
const sums = computed(() => [
  ['Subtotal', money(p.subtotal)],
  p.discount > 0 && ['Discount', money(p.discount)],
  p.exempt + p.zero > 0 && ['Non-taxable', money(p.exempt + p.zero)],
  vatShown.value && ['Taxable amount', money(p.taxable) || '0.00'],
  vatShown.value && [`VAT${p.lines.some(l => l.tax === 'V5') ? '' : ' 13%'}`, money(p.vat) || '0.00'],
  ['Total Rs', money(p.total), true],
  owed.value > 0 && ['Additional cost', money(owed.value)]
])
</script>

<template>
  <div :class="`billpaper t-${o.template}`" :style="tint">
    <div class="s-head">
      <div class="s-us">
        <img v-if="o.logo && company.logo" :src="logoOf(company)" alt="" />
        <div>
          <h1>{{ company.name }}</h1>
          <p v-if="o.address">{{ company.address }}</p>
          <p>{{ [o.phone && company.phone, o.email && company.email].filter(Boolean).join(', ') }}</p>
          <p v-if="company.pan && (o.pan || vatBill)">{{ company.vat_registered ? 'VAT' : 'PAN' }} no. {{ company.pan }}</p>
        </div>
      </div>
      <div class="s-title">
        <h2>{{ titleOf(p, company, o) }}</h2>
        <p v-if="copy">{{ copy }}</p>
        <p v-if="invoice && p.print_count > 1">Copy of original ({{ p.print_count - 1 }})</p>
        <p v-if="p.status === 'draft'"><strong>Draft, not a valid bill</strong></p>
        <p v-if="p.status === 'void'"><strong>Cancelled</strong></p>
      </div>
    </div>
    <div class="s-who">
      <div>
        <h3>{{ D.side === 'sales' ? 'Bill to' : 'Supplier' }}</h3>
        <p><strong>{{ p.contact?.name }}</strong></p>
        <p>{{ p.contact?.address }}</p>
        <p v-if="p.contact?.phone">{{ p.contact.phone }}</p>
        <p v-if="p.contact?.pan">PAN {{ p.contact.pan }}</p>
      </div>
      <Rows :items="about" />
    </div>
    <table class="s-items">
      <thead>
        <tr><th v-for="([k, l], i) in cols" :key="i" :class="k">{{ l }}</th></tr>
      </thead>
      <tbody>
        <tr v-for="(l, i) in p.lines" :key="l.id">
          <td v-for="([k, , words], j) in cols" :key="j" :class="k">{{ words(l, i) }}<small v-if="k === 'it' && o.sku && l.sku">{{ l.sku }}</small></td>
        </tr>
        <tr class="s-gap"><td v-for="(c, j) in cols" :key="j" /></tr>
      </tbody>
    </table>
    <div class="s-foot">
      <div>
        <p v-if="o.words"><small>In words</small>{{ inWords(p.total) }}</p>
        <p v-if="p.notes"><small>Remarks</small>{{ p.notes }}</p>
        <p v-if="o.bank"><small>Pay to</small>{{ o.bank }}</p>
        <p v-if="p.inclusive">Rates include VAT.</p>
      </div>
      <Rows :items="sums" />
    </div>
    <div v-if="o.terms || company.invoice_footer" class="s-terms">
      <p v-if="o.terms"><small>Terms</small>{{ o.terms }}</p>
      <p v-if="company.invoice_footer">{{ company.invoice_footer }}</p>
    </div>
    <div v-if="o.signatures || o.prepared" class="s-sign">
      <p v-if="o.prepared">Prepared by {{ p.created_by_name }}</p>
      <span v-else />
      <template v-if="o.signatures">
        <p>Received by</p>
        <p>For {{ company.name }}</p>
      </template>
    </div>
  </div>
</template>
