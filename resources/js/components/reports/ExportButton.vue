<script setup>
import { computed, ref, useTemplateRef } from 'vue'
import FileMark from '@/components/reports/FileMark.vue'
import { Button, Icon, Modal, Pop } from '@/components/ui'
import { api, showDate, toast, todayAd, useAction, useApp } from '@/lib'
import { copy, files, ink, save, tableOf } from '@/lib/export.js'

/** Lists: name, columns, rows, and `path` when the list has more pages. Reports: `make(forPaper)` gives { sub, columns, rows }. */
const { name, columns, rows, path, total, make, org } = defineProps({ name: String, columns: Array, rows: Array, path: String, total: Number, make: Function, disabled: Boolean, org: String })
const { company: books, dateMode } = useApp()
const company = computed(() => (org ? { name: org } : books.value))
const open = ref(false)
const sheet = ref(null)
const b = useTemplateRef('b')
const [go, busy] = useAction()
const everyRow = async () => {
  if (!path || !(total > rows.length)) return rows
  const out = [],
    [base, q] = path.split('?'),
    p = new URLSearchParams(q)
  p.set('limit', 200)
  do {
    p.set('offset', out.length)
    const d = await api(`/c/${company.value.id}${base}?${p}`)
    if (!d.rows.length) break
    out.push(...d.rows)
    if (out.length >= d.total) break
  } while (true)
  return out
}
const build = async paper => {
  const x = make ? make(paper) : { columns, rows: await everyRow() }
  return {
    org: company.value.name + (company.value.pan ? `, ${company.value.vat_registered ? 'VAT' : 'PAN'} no. ${company.value.pan}` : ''),
    title: name,
    sub: x.sub ?? '',
    ...tableOf(x.columns, x.rows, dateMode.value, paper)
  }
}
const file = computed(() =>
  `${company.value.name} ${name} ${showDate(todayAd(), dateMode.value)}`
    .replace(/[\\/:*?"<>|\u0000-\u001f]+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
)
const pick = kind => {
  open.value = false
  go(async () => {
    const [t, f] = await Promise.all([build(kind === 'pdf'), files()])
    if (kind === 'sheets') return (sheet.value = f.toTabs(t))
    if (kind === 'excel') save(await f.toExcel(t), file.value + '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
    else {
      await document.fonts.ready
      save(await f.toPdf(t, { ink, made: `${company.value.name}, ${showDate(todayAd(), dateMode.value, true)}` }), file.value + '.pdf', 'application/pdf')
    }
    toast(kind === 'excel' ? 'Excel file downloaded' : 'PDF downloaded')
  })
}
const paste = /Mac|iPhone|iPad/.test(navigator.platform) ? 'Cmd + V' : 'Ctrl + V'
const openSheet = async () => {
  await copy(sheet.value)
  Object.assign(document.createElement('a'), { href: 'https://docs.google.com/spreadsheets/create', target: '_blank', rel: 'noopener noreferrer' }).click()
  sheet.value = null
}
</script>

<template>
  <button
    ref="b"
    type="button"
    class="btn"
    aria-haspopup="menu"
    :aria-expanded="open"
    :aria-busy="busy || undefined"
    :disabled="busy || disabled || !make && !rows.length"
    @click="open = !open"
  ><Icon name="csv" :size="18" />Export<Icon name="down" :size="16" /></button>
  <Pop v-if="open" :anchor="b" :width="230" align="right" class="menu export-menu" @close="open = false">
    <div role="menu">
      <button
        v-for="[k, l, s] in [['excel', 'Excel', '.xlsx file'], ['sheets', 'Google Sheets', 'Opens a new sheet'], ['pdf', 'PDF', 'To send or print']]"
        :key="k"
        type="button"
        role="menuitem"
        @click="pick(k)"
      >
        <FileMark :kind="k" />
        <span>{{ l }}<small>{{ s }}</small></span>
      </button>
    </div>
  </Pop>
  <Modal v-if="sheet !== null" title="Export to Google Sheets" @close="sheet = null">
    <form @submit.prevent="go(openSheet)">
      <ol class="sheet-steps">
        <li>Press the button below. It copies the table and opens a new Google Sheet.</li>
        <li>In the new sheet, press <kbd>{{ paste }}</kbd>.</li>
      </ol>
      <footer>
        <Button @click="sheet = null">Go back</Button>
        <Button type="submit" kind="primary" :busy="busy">Copy and open Google Sheets</Button>
      </footer>
    </form>
  </Modal>
</template>
