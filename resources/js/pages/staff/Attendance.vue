<script setup>
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import MonthPick from '@/components/staff/MonthPick.vue'
import { Button, Empty, Page, Panel } from '@/components/ui'
import { addDays, toast, useCompanyApi } from '@/lib'
import { NEXT, SAY, SIGN, label } from '@/lib/staff.js'

const { attendance } = defineProps(['attendance'])
const period = computed(() => attendance.period)
const show = month => router.get('/attendance', { period: month }, { preserveScroll: true, preserveState: true })
const call = useCompanyApi()
const marks = ref({}) // 'employee|date' -> absent, half or leave
const days = computed(() =>
  Array.from({ length: attendance.days }, (_, i) => {
    const date = addDays(attendance.start, i)
    return { n: i + 1, date, w: new Date(date).getUTCDay() }
  })
)
/** The next mark for one day. It shows at once and goes back when it cannot be saved. */
const flip = async (e, date) => {
  const k = `${e.id}|${date}`,
    was = marks.value[k] || '',
    to = NEXT[was]
  marks.value = { ...marks.value, [k]: to }
  try {
    await call('/attendance', { method: 'PUT', body: { employee_id: e.id, date, status: to || null }, quiet: true })
  } catch (x) {
    marks.value = { ...marks.value, [k]: was }
    toast(x.message, true)
  }
}
const count = (e, s) => days.value.filter(x => marks.value[`${e.id}|${x.date}`] === s).length
watch(() => attendance, () => (marks.value = Object.fromEntries(attendance.marks.map(m => [`${m.employee_id}|${m.date}`, m.status]))), { immediate: true })
</script>

<template>
  <Page title="Attendance" sub="Everyone counts as present. Tap a day to mark someone absent, half day or on paid leave.">
    <template #actions>
      <MonthPick :model-value="period" @update:model-value="show" />
    </template>
    <Panel>
      <Empty v-if="!attendance.staff.length" title="No employees yet">
        <template #action>
          <Button kind="primary" to="/list/employees?new=1">New employee</Button>
        </template>
      </Empty>
      <template v-else>
        <div class="day-key">
          <span><i class="absent">A</i>Absent, not paid</span>
          <span><i class="half">½</i>Half day, half paid</span>
          <span><i class="leave">L</i>Leave, paid</span>
        </div>
        <p v-if="attendance.locked" class="note">Payroll for {{ label(period) }} is approved, so this month is closed.</p>
        <div class="days-grid">
          <table>
            <thead>
              <tr>
                <th>Employee</th>
                <th v-for="x in days" :key="x.n" :class="{ sat: x.w === 6 }">{{ x.n }}<small>{{ 'SMTWTFS'[x.w] }}</small></th>
                <th>Unpaid</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="e in attendance.staff" :key="e.id">
                <td>{{ e.name }}<small class="block">{{ e.leave_days ? `Leave ${Math.max(0, e.leave_taken - attendance.marks.filter(m => m.employee_id === e.id && m.status === 'leave').length + count(e, 'leave'))} of ${e.leave_days} this year` : e.post }}</small></td>
                <td v-for="x in days" :key="x.n">
                  <i v-if="e.join_date && x.date < e.join_date || e.left_date && x.date > e.left_date">·</i>
                  <button
                    v-else
                    type="button"
                    :class="marks[`${e.id}|${x.date}`] || ''"
                    :disabled="attendance.locked"
                    :aria-label="`${e.name}, ${x.n} ${label(period)}: ${SAY[marks[`${e.id}|${x.date}`] || '']}`"
                    @click="flip(e, x.date)"
                  >{{ SIGN[marks[`${e.id}|${x.date}`] || ''] ?? '' }}</button>
                </td>
                <td><b>{{ count(e, 'absent') + count(e, 'half') / 2 || '–' }}</b></td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
    </Panel>
  </Page>
</template>
