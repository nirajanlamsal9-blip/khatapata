<script setup>
import { computed, ref } from 'vue'
import CopyLink from '@/components/settings/CopyLink.vue'
import JoinRequest from '@/components/settings/JoinRequest.vue'
import ReportAccess from '@/components/settings/ReportAccess.vue'
import { Ask, Button, Field, IconButton, Page, Panel, Table } from '@/components/ui'
import { toast, useAction, useApp, useCompanyApi } from '@/lib'
import { ROLES } from '@/shared/permissions.js'

const { team } = defineProps(['team'])
const { me, company, allowed } = useApp()
const call = useCompanyApi()
const [go, busy] = useAction()
const f = ref({ email: '', role: 'accountant' })
const link = ref(null)
const ask = ref(null)
const roles = computed(() => Object.entries(ROLES).filter(([k]) => k !== 'owner' || allowed('owner')))
const copyCode = () => navigator.clipboard.writeText(team.code).then(() => toast('Code copied'), () => {})
async function invite() {
  const r = await call('/team', { method: 'POST', body: f.value })
  link.value = { ...r, email: f.value.email }
  f.value.email = ''
}
const setRole = (m, role) => go(() => call(`/team/${m.id}`, { method: 'PATCH', body: { role } }), 'Role changed')
const columns = [
  { key: 'name', label: 'Name' },
  { key: 'role', label: 'Role' },
  { key: 'two_step', label: 'Two-step login' },
  { key: 'last_login_at', label: 'Last login', type: 'time' },
  { key: 'x', label: '' }
]
const columns2 = [
  { key: 'email', label: 'Email' },
  { key: 'role', label: 'Role' },
  { key: 'expires_at', label: 'Works until', type: 'time' },
  { key: 'x', label: '' }
]
const remove = async () => {
  await call(`/team/${ask.value.id}`, { method: 'DELETE' })
  ask.value = null
}
</script>

<template>
  <Page title="Users and permissions">
    <Panel title="Invite someone">
      <form class="invite" @submit.prevent="go(invite)">
        <Field label="Email"><input v-model="f.email" type="email" required /></Field>
        <Field label="Role" :hint="ROLES[f.role].about">
          <select v-model="f.role"><option v-for="[k, r] in roles" :key="k" :value="k">{{ r.label }}</option></select>
        </Field>
        <Button type="submit" kind="primary" :busy="busy">Make invite link</Button>
      </form>
    </Panel>
    <Panel title="Company code">
      <p>People can also ask to join by typing this code on their organizations page. Nobody gets in until you accept.</p>
      <div class="copy code-box">
        <code>{{ team.code.slice(0, 4) }}-{{ team.code.slice(4) }}</code>
        <Button @click="copyCode">Copy code</Button>
      </div>
    </Panel>
    <Panel v-if="team.requests.length > 0" title="Waiting to join">
      <JoinRequest v-for="r in team.requests" :key="r.id" :r="r" :roles="roles" />
    </Panel>
    <Panel title="Team">
      <Table :rows="team.members" :columns="columns">
        <template #name="{ row: m }">{{ m.name }}{{ m.id === me.id ? ' (you)' : '' }}<small class="block">{{ m.email }}</small></template>
        <template #role="{ row: m }">
          <template v-if="m.role === 'owner' && !allowed('owner')">Owner</template>
          <select v-else :aria-label="`Role of ${m.name}`" :value="m.role" :disabled="busy" @change="setRole(m, $event.target.value)">
            <option v-for="[k, r] in roles" :key="k" :value="k">{{ r.label }}</option>
          </select>
        </template>
        <template #two_step="{ row: m }">{{ m.two_step ? 'On' : 'Off' }}</template>
        <template #x="{ row: m }">
          <IconButton v-if="m.id !== me.id" name="x" :label="`Remove ${m.name}`" @click="ask = m" />
        </template>
      </Table>
    </Panel>
    <ReportAccess :key="JSON.stringify(team.rights)" :rights="team.rights" />
    <Panel v-if="team.invites.length > 0" title="Invites not yet used">
      <Table :rows="team.invites" :columns="columns2">
        <template #role="{ row: i }">{{ ROLES[i.role].label }}</template>
        <template #x="{ row: i }">
          <Button kind="small" @click="go(() => call(`/invites/${i.id}`, { method: 'DELETE' }), 'Invite withdrawn')">Withdraw</Button>
        </template>
      </Table>
    </Panel>
    <CopyLink
      v-if="link"
      :link="link.link"
      :about="link.emailed ? `We emailed it to ${link.email}. You can also send it yourself. It works once, for 7 days.` : `Send it to ${link.email} yourself. It works once, for 7 days, and is not shown again.`"
      @close="link = null"
    />
    <Ask
      v-if="ask"
      :title="`Remove ${ask.name}?`"
      :text="`They lose access to ${company.name} at once. What they entered stays.`"
      danger
      action="Remove"
      :yes="remove"
      @close="ask = null"
    />
  </Page>
</template>
