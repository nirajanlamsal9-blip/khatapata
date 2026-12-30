<script setup>
import { ref } from 'vue'
import IndustryField from '@/components/organizations/IndustryField.vue'
import LogoPicker from '@/components/organizations/LogoPicker.vue'
import WorkspaceField from '@/components/organizations/WorkspaceField.vue'
import { Button, Check, DateInput, Field, Page, Panel } from '@/components/ui'
import { useAction, useApp, useCompanyApi } from '@/lib'
import { logoUrl } from '@/lib/pictures.js'

const { company } = useApp()
const call = useCompanyApi()
const [go, busy] = useAction()
const f = ref(
  Object.fromEntries(
    ['name', 'pan', 'address', 'phone', 'email', 'invoice_footer', 'lock_date', 'industry', 'start_date', 'slug']
      .map(k => [k, company.value[k] ?? ''])
      .concat([['vat_registered', !!company.value.vat_registered]])
  )
)
const save = () => call('/organization', { method: 'PUT', body: { ...f.value, lock_date: f.value.lock_date || null, start_date: f.value.start_date || null } })
const saveLogo = file => go(() => call('/logo', { method: 'POST', body: { file } }), 'Logo saved')
const dropLogo = () => go(() => call('/logo', { method: 'DELETE' }), 'Logo removed')
</script>

<template>
  <Page title="Organization">
    <form class="stack" @submit.prevent="go(save, 'Organization saved')">
      <Panel title="On your bills">
        <LogoPicker :src="logoUrl(company)" @pick="saveLogo" @clear="dropLogo" />
        <div class="grid">
          <Field label="Business name" class="w2"><input v-model="f.name" required maxlength="120" /></Field>
          <Field label="PAN or VAT number"><input v-model="f.pan" pattern="\d{9}" title="9 digits" /></Field>
          <Field label="Phone"><input v-model="f.phone" maxlength="40" /></Field>
          <Field label="Email"><input v-model="f.email" maxlength="200" /></Field>
          <Field label="Address" class="w2"><input v-model="f.address" maxlength="300" /></Field>
          <Field label="Text at the bottom of invoices" class="w2"><textarea v-model="f.invoice_footer" rows="2" maxlength="500" /></Field>
        </div>
        <Check v-model="f.vat_registered" label="Registered for VAT" hint="When off, sales never charge VAT." />
      </Panel>
      <Panel title="Workspace">
        <div class="setup-two">
          <IndustryField v-model="f.industry" />
          <div class="field">
            <span>Accounting start date</span>
            <DateInput :model-value="f.start_date || null" label="Accounting start date" clearable @update:model-value="f.start_date = $event ?? ''" />
            <small>Nothing can be dated before this day.</small>
          </div>
          <WorkspaceField v-model="f.slug" />
        </div>
      </Panel>
      <Panel title="Close the books">
        <p>Nothing dated on or before this day can be added or cancelled. Set it after you file VAT or finish a fiscal year.</p>
        <div class="grid">
          <div class="field">
            <span>Closed up to</span>
            <DateInput :model-value="f.lock_date || null" label="Closed up to" clearable @update:model-value="f.lock_date = $event ?? ''" />
          </div>
        </div>
      </Panel>
      <div class="save-bar"><Button type="submit" kind="primary" :busy="busy">Save organization</Button></div>
    </form>
  </Page>
</template>
