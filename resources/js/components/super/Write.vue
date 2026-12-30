<script setup>
import { ref } from 'vue'
import Article from '@/components/public/Article.vue'
import { Ask, Button, Check, Empty, Field, Modal, Panel, Table } from '@/components/ui'
import { send, toast, useAction } from '@/lib'
import { HELP } from '@/lib/write.js'
import { LOOKS } from '@/lib/blog.js'

defineProps({ posts: Array })
const f = ref(null)
const see = ref(false)
const ask = ref(false)
const [go, busy] = useAction()
const put = x => (f.value = { ...f.value, ...x })
const edit = p => {
  see.value = false
  f.value = { ...p }
}
const save = () =>
  go(async () => {
    const { id, title, summary, body, look, live } = f.value
    await send('/platform/posts' + (id ? `/${id}` : ''), id ? 'put' : 'post', { title, summary, body, look, live: !!live })
    f.value = null
  }, f.value.live ? 'Article is on your blog' : 'Saved. Visitors cannot see it yet')
const columns = [
  { key: 'title', label: 'Title' },
  { key: 'created_at', label: 'Written', type: 'time' },
  { key: 'live', label: 'State' }
]
const remove = async () => {
  await send(`/platform/posts/${f.value.id}`, 'delete')
  ask.value = false
  f.value = null
  toast('Deleted')
}
</script>

<template>
  <Panel title="Articles">
    <template #action>
      <Button kind="primary" icon="plus" @click="edit({ title: '', summary: '', body: '', look: 0, live: 1 })">New article</Button>
    </template>
    <Table :rows="posts" :columns="columns" @row="edit">
      <template #title="{ row: p }">{{ p.title }}<small class="block">{{ p.summary }}</small></template>
      <template #live="{ row: p }">
        <span v-if="p.live" class="status ok">On the blog</span>
        <span v-else class="status warn">Hidden</span>
      </template>
      <template #empty>
        <Empty title="No articles yet" />
      </template>
    </Table>
    <Modal v-if="f" wide :title="f.id ? 'Edit article' : 'New article'" @close="f = null">
      <form @submit.prevent="save">
        <div v-if="see" class="post-preview"><h1>{{ f.title }}</h1><Article :text="f.body" /></div>
        <template v-else>
          <Field label="Title"><input v-model="f.title" v-focus required maxlength="140" /></Field>
          <Field label="Short text" hint="One sentence for the list of articles."><input v-model="f.summary" required maxlength="240" /></Field>
          <Field label="Article" :hint="HELP"><textarea v-model="f.body" required rows="13" maxlength="30000" /></Field>
          <div class="field">
            <span>Picture</span>
            <div class="chips" role="group" aria-label="Picture">
              <button v-for="([, l], i) in LOOKS" :key="l" type="button" :aria-pressed="f.look === i" @click="put({ look: i })">{{ l }}</button>
            </div>
          </div>
          <Check v-model="f.live" label="Show it on the blog" />
        </template>
        <footer>
          <Button v-if="f.id" icon="bin" @click="ask = true">Delete</Button>
          <Button :disabled="!f.body" @click="see = !see">{{ see ? 'Back to writing' : 'Preview' }}</Button>
          <Button type="submit" kind="primary" :busy="busy" :disabled="see && (!f.title || !f.summary)">Save article</Button>
        </footer>
      </form>
    </Modal>
    <Ask
      v-if="ask"
      title="Delete this article?"
      text="It cannot be brought back. To keep it but hide it, untick “Show it on the blog” instead."
      danger
      action="Delete"
      :yes="remove"
      @close="ask = false"
    />
  </Panel>
</template>
