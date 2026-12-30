<script setup>
import { computed, onMounted, onUnmounted, ref, useTemplateRef, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import Figure from '@/components/reports/Figure.vue'
import { Cell, Empty, Icon, IconButton } from '@/components/ui'
import { nav } from '@/lib'
import { ROOMY, SOLID, TONE, compare, isNum, valueOf } from '@/lib/report-table.js'

const { data, rows, columns, grouped } = defineProps({ data: Object, rows: Array, totals: Object, partial: Boolean, columns: Array, grouped: Boolean, compact: Boolean, label: String })
const wrap = useTemplateRef('wrap')
const sort = ref(null)
const size = ref(100)
const page = ref(0)
const all = ref(false)
const free = computed(() => !data.structured && !data.entries && !data.running)
const by = computed(() => (free.value && grouped ? data.groupBy : null))
/** What one "row" of the pager is. A voucher in the journal stays in one piece. */
const units = computed(() => {
  if (data.entries) {
    const out = []
    for (const r of rows) {
      if (r._kind === 'entry') out.push([r])
      else out.at(-1).push(r)
    }
    return out
  }
  let list = rows
  const c = sort.value && columns.find(x => x.key === sort.value.key)
  if (free.value && c) {
    const f = compare(c)
    list = [...rows].sort((a, b) => (sort.value.down ? -f(a, b) : f(a, b)))
  }
  if (by.value) {
    const order = new Map()
    for (const r of rows) if (!order.has(r[by.value])) order.set(r[by.value], order.size)
    list = [...list].sort((a, b) => order.get(a[by.value]) - order.get(b[by.value]))
  }
  return list.map(r => [r])
})
const sums = computed(() => {
  if (!by.value) return null
  const m = new Map(),
    keys = columns.filter(c => ['money', 'qty'].includes(c.type) && data.totals?.[c.key] !== undefined).map(c => c.key)
  for (const r of rows) {
    const s = m.get(r[by.value]) ?? { n: 0 }
    s.n++
    for (const k of keys) s[k] = (s[k] || 0) + (r[k] || 0)
    m.set(r[by.value], s)
  }
  return m
})
const start = computed(() => (all.value ? 0 : page.value * size.value))
const end = computed(() => (all.value ? units.value.length : Math.min(units.value.length, start.value + size.value)))
const linkKey = computed(() => (columns.find(c => c.key === 'number') ?? columns[0])?.key)
const cls = (c, i) =>
  [
    isNum(c) && 'r',
    c.shade && 'shade',
    i === 0 && 'stick',
    (['date', 'time'].includes(c.type) || SOLID.includes(c.key)) && 'nb',
    ROOMY.includes(c.key) && 'roomy'
  ]
    .filter(Boolean)
    .join(' ') || undefined
/** The rows on screen, with a heading and a subtotal around each group. */
const body = computed(() => {
  const out = [], group = n => units.value[n]?.[0][by.value]
  units.value.slice(start.value, end.value).forEach((unit, i) => {
    const n = start.value + i, g = by.value && group(n), sum = sums.value?.get(g)
    if (by.value && (i === 0 || group(n - 1) !== g)) out.push({ key: `g${n}`, heading: valueOf(g), count: sum.n })
    unit.forEach((r, j) => out.push({ key: `${n}-${j}`, r, to: data.entries ? null : r._link }))
    if (by.value && (n === units.value.length - 1 || group(n + 1) !== g)) out.push({ key: `t${n}`, total: `Total ${valueOf(g).toLowerCase()}`, sum })
  })
  return out
})
const click = (e, to) => to && !e.target.closest('a') && !getSelection().toString() && nav(to)
const what = computed(() => (data.entries ? 'entries' : 'rows'))
const turn = c =>
  (sort.value = sort.value?.key !== c.key ? { key: c.key, down: isNum(c) } : sort.value.down === isNum(c) ? { key: c.key, down: !isNum(c) } : null)
watch([() => rows, size, sort, by], () => (page.value = 0))
watch(page, () => wrap.value?.scrollTo({ top: 0 }))

// Paper always gets every row
const before = () => (all.value = true), after = () => (all.value = false)
onMounted(() => {
  addEventListener('beforeprint', before)
  addEventListener('afterprint', after)
})
onUnmounted(() => {
  removeEventListener('beforeprint', before)
  removeEventListener('afterprint', after)
})
const Plain = (_, { slots }) => slots.default()
</script>

<template>
  <Empty v-if="!rows.length" :title="partial ? 'Nothing matches these filters' : 'Nothing in this period'">{{ partial ? 'Clear a filter or the search to see more.' : 'Try a longer period.' }}</Empty>
  <template v-else>
    <div ref="wrap" class="grid-wrap" :class="{ compact }" tabindex="0" role="region" :aria-label="label">
      <table class="book">
        <thead>
          <tr>
            <th v-for="(c, i) in columns" :key="c.key" :class="cls(c, i)" :aria-sort="sort?.key === c.key ? sort.down ? 'descending' : 'ascending' : undefined">
              <button v-if="free" type="button" @click="turn(c)">{{ c.label }}<Icon name="down" :size="13" /></button>
              <template v-else>{{ c.label }}</template>
            </th>
          </tr>
        </thead>
        <tbody>
          <template v-for="x in body" :key="x.key">
            <tr v-if="x.heading" class="entry">
              <td :colspan="columns.length"><span class="entry-in"><strong>{{ x.heading }}</strong><small>{{ x.count }} {{ x.count === 1 ? 'row' : 'rows' }}</small></span></td>
            </tr>
            <tr v-else-if="x.total" class="strong">
              <td v-for="(c, i) in columns" :key="c.key" :class="cls(c, i)"><template v-if="i === 0">{{ x.total }}</template><Figure v-else-if="x.sum[c.key] !== undefined" :type="c.type" :v="x.sum[c.key]" /></td>
            </tr>
            <tr v-else-if="x.r._kind === 'entry'" class="entry">
              <td :colspan="columns.length">
                <span class="entry-in"><span>{{ x.r.kind }}</span> <Link :href="x.r._link">{{ x.r.number || 'Open' }}</Link> <span><Cell :column="{ key: 'date', type: 'date' }" :row="x.r" /></span><span v-if="x.r.status === 'Cancelled'" class="status bad">Cancelled</span><small v-if="x.r.narration">{{ x.r.narration }}</small></span>
              </td>
            </tr>
            <tr v-else :class="[x.r._kind, { go: x.to }]" @click="click($event, x.to)">
              <td v-for="(c, i) in columns" :key="c.key" :class="cls(c, i)">
                <component :is="x.to && c.key === linkKey && x.r[c.key] ? Link : Plain" :href="x.to"><span v-if="TONE[x.r[c.key]] && c.type !== 'money'" class="status" :class="TONE[x.r[c.key]]">{{ x.r[c.key] }}</span><Figure v-else :type="c.type" :v="x.r[c.key]" /></component>
              </td>
            </tr>
          </template>
        </tbody>
        <tfoot v-if="totals">
          <tr>
            <td v-for="(c, i) in columns" :key="c.key" :class="cls(c, i)">
              <Figure v-if="i > 0 && totals[c.key] !== undefined" :type="c.type" :v="totals[c.key]" />
              <template v-else>{{ i === 0 ? partial ? 'Total of rows shown' : 'Total' : '' }}</template>
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
    <div v-if="!data.structured" class="pages">
      <label>Rows <select v-model="size">
        <option v-for="n in [50, 100, 250, 500, 1000]" :key="n" :value="n">{{ n }}</option>
      </select></label>
      <IconButton name="left" label="Previous page" :disabled="!page" @click="page = page - 1" />
      <span>{{ (start + 1).toLocaleString('en-IN') }}–{{ end.toLocaleString('en-IN') }} of {{ units.length.toLocaleString('en-IN') }} {{ what }}</span>
      <IconButton name="right" label="Next page" :disabled="end >= units.length" @click="page = page + 1" />
    </div>
  </template>
</template>
