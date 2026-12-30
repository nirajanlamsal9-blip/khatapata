<script setup>
import { computed, ref, useTemplateRef, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import ExportButton from '@/components/reports/ExportButton.vue'
import ManyPicker from '@/components/reports/ManyPicker.vue'
import NeedPicker from '@/components/reports/NeedPicker.vue'
import ReportTable from '@/components/reports/ReportTable.vue'
import { Button, Check, DateInput, Empty, Icon, Page, Panel, Period, Pop, SearchBox } from '@/components/ui'
import { fiscalYear, presets, showDate, store, todayAd, useAction, useApp, useCompanyApi, useDate } from '@/lib'
import { narrow, valueOf } from '@/lib/report-table.js'
import { NEED, NONE, same, years } from '@/lib/reports.js'

const { reportKey: key, report } = defineProps({ reportKey: String, report: Object })
const { allowed, company, dateMode } = useApp()
const d = useDate()
const call = useCompanyApi()
const [go, busy] = useAction()

// What the report on screen was made with. The address and the server's memory of the last period hold it.
const asked = () => new URLSearchParams(location.search)
const usual = presets()[0]
const period = computed(() => ({ from: report.from || usual.from, to: report.to || usual.to }))
const ids = ref(Object.fromEntries(Object.values(NEED).map(k => [k, asked().get(k) || undefined])))
const by = ref(asked().get('by') ?? 'due')
const loading = ref(false)
// what is typed in the filter bar waits here until Generate is pressed
const draft = ref({ period: period.value, ids: ids.value, by: by.value, filters: NONE })
const filters = ref(NONE)
const find = ref('')
const more = ref(false)
const look = ref({ hidden: [], compact: false, grouped: true, hideZero: false, ...store.get('report-' + key, {}) })
const change = x => {
  const v = { ...look.value, ...x }
  look.value = v
  store.set('report-' + key, v)
}
const menu = ref(false)
const mBtn = useTemplateRef('mBtn')
const shown = computed(() => (!report.pick ? narrow(report, filters.value, find.value, look.value.hideZero) : null))
const columns = computed(() => report.columns.filter((c, i) => i === 0 || !look.value.hidden.includes(c.key)))
const options = computed(() => {
  const m = {}
  for (const c of [...(report.filterColumns ?? []), ...report.columns])
    if (c.filter)
      m[c.key] = [...new Set(report.rows.filter(r => !r._kind || r._kind === 'entry').map(r => valueOf(r[c.key])))].sort((a, b) =>
        a.localeCompare(b, 'en', { numeric: true })
      )
  return m
})
const needs = computed(() => report.needs ?? [])
const fields = computed(() =>
  [...(report.filterColumns ?? []), ...report.columns].filter(
    c => c.filter && (c.filter === 1 || options.value[c.key].length > 1 || filters.value[c.key]?.length)
  )
)
const first = computed(() => fields.value.filter(c => c.filter === 1))
const rest = computed(() => fields.value.filter(c => c.filter === 2))
const waiting = computed(() => !same(draft.value, { period: period.value, ids: ids.value, by: by.value, filters: filters.value }))
const extra = computed(() => rest.value.length > 0)
function generate() {
  const x = draft.value
  filters.value = x.filters
  if (same([x.period, x.ids, x.by], [period.value, ids.value, by.value])) return router.reload({ only: ['report'] })
  ids.value = x.ids
  by.value = x.by
  const query = Object.fromEntries(Object.entries({ ...x.period, ...x.ids, by: x.by === 'bill' ? x.by : undefined }).filter(([, v]) => v))
  router.get(location.pathname, query, { only: ['report'], preserveState: true, preserveScroll: true, replace: true, onStart: () => (loading.value = true), onFinish: () => (loading.value = false) })
}
const when = computed(() =>
  report.noDates
    ? `Checked ${d(todayAd(), true)}`
    : report.asOf
      ? `As at ${d(report.to, true)}`
      : report.fiscal
        ? ''
        : `For the period ${d(report.from, true)} to ${d(report.to, true)}`
)
/** The table as a file. Paper keeps the groups and voucher headings; a spreadsheet gets plain rows it can sort and add up. */
const forFile = paper => {
  const flat = report.entries && !paper,
    out = flat ? (report.csvColumns ?? columns.value) : columns.value,
    total = shown.value.totals
      ? [
          {
            ...Object.fromEntries(Object.entries(shown.value.totals).filter(([k]) => out.some(c => c.key === k))),
            [out[0].key]: null,
            ...(out.find(c => c.type === 'text' || !c.type) ? { [out.find(c => c.type === 'text' || !c.type).key]: 'Total' } : {}),
            _kind: 'total'
          }
        ]
      : []
  let rows = flat ? shown.value.rows.filter(r => !r._kind) : shown.value.rows
  if (paper && report.entries)
    rows = rows.map(r =>
      r._kind === 'entry'
        ? {
            _kind: 'entry',
            _across: [r.kind, r.number, showDate(r.date, dateMode.value), r.status === 'Cancelled' && 'Cancelled', r.narration].filter(Boolean).join('   ')
          }
        : r
    )
  else if (paper && report.groupBy && look.value.grouped && !report.structured && !report.running) {
    const by = report.groupBy,
      sets = new Map(),
      add = columns.value.filter(c => ['money', 'qty'].includes(c.type) && report.totals?.[c.key] !== undefined).map(c => c.key)
    for (const r of rows) sets.set(r[by], [...(sets.get(r[by]) ?? []), r])
    rows = [...sets].flatMap(([g, list]) => [
      { _kind: 'group', _across: valueOf(g) },
      ...list,
      {
        ...Object.fromEntries(add.map(k => [k, list.reduce((t, r) => t + (r[k] || 0), 0)])),
        [columns.value[0].key]: `Total ${valueOf(g).toLowerCase()}`,
        _kind: 'strong'
      }
    ])
  }
  return { sub: [report.subtitle, when.value].filter(Boolean).join('. '), columns: out, rows: [...rows, ...total] }
}
const ready = computed(() => shown.value?.rows.length > 0)
function pickYear(start) {
  const y = years().find(y => y.startYear === start)
  draft.value = { ...draft.value, period: { from: y.start, to: y.to } }
}
function pickValues(c, v) {
  const f = { ...draft.value.filters, [c.key]: v }
  if (!v.length) delete f[c.key]
  draft.value = { ...draft.value, filters: Object.keys(f).length ? f : NONE }
}
// A period the server made shorter or longer shows in the boxes too
watch(period, p => (draft.value = { ...draft.value, period: p }))
</script>

<template>
  <Page :title="report.title">
    <template #crumb>
      <Link href="/reports">Reports</Link>
      <Icon name="right" :size="14" />
    </template>
    <template #actions>
      <Button
        v-if="key === 'vat-summary' && allowed('approve')"
        :busy="busy"
        @click="go(() => call('/vat-settlement', { method: 'POST', body: { date: report.to } }), 'VAT moved to “VAT payable to tax office”')"
      >Settle VAT to {{ d(report.to) }}</Button>
      <ExportButton :name="report.title" :make="forFile" :disabled="!ready" />
      <button ref="mBtn" type="button" class="btn" :aria-expanded="menu" @click="menu = !menu"><Icon name="gear" :size="18" />Options</button>
      <Link class="icon-btn" href="/reports" aria-label="Close report" title="Close report"><Icon name="x" /></Link>
      <Pop v-if="menu" :anchor="mBtn" :width="270" align="right" class="look" @close="menu = false">
        <Check :model-value="look.compact" label="Small rows" @update:model-value="change({ compact: $event })" />
        <Check v-if="report.groupBy" :model-value="look.grouped" label="Group with subtotals" @update:model-value="change({ grouped: $event })" />
        <Check v-if="report.zero" :model-value="look.hideZero" label="Hide zero balances" @update:model-value="change({ hideZero: $event })" />
        <template v-if="report.columns.length > 2">
          <h3>Columns</h3>
          <Check
            v-for="c in report.columns.slice(1)"
            :key="c.key"
            :model-value="!look.hidden.includes(c.key)"
            :label="c.label"
            @update:model-value="change({ hidden: $event ? look.hidden.filter(k => k !== c.key) : [...look.hidden, c.key] })"
          />
        </template>
      </Pop>
    </template>
    <Panel v-if="!(report.noDates && !fields.length)" class="ask-bar">
      <form class="filters" @submit.prevent="generate()">
        <label v-if="report.fiscal" class="many">
          <span>Fiscal year</span>
          <select :value="fiscalYear(draft.period.to).startYear" @change="pickYear(Number($event.target.value))">
            <option v-if="!years().some(y => y.startYear === fiscalYear(draft.period.to).startYear)" :value="fiscalYear(draft.period.to).startYear">{{ fiscalYear(draft.period.to).label }}</option>
            <option v-for="y in years()" :key="y.startYear" :value="y.startYear">{{ y.label }}</option>
          </select>
        </label>
        <div v-else-if="!report.noDates" class="many when">
          <span>{{ report.asOf ? 'As at' : 'Period' }}</span>
          <DateInput
            v-if="report.asOf"
            :model-value="draft.period.to"
            label="As at"
            @update:model-value="draft = { ...draft, period: { to: $event, from: draft.period.from > $event ? $event : draft.period.from } }"
          />
          <Period v-else v-model="draft.period" />
        </div>
        <NeedPicker
          v-for="n in needs"
          :key="n"
          :need="n.replace('?', '')"
          :optional="n.endsWith('?')"
          :ids="draft.ids"
          @change="draft = { ...draft, ids: { ...draft.ids, ...$event } }"
        />
        <label v-if="report.methods" class="many">
          <span>Count days from</span>
          <select v-model="draft.by"><option value="due">Due date</option><option value="bill">Bill date</option></select>
        </label>
        <ManyPicker v-for="c in first" :key="c.key" :label="c.label" :options="options[c.key]" :model-value="draft.filters[c.key] ?? []" @update:model-value="pickValues(c, $event)" />
        <template v-if="more">
          <ManyPicker v-for="c in rest" :key="c.key" :label="c.label" :options="options[c.key]" :model-value="draft.filters[c.key] ?? []" @update:model-value="pickValues(c, $event)" />
        </template>
        <Button type="submit" kind="primary" :class="{ waiting }" :busy="loading">Generate</Button>
        <Button v-if="extra" kind="quiet" :aria-expanded="more" @click="more = !more">{{ more ? 'Fewer filters' : `More filters${rest.some(c => filters[c.key]?.length) ? ' (in use)' : ''}` }}</Button>
      </form>
    </Panel>
    <Panel class="report" :class="{ 'is-wide': report.wide || columns.length > 8, 'is-huge': columns.length > 14, stale: loading }">
      <header class="report-head">
        <div>
          <p class="print-only"><strong>{{ company.name }}</strong>{{ company.pan ? `, PAN ${company.pan}` : '' }}</p>
          <h2 class="print-only">{{ report.title }}</h2>
          <p v-if="report.subtitle" class="who">{{ report.subtitle }}</p>
          <p v-if="when">{{ when }}</p>
        </div>
        <span v-if="report.check !== undefined" class="status" :class="report.check ? 'ok' : 'bad'">{{ report.check ? 'Both sides agree' : 'Does not balance' }}</span>
        <SearchBox v-if="!report.structured && !report.pick" v-model="find" placeholder="Find in this report" />
      </header>
      <Empty
        v-if="report.pick"
        :title="`Pick ${{ customer: 'a customer', supplier: 'a supplier', product: 'an item', account: 'an account' }[report.pick]}, then press Generate`"
      />
      <ReportTable v-else v-bind="shown" :data="report" :columns="columns" :grouped="look.grouped" :compact="look.compact" :label="report.title" />
      <p v-if="report.note" class="note">{{ report.note }}</p>
    </Panel>
  </Page>
</template>
