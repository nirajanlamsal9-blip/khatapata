<script setup>
import { computed, onMounted, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import Editor from '@/components/lists/Editor.vue'
import ExportButton from '@/components/reports/ExportButton.vue'
import { Button, Empty, Page, Pager, Panel, SearchBox, Table, Tabs } from '@/components/ui'
import { qs, useAction, useApp, useCompanyApi, useFilters } from '@/lib'
import { L } from '@/lib/lists.js'

/** One screen for every simple list: contacts, items, units, deals, tasks and the others in lib/lists.js. */
const { name, kind } = defineProps({ name: String, kind: String, list: Object })
const KINDS = { customers: ['customer', 'Customers'], suppliers: ['supplier', 'Suppliers'], leads: ['lead', 'Leads'] }
const { allowed } = useApp()
const call = useCompanyApi()
const [go] = useAction()

const S = L[name]
const only = KINDS[kind]?.[0], title = KINDS[kind]?.[1] ?? S.many, single = only ?? S.one
const write = computed(() => allowed(S.cap))
const cols = computed(() => S.cols(allowed('books.read')))
const tabKey = S.tabs?.[0]
const { f } = useFilters({ q: '', offset: 0, ...(tabKey ? { [tabKey]: 'all' } : {}) }, ['list'])
const path = computed(() => `/${name}` + qs({ ...f.value, kind: only, all: name === 'accounts' ? 1 : null, ...(tabKey ? { [tabKey]: f.value[tabKey] === 'all' ? null : f.value[tabKey] } : {}) }))

// The form: null, 'new' or the record being changed. A link can open it with ?new=1 or ?edit=5
const asked = new URLSearchParams(location.search)
const form = ref(asked.get('new') ? 'new' : null)
onMounted(() => Number(asked.get('edit')) && go(async () => (form.value = await call(`/${name}/${Number(asked.get('edit'))}`))))
function close() {
  form.value = null
  if (asked.get('new') || asked.get('edit')) router.replace({ url: location.pathname, preserveState: true, preserveScroll: true })
}
</script>

<template>
  <Page :title="title">
    <template #actions>
      <ExportButton :name="title" :columns="cols" :rows="list.rows" :path="path" :total="list.total" />
      <Button v-if="write" kind="primary" icon="plus" @click="form = 'new'">New {{ single }}</Button>
    </template>
    <template v-if="tabKey" #tabs>
      <Tabs :model-value="f[tabKey]" :items="[['all', 'All'], ...Object.entries(S.tabs[1])]" @update:model-value="f = { ...f, offset: 0, [tabKey]: $event }" />
    </template>
    <Panel>
      <div class="filters">
        <SearchBox :model-value="f.q" :placeholder="`Search ${title.toLowerCase()}`" @update:model-value="f = { ...f, q: $event, offset: 0 }" />
      </div>
      <Table :columns="cols" :rows="list.rows" :link="S.link" :on-row="!S.link && write ? row => (form = row) : undefined">
        <template #empty>
          <Empty :title="f.q ? 'Nothing matches' : `No ${title.toLowerCase()} yet`">
            <template v-if="write && !f.q" #action>
              <Button kind="primary" @click="form = 'new'">New {{ single }}</Button>
            </template>
          </Empty>
        </template>
      </Table>
      <Pager v-if="name !== 'accounts'" v-model:offset="f.offset" :total="list.total" :limit="50" />
    </Panel>
    <Editor v-if="form && write" :name="name" :row="form === 'new' ? undefined : form" :init="{ kind: only ?? 'customer' }" @close="close" @saved="close" />
  </Page>
</template>
