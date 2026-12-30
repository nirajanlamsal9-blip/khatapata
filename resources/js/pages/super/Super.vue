<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import CopyLink from '@/components/settings/CopyLink.vue'
import CancelPayment from '@/components/super/CancelPayment.vue'
import Edit from '@/components/super/Edit.vue'
import GoogleSettings from '@/components/super/GoogleSettings.vue'
import HelperSettings from '@/components/super/HelperSettings.vue'
import Renew from '@/components/super/Renew.vue'
import Subscriptions from '@/components/super/Subscriptions.vue'
import Write from '@/components/super/Write.vue'
import { Button, Empty, Field, Page, Panel, SearchBox, Table, Tabs } from '@/components/ui'
import { send, useAction, useApp } from '@/lib'
import { FEATURE_NAMES } from '@/shared/access.js'
import { planName } from '@/lib/super.js'
import { ROLES } from '@/shared/permissions.js'
import { FEATURES } from '@/shared/plans.js'

const { companies: rows, people } = defineProps(['companies', 'people', 'posts', 'assistant', 'google'])
const { me } = useApp()
const tab = ref('subs')
const q = ref('')
const open = ref(null)
const edit = computed(() => rows.find(c => c.id === open.value)) // the newest figures, also after a payment
const renew = ref(null)
const undo = ref(null)
const email = ref('')
const link = ref(null)
const [go, busy] = useAction()
const asks = computed(() => rows.filter(c => c.wanted_plan).length)
const t = computed(() => q.value.trim().toLowerCase())
const hit = s => s.toLowerCase().includes(t.value)
const list = computed(() => rows.filter(c => hit([c.name, c.pan, c.phone, c.industry, ...c.people.map(p => p.email + ' ' + p.name)].join(' '))))
const users = computed(() => people.filter(p => hit([p.name, p.email, ...p.companies.map(c => c.name)].join(' '))))
const columns = [
  { key: 'name', label: 'Business' },
  { key: 'owner', label: 'Owner’s email' },
  { key: 'plan', label: 'Plan', text: planName },
  { key: 'off', label: 'Without', text: c => Object.keys(FEATURES).filter(k => c.features[k] === false).map(k => FEATURE_NAMES[k]).join(', ') || '–' },
  { key: 'users', label: 'People', type: 'num' },
  { key: 'invoices', label: 'Invoices', type: 'num' },
  { key: 'suspended', label: 'Status' }
]
const columns2 = [
  { key: 'email', label: 'Email' },
  { key: 'companies', label: 'Business' },
  { key: 'created_at', label: 'Joined', type: 'time' },
  { key: 'last_login_at', label: 'Last login', type: 'time' }
]
async function resetLink() {
  link.value = (await send('/platform/reset-link', 'post', { email: email.value })).link
  email.value = ''
}
</script>

<template>
  <Page title="Super admin" :sub="`${rows.length} businesses, ${people.length} people`">
    <template #actions>
      <SearchBox v-model="q" placeholder="Business, email or PAN" />
    </template>
    <template #tabs>
      <Tabs
        v-model="tab"
        :items="[['subs', asks ? `Subscriptions (${asks})` : 'Subscriptions'], ['business', 'Businesses and features'], ['people', 'People and emails'], ['blog', 'Blog'], ['ai', 'AI helper'], ['google', 'Google log in'], ['help', 'Forgotten password']]"
      />
    </template>
    <p v-if="!me.two_step" class="note">This account controls every business. Turn on two-step login in <Link href="/settings/profile">My account</Link>.</p>
    <Subscriptions v-if="tab === 'subs'" :rows="list" @open="open = $event.id" @renew="renew = $event" />
    <Panel v-if="tab === 'business'">
      <Table :rows="list" :columns="columns" @row="open = $event.id">
        <template #name="{ row: c }">{{ c.name }}<small class="block">{{ c.industry || 'Kind not chosen' }}</small></template>
        <template #suspended="{ row: c }">
          <span v-if="c.suspended" class="status bad">Paused</span>
          <span v-else class="status ok">Active</span>
        </template>
        <template #empty>
          <Empty :title="q ? 'Nothing matches' : 'No businesses yet'" />
        </template>
      </Table>
    </Panel>
    <Panel v-if="tab === 'people'">
      <Table :rows="users" :columns="columns2">
        <template #email="{ row: p }">{{ p.email }}<small class="block">{{ p.name }}</small></template>
        <template #companies="{ row: p }">
          <template v-if="p.companies.length">
            <span v-for="c in p.companies" :key="c.co" class="block"><button type="button" class="link" @click="open = c.co">{{ c.name }}</button>, {{ ROLES[c.role].label.toLowerCase() }}</span>
          </template>
          <template v-else>None yet</template>
        </template>
        <template #empty>
          <Empty title="Nothing matches" />
        </template>
      </Table>
    </Panel>
    <Write v-if="tab === 'blog'" :posts="posts" />
    <HelperSettings v-if="tab === 'ai'" :settings="assistant" />
    <GoogleSettings v-if="tab === 'google'" :settings="google" />
    <Panel v-if="tab === 'help'" title="Help someone who forgot their password">
      <form class="invite" @submit.prevent="go(resetLink)">
        <Field label="Their email" hint="First make sure it is really them."><input v-model="email" type="email" required /></Field>
        <Button type="submit" :busy="busy">Make reset link</Button>
      </form>
    </Panel>
    <CopyLink v-if="link" :link="link" about="Send it to the account owner only. It works once, for one hour." @close="link = null" />
    <Edit
      v-if="edit"
      :key="JSON.stringify([edit.id, edit.plan, edit.paid_until, edit.payments])"
      :c="edit"
      @renew="renew = $event"
      @cancel="undo = $event"
      @close="open = null"
      @saved="open = null"
    />
    <Renew v-if="renew" :c="renew" @close="renew = null" @saved="renew = null" />
    <CancelPayment v-if="undo" :p="undo" @close="undo = null" @done="undo = null" />
  </Page>
</template>
