<script setup>
import { computed, ref } from 'vue'
import { Button, Panel } from '@/components/ui'
import { useAction, useCompanyApi } from '@/lib'
import { LIMITED, REPORTS_AT_FIRST, REPORT_GROUPS } from '@/shared/access.js'
import { ROLES } from '@/shared/permissions.js'

/** Which reports accountants and viewers may open. Owners and admins always see everything. */
const { rights } = defineProps({ rights: Object })
const f = ref({ ...rights })
const call = useCompanyApi()
const [go, busy] = useAction()
const same = computed(() => JSON.stringify(f.value) === JSON.stringify(rights))
const turn = (r, g, on) => (f.value = { ...f.value, [r]: Object.keys(REPORT_GROUPS).filter(k => (k === g ? on : f.value[r].includes(k))) })
</script>

<template>
  <Panel title="Reports they can open">
    <p>Tick what accountants and viewers may see. Owners and admins see every report. Sales staff see none.</p>
    <div class="table-wrap">
      <table class="rights">
        <thead>
          <tr><th>Reports</th><th v-for="r in LIMITED" :key="r">{{ ROLES[r].label }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="[g, [name, about]] in Object.entries(REPORT_GROUPS)" :key="g">
            <td>{{ name }}<span v-if="!REPORTS_AT_FIRST.includes(g)" class="status warn">Sensitive</span><small class="block">{{ about }}</small></td>
            <td v-for="r in LIMITED" :key="r">
              <input type="checkbox" :aria-label="`${name} for ${ROLES[r].label}`" :checked="f[r].includes(g)" @change="turn(r, g, $event.target.checked)" />
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="actions">
      <Button :disabled="same" @click="f = { ...rights }">Undo changes</Button>
      <Button
        kind="primary"
        :busy="busy"
        :disabled="same"
        @click="go(() => call('/report-rights', { method: 'PUT', body: f }), 'Report access saved')"
      >Save report access</Button>
    </div>
  </Panel>
</template>
