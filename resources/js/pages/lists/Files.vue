<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Ask, Button, Empty, IconButton, Page, Panel, Table } from '@/components/ui'
import { useAction, useApp, useCompanyApi } from '@/lib'
import { pickFile, size } from '@/lib/lists.js'

defineProps(['list'])
const { allowed, company } = useApp()
const call = useCompanyApi()
const [go, busy] = useAction()
const ask = ref(null)
const columns = [
  { key: 'name', label: 'File' },
  { key: 'number', label: 'Attached to' },
  { key: 'size', label: 'Size', type: 'num' },
  { key: 'user', label: 'Added by' },
  { key: 'created_at', label: 'Added', type: 'time' },
  { key: 'x', label: '' }
]
async function add() {
  const file = await go(pickFile)
  if (file) go(() => call('/files', { method: 'POST', body: { file } }), 'File added')
}
const remove = async () => {
  await call(`/files/${ask.value.id}`, { method: 'DELETE' })
  ask.value = null
}
</script>

<template>
  <Page title="Documents" sub="Scanned bills, agreements and tax papers. PDF or image, up to 5 MB each.">
    <template v-if="allowed('purchase.write')" #actions>
      <Button kind="primary" icon="plus" :busy="busy" @click="add">Add file</Button>
    </template>
    <Panel>
      <Table :rows="list.rows" :columns="columns">
        <template #name="{ row: f }">
          <a :href="`/api/c/${company.id}/files/${f.id}`">{{ f.name }}</a>
        </template>
        <template #number="{ row: f }">
          <Link v-if="f.document_id" :href="`/paper/${f.document_id}`">{{ f.number || 'Draft' }}</Link>
        </template>
        <template #size="{ row: f }">{{ size(f.size) }}</template>
        <template #x="{ row: f }">
          <IconButton v-if="allowed('approve')" name="bin" :label="`Delete ${f.name}`" @click="ask = f" />
        </template>
        <template #empty>
          <Empty title="No files yet" />
        </template>
      </Table>
    </Panel>
    <Ask
      v-if="ask"
      :title="`Delete ${ask.name}?`"
      text="The file is removed for everyone. This cannot be undone."
      danger
      action="Delete file"
      :yes="remove"
      @close="ask = null"
    />
  </Page>
</template>
