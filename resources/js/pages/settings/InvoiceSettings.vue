<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import PrintDoc from '@/components/print/PrintDoc.vue'
import Sheet from '@/components/print/Sheet.vue'
import Slip from '@/components/print/Slip.vue'
import { Button, Check, Field, Page, Panel } from '@/components/ui'
import { useAction, useApp, useCompanyApi } from '@/lib'
import { PAID, sampleOf } from '@/lib/print.js'
import { COPIES, HEADINGS, TEMPLATES, printOf } from '@/shared/print.js'

const { company } = useApp()
const call = useCompanyApi()
const [go, busy] = useAction()
const saved = computed(() => printOf(company.value))
const f = ref({ ...saved.value })
const tab = ref('sheet')
const put = x => (f.value = { ...f.value, ...x })
const p = computed(() => sampleOf(company.value))
const dirty = computed(() => JSON.stringify(f.value) !== JSON.stringify(saved.value))
// What can be switched on and off: [setting, words, hint]
const ticks = computed(() => ({
  business: [['logo', 'Logo', company.value.logo ? undefined : 'You have not added one yet.'], ['address', 'Address'], ['phone', 'Phone'], ['email', 'Email'], ...(company.value.vat_registered ? [] : [['pan', 'PAN']])],
  columns: [['hs', 'HS code'], ['sku', 'Item code'], ['discount', 'Discount'], ['vat', 'VAT rate']],
  under: [['words', 'Amount in words'], ['prepared', 'Who made the bill'], ['signatures', 'Signature lines']],
  slip: [['receipt_logo', 'Logo'], ['receipt_words', 'Amount in words'], ['receipt_barcode', 'Barcode of the bill number'], ['receipt_auto', 'Print by itself after each POS sale']]
}))
const save = () => call('/print', { method: 'PUT', body: f.value })
const print = () => window.print()

// Warns before the browser leaves with unsaved changes
const stay = e => dirty.value && e.preventDefault()
onMounted(() => addEventListener('beforeunload', stay))
onUnmounted(() => removeEventListener('beforeunload', stay))
</script>

<template>
  <Page title="Invoice settings" sub="Changes show in the preview at once. They reach your bills when you save.">
    <template #actions>
      <Button icon="file" to="/settings/templates">Print templates</Button>
      <Button :disabled="!dirty" @click="f = { ...saved }">Undo changes</Button>
      <Button kind="primary" :busy="busy" :disabled="!dirty" @click="go(save, 'Invoice settings saved')">Save</Button>
    </template>
    <div class="print-set">
      <div class="stack">
        <Panel title="Page">
          <div class="grid">
            <Field label="Design">
              <select v-model="f.template"><option v-for="[k, t] in Object.entries(TEMPLATES)" :key="k" :value="k">{{ t.label }}</option></select>
            </Field>
            <Field label="Paper">
              <select v-model="f.paper"><option value="a4">A4</option><option value="a5">A5</option></select>
            </Field>
            <Field label="Copies of each invoice" :hint="f.copies > 1 ? COPIES.slice(0, f.copies).join(', ') : 'One page, no copy label'">
              <select v-model="f.copies"><option v-for="n in [1, 2, 3]" :key="n" :value="n">{{ n }}</option></select>
            </Field>
            <Field label="Dates">
              <select v-model="f.dates">
                <option value="both">BS and AD</option>
                <option value="BS">BS only</option>
                <option value="AD">AD only</option>
              </select>
            </Field>
            <Field
              label="Heading"
              :hint="company.vat_registered ? 'Always “Tax invoice” while you are registered for VAT.' : 'You are not registered for VAT, so it cannot say “Tax invoice”.'"
            >
              <select :disabled="!!company.vat_registered" :value="company.vat_registered ? '' : f.heading" @change="put({ heading: $event.target.value })">
                <option v-if="company.vat_registered" value="">Tax invoice</option>
                <template v-else>
                  <option v-for="h in HEADINGS" :key="h">{{ h }}</option>
                </template>
              </select>
            </Field>
            <Field v-if="f.template === 'letterhead'" label="Colour"><input v-model="f.color" type="color" /></Field>
          </div>
        </Panel>
        <Panel title="Your business">
          <div class="ticks"><Check v-for="[k, label, hint] in ticks.business" :key="k" v-model="f[k]" :label="label" :hint="hint" /></div>
          <p class="note">Change these details in <Link href="/settings/organization">Organization</Link>.{{ company.vat_registered ? ' Your VAT number is always printed.' : '' }}</p>
        </Panel>
        <Panel title="Item columns">
          <div class="ticks"><Check v-for="[k, label, hint] in ticks.columns" :key="k" v-model="f[k]" :label="label" :hint="hint" /></div>
        </Panel>
        <Panel title="Under the items">
          <div class="ticks"><Check v-for="[k, label, hint] in ticks.under" :key="k" v-model="f[k]" :label="label" :hint="hint" /></div>
          <Field label="Payment details" hint="Your bank account or wallet number."><input v-model="f.bank" maxlength="300" /></Field>
          <Field label="Terms"><textarea v-model="f.terms" rows="3" maxlength="1000" placeholder="Goods once sold are not taken back." /></Field>
        </Panel>
        <Panel title="Small receipt">
          <Field label="Paper roll">
            <select :value="f.receipt" @change="put({ receipt: $event.target.value }); tab = 'slip'">
              <option value="80">80 mm</option>
              <option value="58">58 mm</option>
            </select>
          </Field>
          <div class="ticks" @click="tab = 'slip'"><Check v-for="[k, label, hint] in ticks.slip" :key="k" v-model="f[k]" :label="label" :hint="hint" /></div>
        </Panel>
      </div>
      <Panel class="preview" title="Preview">
        <template #action>
          <Button kind="small" icon="print" @click="print">Test print</Button>
        </template>
        <div class="seg wide" role="group" aria-label="Preview">
          <button v-for="[k, l] in [['sheet', f.paper.toUpperCase()], ['slip', 'Receipt']]" :key="k" type="button" :aria-pressed="tab === k" @click="tab = k">{{ l }}</button>
        </div>
        <div :class="`desk p-${f.paper}`">
          <Sheet v-if="tab === 'sheet'" :p="p" :company="company" :o="f" :copy="f.copies > 1 ? COPIES[0] : null" />
          <Slip v-else :p="p" :r="PAID(p)" :company="company" :o="f" />
        </div>
      </Panel>
    </div>
  </Page>
  <PrintDoc :p="p" :r="PAID(p)" :company="company" :o="f" :small="tab === 'slip'" />
</template>
