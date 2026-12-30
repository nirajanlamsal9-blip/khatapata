<script setup>
import { Link } from '@inertiajs/vue3'
import { Mark } from '@/components/ui'

/** The left page of the khata: a worked example of double entry. */
const rows = [
  ['Stock bought from supplier', '50,000.00', ''],
  ['VAT on purchases 13%', '6,500.00', ''],
  ['Supplier to be paid', '', '56,500.00']
]
</script>

<template>
  <div class="cover">
    <div class="cover-in">
      <Link href="/" class="cover-brand"><Mark :size="38" />Khatapataapp</Link>
      <h1>Every rupee, written on both sides.</h1>
      <p>Sales, purchases, stock and VAT for businesses in Nepal, kept as proper double entry from the first bill.</p>
      <table class="khata-sample">
        <thead>
          <tr><th>Purchase bill</th><th>Debit</th><th>Credit</th></tr>
        </thead>
        <tbody>
          <tr v-for="r in rows" :key="r[0]"><td>{{ r[0] }}</td><td>{{ r[1] }}</td><td>{{ r[2] }}</td></tr>
        </tbody>
        <tfoot>
          <tr><td>Both sides agree</td><td>56,500.00</td><td>56,500.00</td></tr>
        </tfoot>
      </table>
    </div>
  </div>
</template>
