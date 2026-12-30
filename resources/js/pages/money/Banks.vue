<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import BankBadge from '@/components/money/BankBadge.vue'
import BankForm from '@/components/money/BankForm.vue'
import { Button, Empty, IconButton, Page, Panel, Tabs } from '@/components/ui'
import { rupees, useApp } from '@/lib'

const { accounts } = defineProps(['accounts'])
const { allowed } = useApp()
const tab = ref('all')
const edit = ref(null)
const write = computed(() => allowed('accounting.write'))
const list = computed(() => accounts.rows.filter(a => ['bank', 'cash'].includes(a.subtype) && (tab.value === 'inactive' ? !a.active : a.active)))
const total = computed(() => list.value.reduce((s, a) => s + a.balance, 0))
</script>

<template>
  <Page title="Bank accounts" :sub="list.length && tab === 'all' ? `${rupees(total)} in ${list.length} accounts` : undefined">
    <template v-if="write" #actions>
      <Button kind="primary" icon="plus" @click="edit = {}">Add account</Button>
    </template>
    <template #tabs>
      <Tabs v-model="tab" :items="[['all', 'All'], ['inactive', 'Inactive']]" />
    </template>
    <div v-if="list.length" class="bank-cards">
      <section v-for="a in list" :key="a.id" class="panel bank-card">
        <header>
          <BankBadge :name="a.bank_name || a.name" :kind="a.subtype" />
          <IconButton v-if="write" name="edit" :label="`Edit ${a.name}`" @click="edit = a" />
        </header>
        <h2>{{ a.name }}</h2>
        <p>{{ a.bank_account || (a.subtype === 'cash' ? 'Cash' : a.bank_name && a.bank_name !== a.name ? a.bank_name : 'No account number') }}</p>
        <p class="amount" :class="{ neg: a.balance < 0 }">{{ rupees(a.balance) }}</p>
        <footer>
          <Link :href="`/reports/gl-detail?account_id=${a.id}`">Ledger</Link>
          <Link :href="`/accounting/bank?account=${a.id}`">Match with statement</Link>
        </footer>
      </section>
    </div>
    <Panel v-else>
      <Empty :title="tab === 'inactive' ? 'No inactive accounts' : 'No accounts yet'" />
    </Panel>
    <BankForm v-if="edit" :row="edit.id ? edit : null" @close="edit = null" @saved="edit = null" />
  </Page>
</template>
