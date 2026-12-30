<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Empty, Icon, Page, Panel, SearchBox } from '@/components/ui'
import { useApp } from '@/lib'
import { LIST } from '@/lib/reports.js'

const { allowed } = useApp()
const q = ref('')
const t = computed(() => q.value.trim().toLowerCase())
const groups = computed(() =>
  LIST.filter(g => allowed(g[3] || 'reports'))
    .map(g => [g[0], g[1].split(' '), g[2].filter(([k, l]) => (g[3] || allowed('report:' + k)) && l.toLowerCase().includes(t.value))])
    .filter(g => g[2].length)
)
</script>

<template>
  <Page title="Reports">
    <template #actions>
      <SearchBox v-model="q" placeholder="Find a report" />
    </template>
    <Panel>
      <div v-if="groups.length" class="report-grid">
        <section v-for="[title, [icon, tone], items] in groups" :key="title">
          <span class="disc" :class="tone"><Icon :name="icon" :size="22" /></span>
          <h2>{{ title }}</h2>
          <ul>
            <li v-for="[k, l] in items" :key="k"><Link :href="`/reports/${k}`">{{ l }}</Link></li>
          </ul>
        </section>
      </div>
      <Empty v-else title="No report has that name" />
    </Panel>
  </Page>
</template>
