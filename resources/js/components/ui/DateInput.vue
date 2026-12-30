<script setup>
import { computed, ref, useTemplateRef } from 'vue'
import { AD_MONTHS, BS_MONTHS, adToBs, bsToAd, dateMode, daysInBsMonth, iso, isValidAd, isValidBs, parts, showDate, todayAd } from '@/lib'
import Icon from './Icon.vue'
import Pop from './Pop.vue'

/** One calendar for both eras. Each day shows its other date underneath. The model is always an AD date, 2026-07-17. */
const { clearable } = defineProps({ clearable: Boolean, label: String })
const value = defineModel({ type: String })
const box = useTemplateRef('box')
const open = ref(false), typing = ref(null), view = ref(null) // view: the year and month on show
const bs = computed(() => dateMode.value === 'BS')
const shown = computed(() => showDate(value.value, dateMode.value))
const today = todayAd()

function start() {
  view.value = parts(showDate(value.value || today, dateMode.value)).slice(0, 2)
  open.value = true
}
function close() {
  open.value = false
  typing.value = null
}
function type(text) {
  typing.value = text
  const v = text.trim().replace(/[/. ]/g, '-').replace(/^(\d{4})-(\d{1,2})-(\d{1,2})$/, (_, y, m, d) => iso(+y, +m, +d))
  if (bs.value ? isValidBs(v) : isValidAd(v)) {
    value.value = bs.value ? bsToAd(v) : v
    view.value = parts(v).slice(0, 2)
  } else if (!v && clearable) value.value = null
}
function step(n) {
  const at = view.value[0] * 12 + view.value[1] - 1 + n, year = Math.floor(at / 12)
  if (!bs.value || (year >= 2000 && year <= 2090)) view.value = [year, (at % 12) + 1]
}
function pick(day) {
  value.value = day
  close()
}
function key(e) {
  if (e.key === 'Escape' && open.value) {
    e.preventDefault()
    e.stopPropagation()
    open.value = false
  }
  if (e.key === 'Tab') open.value = false
}

const month = computed(() => {
  const [y, m] = view.value, first = bs.value ? bsToAd(iso(y, m, 1)) : iso(y, m, 1)
  const length = bs.value ? daysInBsMonth(y, m) : new Date(Date.UTC(y, m, 0)).getUTCDate()
  const days = Array.from({ length }, (_, i) => {
    const ad = new Date(Date.parse(first) + i * 864e5).toISOString().slice(0, 10), ok = isValidAd(ad)
    return { ad, ok, n: i + 1, other: ok ? +(bs.value ? ad : adToBs(ad)).slice(8) : '' }
  })
  return { title: `${(bs.value ? BS_MONTHS : AD_MONTHS)[m - 1]} ${y}`, lead: new Date(first).getUTCDay(), days }
})
</script>

<template>
  <div ref="box" class="date">
    <input type="text" inputmode="numeric" placeholder="YYYY-MM-DD" autocomplete="off" :aria-label="label" :value="typing ?? shown" :aria-invalid="(typing !== null && typing !== shown && !!typing.trim()) || undefined" @focus="start" @click="start" @input="type($event.target.value)" @blur="typing = null" @keydown="key" />
    <em>{{ dateMode }}</em>
    <Pop v-if="open" :anchor="box" :width="272" @close="close">
      <div class="cal">
        <header>
          <button type="button" aria-label="Previous month" @click="step(-1)"><Icon name="left" :size="16" /></button>
          <strong>{{ month.title }}</strong>
          <button type="button" aria-label="Next month" @click="step(1)"><Icon name="right" :size="16" /></button>
        </header>
        <div class="days">
          <b v-for="(d, i) in 'SMTWTFS'" :key="i">{{ d }}</b>
          <i v-for="i in month.lead" :key="i" />
          <button v-for="day in month.days" :key="day.ad" type="button" :disabled="!day.ok" :class="day.ad === value ? 'on' : day.ad === today ? 'today' : ''" :aria-label="showDate(day.ad, dateMode, true)" @click="pick(day.ad)">{{ day.n }}<small>{{ day.other }}</small></button>
        </div>
        <footer>
          <button type="button" @click="pick(today)">Today</button>
          <span v-if="value">{{ showDate(value, bs ? 'AD' : 'BS', true) }} {{ bs ? 'AD' : 'BS' }}</span>
        </footer>
      </div>
    </Pop>
  </div>
</template>
