<script setup>
import { computed, ref } from 'vue'
import OtpForm from '@/components/auth/OtpForm.vue'
import Company from '@/components/organizations/Company.vue'
import { Ask, Button, Empty, Field, Icon, Modal, Page, Panel, SearchBox, Status, Tabs } from '@/components/ui'
import OrgFrame from '@/layouts/OrgFrame.vue'
import { send, store, toast, useAction, useApp, useDate } from '@/lib'
import { ROLES } from '@/shared/permissions.js'

const { list: data, ask: asking } = defineProps(['list', 'ask'])
const { me, openCompany } = useApp()
const d = useDate()
const tab = ref(asking ? 'requests' : 'mine')
const q = ref('')
const look = ref(store.get('org-look', 'list'))
const leave = ref(null)
const ask = ref(asking && me.value.email_verified)
const code = ref('')
const otp = ref(null)
const [go, busy] = useAction()
const companies = computed(() => me.value.companies.filter(c => `${c.name} ${c.pan ?? ''}`.toLowerCase().includes(q.value.trim().toLowerCase())))
const view = l => {
  look.value = l
  store.set('org-look', l)
}
const n = computed(() => data.invitations.length)

const sendCode = async () => (otp.value = await send('/auth/confirm-email'))
function confirmed() {
  otp.value = null
  toast('Email confirmed')
}
async function request() {
  await send('/auth/requests', 'post', { code: code.value })
  ask.value = false
  code.value = ''
}
async function leaveIt() {
  const { id, name } = leave.value
  await send(`/auth/leave/${id}`)
  leave.value = null
  toast(`You left ${name}`)
}
</script>

<template>
  <OrgFrame>
    <template #action>
      <Button v-if="me.platform_admin" icon="gear" to="/super">Super admin</Button>
      <Button icon="plus" to="/new-company">Add organization</Button>
    </template>
    <Page
      :title="{ mine: `Welcome, ${me.name.split(' ')[0]}`, requests: 'Requests to join', invites: 'Invitations' }[tab]"
      :sub="{ mine: me.companies.length ? 'Choose the organization you want to work in.' : 'Add your business to open its books, or join one with a code.', requests: 'Ask to join a company that already uses Khatapataapp. The owner gives you its code.', invites: 'Companies that want you on their team.' }[tab]"
    >
      <template #tabs>
        <Tabs v-model="tab" :items="[['mine', 'Your organizations'], ['requests', 'Requests'], ['invites', n ? `Invitations (${n})` : 'Invitations']]" />
      </template>
      <template #actions>
        <template v-if="tab === 'mine' && me.companies.length > 0">
          <SearchBox v-model="q" placeholder="Search organizations" />
          <div class="seg" role="group" aria-label="Layout">
            <button v-for="[k, l] in [['list', 'List'], ['grid', 'Grid']]" :key="k" type="button" :aria-pressed="look === k" :aria-label="l" :title="l" @click="view(k)">
              <Icon :name="k" :size="18" />
            </button>
          </div>
        </template>
        <Button v-else-if="tab === 'requests' && me.email_verified" kind="primary" icon="plus" @click="ask = true">Ask to join</Button>
      </template>
      <template v-if="tab === 'mine'">
        <ul v-if="companies.length" class="org-list" :class="look">
          <Company v-for="c in companies" :key="c.id" :c="c" @open="openCompany(c.id)" @leave="leave = c" />
        </ul>
        <Panel v-else>
          <Empty :title="q ? 'No organization has that name' : 'No organizations yet'">
            <template v-if="!q" #action>
              <Button kind="primary" to="/new-company">Add organization</Button>
            </template>
          </Empty>
        </Panel>
      </template>
      <Panel v-else-if="!me.email_verified">
        <Empty title="Confirm your email first"><template #action>
          <Button kind="primary" :busy="busy" @click="go(sendCode)">Send me a code</Button>
        </template>So only you can see invites sent to {{ me.email }}.</Empty>
      </Panel>
      <Panel v-else-if="tab === 'requests'">
        <ul v-if="data.requests.length" class="rows">
          <li v-for="r in data.requests" :key="r.id">
            <span>{{ r.company }}<small>Asked on {{ d(new Date(r.created_at + 345 * 6e4).toISOString().slice(0, 10)) }}</small></span>
            <span class="inline">
              <Status :of="r.status === 'pending' ? 'waiting' : 'declined'" />
              <Button
                v-if="r.status === 'pending'"
                kind="small"
                @click="go(() => send(`/auth/requests/${r.id}`, 'delete'), 'Request withdrawn')"
              >Withdraw</Button>
            </span>
          </li>
        </ul>
        <Empty v-else title="No requests">Ask the owner for the company code, found under Users and permissions.</Empty>
      </Panel>
      <Panel v-else>
        <ul v-if="n" class="rows">
          <li v-for="i in data.invitations" :key="i.id">
            <span>{{ i.company }}<small>{{ i.invited_by ? `${i.invited_by} invited you as ` : 'You are invited as ' }}{{ ROLES[i.role].label.toLowerCase() }}</small></span>
            <span class="inline">
              <Button
                kind="primary small"
                :busy="busy"
                @click="go(() => send(`/auth/invitations/${i.id}/accept`), `You joined ${i.company}`)"
              >Accept</Button>
              <Button kind="small" :busy="busy" @click="go(() => send(`/auth/invitations/${i.id}`, 'delete'), 'Invite declined')">Decline</Button>
            </span>
          </li>
        </ul>
        <Empty v-else title="No invitations">When someone invites {{ me.email }}, it shows here.</Empty>
      </Panel>
    </Page>
    <Modal v-if="otp" title="Confirm your email" @close="otp = null"><OtpForm :start="otp" @done="confirmed" /></Modal>
    <Modal v-if="ask" title="Ask to join a company" @close="ask = false">
      <form @submit.prevent="go(request, 'Request sent. You will get an email when it is accepted')">
        <Field label="Company code" hint="8 letters and numbers">
          <input required maxlength="12" autocapitalize="characters" :value="code" @input="code = $event.target.value.toUpperCase()" />
        </Field>
        <footer><Button @click="ask = false">Discard</Button><Button type="submit" kind="primary" :busy="busy">Ask to join</Button></footer>
      </form>
    </Modal>
    <Ask
      v-if="leave"
      :title="`Leave ${leave.name}?`"
      text="You lose access at once. What you entered stays in its books."
      danger
      action="Leave"
      :yes="leaveIt"
      @close="leave = null"
    />
  </OrgFrame>
</template>
