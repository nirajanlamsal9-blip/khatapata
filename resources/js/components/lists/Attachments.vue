<script setup>
import { Button, Icon, Panel } from '@/components/ui'
import { useAction, useApp, useCompanyApi } from '@/lib'
import { pickFile, size } from '@/lib/lists.js'

/** The scanned papers of one bill. */
const { documentId } = defineProps({ documentId: Number, files: Array })
const { allowed, company } = useApp()
const call = useCompanyApi()
const [go, busy] = useAction()
async function add() {
  const file = await go(pickFile)
  if (file) go(() => call('/files', { method: 'POST', body: { file, document_id: documentId } }), 'File added')
}
</script>

<template>
  <Panel title="Files">
    <template v-if="allowed('purchase.write')" #action>
      <Button kind="quiet" icon="plus" :busy="busy" @click="add">Add</Button>
    </template>
    <ul v-if="files.length" class="rows">
      <li v-for="f in files" :key="f.id">
        <a :href="`/api/c/${company.id}/files/${f.id}`"><Icon name="file" :size="16" />{{ f.name }}</a>
        <small>{{ size(f.size) }}</small>
      </li>
    </ul>
    <p v-else class="quiet">Attach the scanned bill here.</p>
  </Panel>
</template>
