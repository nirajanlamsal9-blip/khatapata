<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Button, Icon, Modal } from '@/components/ui'
import { store, useApp } from '@/lib'
import { FIRST, GROUPS } from '@/lib/quick-links.js'

const { allowed, me } = useApp()
const key = computed(() => 'quick2-' + me.value.id)
const on = ref(
  (() => {
    const s = store.get(key.value, null),
      old = store.get('quick-' + me.value.id, null)
    return Array.isArray(s) ? s : Array.isArray(old) ? [...old, 'receivable'] : FIRST
  })()
)
const pick = ref(null)
const groups = computed(() =>
  GROUPS.map(([g, l]) => [
    g,
    l.filter(x => allowed(x[4]) && allowed('at:' + x[2]) && (!x[2].startsWith('/reports/') || allowed('report:' + x[2].slice(9))))
  ]).filter(g => g[1].length)
)
const all = computed(() => groups.value.flatMap(g => g[1]))
const shown = computed(() => on.value.map(id => all.value.find(l => l[0] === id)).filter(Boolean))
const keep = v => {
  on.value = v
  store.set(key.value, v)
}
</script>

<template>
  <nav class="quick" aria-label="Quick links">
    <Link v-for="l in shown" :key="l[0]" :href="l[2]"><Icon :name="l[3]" />{{ l[1] }}</Link>
    <button type="button" @click="pick = on"><Icon name="edit" :size="18" />{{ shown.length ? 'Change' : 'Choose quick links' }}</button>
  </nav>
  <Modal v-if="pick" wide title="Quick links" @close="pick = null">
    <form @submit.prevent="keep(pick); pick = null">
      <p class="lead">Tick what you use most. It shows on your Home page.</p>
      <div class="quick-pick">
        <fieldset v-for="[g, list] in groups" :key="g">
          <legend>{{ g }}</legend>
          <label v-for="[id, l,, icon] in list" :key="id">
            <input type="checkbox" :checked="pick.includes(id)" @change="pick = $event.target.checked ? [...pick, id] : pick.filter(x => x !== id)" />
            <Icon :name="icon" :size="18" />
            <span>{{ l }}</span>
          </label>
        </fieldset>
      </div>
      <footer>
        <Button @click="pick = FIRST">Back to standard</Button>
        <Button @click="pick = null">Discard</Button>
        <Button type="submit" kind="primary">Save quick links</Button>
      </footer>
    </form>
  </Modal>
</template>
