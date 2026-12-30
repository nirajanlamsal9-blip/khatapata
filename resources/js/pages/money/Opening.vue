<script setup>
import { ref } from 'vue'
import OpeningAccounts from '@/components/money/OpeningAccounts.vue'
import OpeningStock from '@/components/money/OpeningStock.vue'
import { Page, Tabs } from '@/components/ui'

defineProps(['accounts', 'contacts', 'opening', 'stock'])
const tab = ref('account')
</script>

<template>
  <Page title="Opening balances" sub="What the business had on the day you start using Khatapataapp.">
    <template #tabs>
      <Tabs v-model="tab" :items="[['account', 'Account'], ['product', 'Product']]" />
    </template>
    <OpeningAccounts v-if="tab === 'account'" :accounts="accounts" :contacts="contacts" :opening="opening" :stock="stock" />
    <OpeningStock v-else :stock="stock" />
  </Page>
</template>
