<script setup>
import { useTemplateRef } from 'vue'
import { Button, Panel } from '@/components/ui'
import { downloadCsv, parseCsv, toast, useAction, useCompanyApi } from '@/lib'
import { HEAD, SAMPLE, toRecord } from '@/lib/settings.js'
import { taxChoices } from '@/shared/calc.js'

const { what, title } = defineProps(['what', 'title'])
const call = useCompanyApi()
const [go, busy] = useAction()
const input = useTemplateRef('input')
const template = () => downloadCsv(`${title} template`, HEAD[what].map((l, i) => ({ label: l, csv: r => r[i] })), [SAMPLE[what]])
const read = file =>
  go(async () => {
    const [head, ...rows] = parseCsv(await file.text()),
      h = head?.map(x => x.trim().toLowerCase()) ?? []
    if (!h.includes('name')) throw new Error('The first row must hold the column names. Download the template to see them')
    const recs = rows.map((r, i) => {
      try {
        return toRecord(what, h, r)
      } catch (e) {
        throw new Error(`Row ${i + 2}: ${e.message}`)
      }
    })
    const r = await call(`/import/${what}`, { method: 'POST', body: { rows: recs } })
    toast(`${r.count} ${title.toLowerCase()} imported`)
  })
function pick(e) {
  const file = e.target.files[0]
  e.target.value = ''
  if (file) read(file)
}
</script>

<template>
  <Panel :title="title">
    <p>Fill the template in Excel, save it as CSV, then choose it here. If any row has a mistake, nothing is imported.</p>
    <p v-if="what === 'products'" class="note">VAT codes: {{ taxChoices().map(([k, v]) => `${k} for ${v.label}`).join(', ') }}.</p>
    <div class="actions">
      <Button icon="csv" @click="template">Template</Button>
      <Button kind="primary" :busy="busy" @click="input.click()">Choose CSV file</Button>
    </div>
    <input ref="input" type="file" hidden accept=".csv,text/csv" @change="pick" />
  </Panel>
</template>
