<script setup>
import { Icon } from '@/components/ui'

/** The landing page's row about labels, production and staff. */
</script>

<template>
  <section class="extras-land">
    <h2>For the store room, the workshop and the staff room</h2>
    <p>These write to the same khata, so nothing is entered twice.</p>
    <ul>
      <li
        v-for="[i, t, d] in [['grid', 'Barcode labels', 'Make codes for items that have none and print them on A4 stickers or a label roll.'], ['stock', 'Manufacturing', 'Plan work orders, see what to buy, and get the real cost after wastage and by-products.'], ['crm', 'Staff and salaries', 'Mark absences in a BS calendar, then get a salary sheet with SSF, tax and payslips.']]"
        :key="t"
        class="panel"
      >
        <span class="disc a"><Icon :name="i" :size="22" /></span>
        <h3>{{ t }}</h3>
        <p>{{ d }}</p>
      </li>
    </ul>
  </section>
</template>
