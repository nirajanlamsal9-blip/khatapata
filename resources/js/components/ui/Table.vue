<script setup>
import { Link } from '@inertiajs/vue3'
import { nav } from '@/lib'
import Cell from './Cell.vue'
import Empty from './Empty.vue'

/**
 * columns: [{ key, label, type, text, tone }]. text(row) gives the words of a cell and tone(row) its colour. A slot named after a column's key draws its cells: <template #total="{ row }">.
 * link(row) makes the row open something; without it, @row does the work.
 */
const { link, onRow } = defineProps({ columns: Array, rows: Array, link: Function, onRow: Function, totals: Object })
const right = type => (['money', 'qty', 'num', 'pct'].includes(type) ? 'r' : undefined)
const opens = row => !!(link?.(row) || onRow)
const open = row => (link?.(row) ? nav(link(row)) : onRow(row))
const click = (e, row) => opens(row) && !e.target.closest('a,button,input,select') && !getSelection().toString() && open(row)
</script>

<template>
  <slot v-if="!rows.length" name="empty"><Empty title="Nothing here yet" /></slot>
  <div v-else class="table-wrap">
    <table>
      <thead>
        <tr><th v-for="c in columns" :key="c.key" :class="right(c.type)">{{ c.label }}</th></tr>
      </thead>
      <tbody>
        <tr v-for="(row, i) in rows" :key="row.id != null && !row._kind ? `${row.type ?? ''}${row.id}-${i}` : i" :class="[row._kind, opens(row) && 'go']" @click="click($event, row)">
          <td v-for="(c, k) in columns" :key="c.key" :class="right(c.type)" :data-label="c.label">
            <Link v-if="k === 0 && link?.(row) && ($slots[c.key] || c.text || row[c.key])" :href="link(row)"><slot :name="c.key" :row="row"><Cell :column="c" :row="row" /></slot></Link>
            <button v-else-if="k === 0 && opens(row) && ($slots[c.key] || c.text || row[c.key])" type="button" class="link" @click="open(row)"><slot :name="c.key" :row="row"><Cell :column="c" :row="row" /></slot></button>
            <slot v-else :name="c.key" :row="row"><Cell :column="c" :row="row" /></slot>
          </td>
        </tr>
      </tbody>
      <tfoot v-if="totals">
        <tr>
          <td v-for="(c, i) in columns" :key="c.key" :class="right(c.type)"><Cell v-if="totals[c.key] !== undefined" :column="{ key: c.key, type: c.type }" :row="totals" /><template v-else-if="i === 0">Total</template></td>
        </tr>
      </tfoot>
    </table>
  </div>
</template>
