<script setup>
import { computed, ref } from 'vue'
import PrintDoc from '@/components/print/PrintDoc.vue'
import Sheet from '@/components/print/Sheet.vue'
import { Button, Page } from '@/components/ui'
import { useAction, useApp, useCompanyApi } from '@/lib'
import { sampleOf } from '@/lib/print.js'
import { TEMPLATES, printOf } from '@/shared/print.js'

const { company } = useApp()
const call = useCompanyApi()
const [go, busy] = useAction()
const now = computed(() => printOf(company.value))
const test = ref(now.value.template)
const p = computed(() => sampleOf(company.value))
const print = t => {
  test.value = t
  setTimeout(() => window.print(), 300)
}
</script>

<template>
  <Page title="Print templates" sub="Pick how invoices, quotations, orders and notes look on paper.">
    <template #actions>
      <Button icon="gear" to="/settings/invoice">Invoice settings</Button>
    </template>
    <ul class="templates">
      <li v-for="[k, t] in Object.entries(TEMPLATES)" :key="k" class="panel" :class="{ on: now.template === k }">
        <div :class="`thumb p-${now.paper}`" aria-hidden="true">
          <div><Sheet :p="p" :company="company" :o="{ ...now, template: k }" /></div>
        </div>
        <h2>{{ t.label }}<span v-if="now.template === k" class="status ok">In use</span></h2>
        <p>{{ t.about }}</p>
        <footer>
          <Button v-if="now.template !== k" kind="primary" :busy="busy" @click="go(() => call('/print', { method: 'PUT', body: { ...now, template: k } }), `${t.label} is now in use`)">Use this design</Button>
          <Button icon="print" @click="print(k)">Test print</Button>
        </footer>
      </li>
    </ul>
  </Page>
  <PrintDoc :p="p" :company="company" :o="{ ...now, template: test }" />
</template>
