<script setup>
import Import from '@/components/settings/Import.vue'
import { Page, Panel } from '@/components/ui'
import { useApp } from '@/lib'

const { company, allowed } = useApp()
</script>

<template>
  <Page title="Import and export">
    <div class="cols"><Import what="contacts" title="Contacts" /><Import what="products" title="Items" /></div>
    <Panel v-if="allowed('owner')" title="Your data">
      <p>Download everything in this company, including the full ledger, as one JSON file. Every list and report also has its own Export button for Excel, Google Sheets and PDF.</p>
      <a class="btn" :href="`/api/c/${company.id}/export`">Download full copy</a>
    </Panel>
  </Page>
</template>
