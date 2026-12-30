<script setup>
import { computed, ref, shallowRef } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import Fold from '@/components/organizations/Fold.vue'
import IndustryField from '@/components/organizations/IndustryField.vue'
import LogoPicker from '@/components/organizations/LogoPicker.vue'
import Star from '@/components/organizations/Star.vue'
import WorkspaceField from '@/components/organizations/WorkspaceField.vue'
import { Button, Check, DateInput, Field, Mark } from '@/components/ui'
import OrgFrame from '@/layouts/OrgFrame.vue'
import { fiscalYear, nav, send, toast, todayAd, useAction, useApp } from '@/lib'

const { me } = useApp()
const [go, busy] = useAction()
const logo = shallowRef(null)
const first = computed(() => !me.value.companies.length)
const f = ref({
  name: '',
  industry: '',
  address: '',
  start_date: fiscalYear(todayAd()).start,
  vat: 'yes',
  slug: '',
  pan: '',
  phone: '',
  email: '',
  sample: false,
  agree: false
})

const save = () => {
  if (f.value.slug.length < 5) return toast('Workspace name: 5 to 20 letters or numbers', true)
  go(async () => {
    const { vat, ...about } = f.value
    const { id } = await send('/auth/company', 'post', { ...about, vat_registered: vat === 'yes' })
    // the company exists now, so a failed picture must not look like a failed setup
    if (logo.value) await send(`/c/${id}/logo`, 'post', { file: logo.value }).catch(() => toast('The logo was not saved. Add it again in Organization settings', true))
    nav('/')
  }, 'Your organization is ready')
}
</script>

<template>
  <Head title="Set up your organization" />
  <OrgFrame>
  <form class="setup panel" @submit.prevent="save">
    <header>
      <div>
        <h1>Set up your organization</h1>
        <p>{{ first ? 'You can now set up your first organization.' : 'Each organization has its own books, team and bill numbers.' }}</p>
      </div>
      <span class="org-brand"><Mark :size="34" />Khatapataapp</span>
    </header>
    <div class="setup-top">
      <div class="setup-main">
        <Field>
          <template #label><Star />Organization name</template>
          <input v-model="f.name" v-focus required maxlength="120" placeholder="Organization name" autocomplete="organization" />
        </Field>
        <IndustryField must v-model="f.industry" />
        <Field label="Organization address">
          <input v-model="f.address" maxlength="300" placeholder="Organization address" autocomplete="street-address" />
        </Field>
      </div>
      <LogoPicker @pick="logo = $event" @clear="logo = null" />
    </div>
    <div class="setup-two">
      <div class="field">
        <span><Star />Accounting start date</span>
        <DateInput v-model="f.start_date" label="Accounting start date" />
        <small>Nothing can be dated before this day.</small>
      </div>
      <Field :hint="f.vat === 'yes' ? 'Your invoices can charge 13% VAT.' : 'Your invoices will not charge VAT.'">
        <template #label><Star />Registered with VAT?</template>
        <select v-model="f.vat"><option value="yes">Yes</option><option value="no">No</option></select>
      </Field>
      <WorkspaceField must v-model="f.slug" />
    </div>
    <Fold title="Add more organization info">
      <div class="setup-two">
        <Field label="PAN or VAT number">
          <input v-model="f.pan" inputmode="numeric" pattern="\d{9}" title="9 digits" placeholder="9 digits" />
        </Field>
        <Field label="Phone"><input v-model="f.phone" maxlength="40" /></Field>
        <Field label="Email on bills"><input v-model="f.email" type="email" maxlength="200" /></Field>
      </div>
      <Check v-model="f.sample" label="Fill with sample data" hint="To explore first. Add a clean organization for your real books." />
    </Fold>
    <Fold title="Joining a company that is already here?">
      <p>Do not set it up again. Ask its owner for the company code, then send a request.</p>
      <Button to="/organizations?ask=1">Ask to join with a code</Button>
    </Fold>
    <label class="check">
      <input type="checkbox" required v-model="f.agree" />
      <span>I agree to the <Link href="/terms" target="_blank">Terms of use</Link> and <Link href="/privacy" target="_blank">Privacy policy</Link></span>
    </label>
    <footer>
      <Button icon="left" to="/organizations">Back</Button>
      <Button type="submit" kind="primary" :busy="busy" :disabled="!f.agree || !f.name.trim() || !f.industry || !f.slug">Set up organization</Button>
    </footer>
  </form>
  </OrgFrame>
</template>
