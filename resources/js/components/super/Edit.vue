<script setup>
import { ref } from 'vue'
import Payments from '@/components/super/Payments.vue'
import { Button, Check, DateInput, Field, Modal } from '@/components/ui'
import { send, useAction } from '@/lib'
import { hasIt, level } from '@/lib/super.js'
import { ROLES } from '@/shared/permissions.js'
import { FEATURES, PLANS, has } from '@/shared/plans.js'
import { FEATURE_NAMES } from '@/shared/access.js'

const { c } = defineProps(['c'])
const emit = defineEmits(['close', 'saved', 'renew', 'cancel'])
const f = ref({ ...c })
const put = x => (f.value = { ...f.value, ...x })
const [go, busy] = useAction()
const all = Object.keys(FEATURES)
const turn = (k, on) => {
  const n = { ...f.value.features }
  if (on === has(level(f.value), k)) delete n[k]
  else n[k] = on
  put({ features: n })
}
async function save() {
  const { plan, trial_ends, paid_until, suspended, features } = f.value
  await send(`/platform/companies/${c.id}`, 'patch', { plan, trial_ends, paid_until: plan === 'free' ? null : paid_until, suspended: !!suspended, features })
  emit('saved')
}
</script>

<template>
  <Modal wide :title="c.name" @close="emit('close')">
    <form @submit.prevent="go(save, `${c.name} saved`)">
      <dl class="facts">
        <div><dt>Kind of business</dt><dd>{{ c.industry || 'Not chosen' }}</dd></div>
        <div><dt>PAN</dt><dd>{{ c.pan || '–' }}</dd></div>
        <div><dt>Phone</dt><dd>{{ c.phone || '–' }}</dd></div>
        <div><dt>Invoices</dt><dd>{{ c.invoices }}</dd></div>
      </dl>
      <fieldset>
        <legend>Subscription</legend>
        <div v-if="!c.mine" class="actions">
          <Button kind="primary small" @click="emit('renew', c)">{{ c.plan === 'free' ? 'Start a paid plan' : 'Renew' }}</Button>
        </div>
        <Payments :c="c" @cancel="emit('cancel', $event)" />
      </fieldset>
      <fieldset>
        <legend>People in this business</legend>
        <ul class="rows">
          <li v-for="p in c.people" :key="p.email">
            <span>{{ p.name }}<small>{{ p.email }}</small></span>
            <span>{{ ROLES[p.role].label }}</span>
          </li>
        </ul>
      </fieldset>
      <fieldset>
        <legend>Features this business can use</legend>
        <div class="feature-ticks">
          <Check
            v-for="k in all"
            :key="k"
            :model-value="hasIt(f, k)"
            :label="FEATURE_NAMES[k]"
            :hint="k in f.features ? f.features[k] ? 'Added for this business' : 'Switched off' : `${PLANS[FEATURES[k].plan].label} plan`"
            @update:model-value="turn(k, $event)"
          />
        </div>
        <div class="actions">
          <Button kind="small" @click="put({ features: Object.fromEntries(c.without.map(k => [k, false])) })">Set by kind of business</Button>
          <Button kind="small" @click="put({ features: {} })">Set by plan only</Button>
        </div>
        <p class="note">Bills, purchases, stock, accounts and tax reports are for everyone. A feature you take away leaves their menu, but nothing they saved is deleted.</p>
      </fieldset>
      <fieldset>
        <legend>Change by hand</legend>
        <div class="grid">
          <Field label="Plan">
            <select v-model="f.plan"><option v-for="[k, p] in Object.entries(PLANS)" :key="k" :value="k">{{ p.label }}</option></select>
          </Field>
          <div v-if="f.plan === 'free'" class="field"><span>Trial ends</span><DateInput v-model="f.trial_ends" label="Trial ends" /></div>
          <div v-else class="field">
            <span>Last day of the plan</span>
            <DateInput v-model="f.paid_until" label="Last day of the plan" clearable />
            <small>Leave it empty for no end.</small>
          </div>
        </div>
        <Check v-model="f.suspended" label="Paused" hint="They can read their books but not change them." />
      </fieldset>
      <footer><Button @click="emit('close')">Discard</Button><Button type="submit" kind="primary" :busy="busy">Save</Button></footer>
    </form>
  </Modal>
</template>
