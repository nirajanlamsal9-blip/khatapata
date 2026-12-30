<script setup>
import { computed, ref, useTemplateRef, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Icon, Mark, Pop } from '@/components/ui'
import { openCompany, useApp } from '@/lib'
import { ROLES } from '@/shared/permissions.js'
import { MENU } from './menu.js'

defineProps({ open: Boolean })
const page = usePage()
const { company, me, allowed } = useApp()
const address = computed(() => page.url.split('?'))
const at = computed(() => address.value[0])

const groups = computed(() =>
  MENU.map(([label, icon, items, right]) => {
    if (!Array.isArray(items)) return allowed(right) && { label, icon, to: items }
    const visible = items.filter(i => allowed(i[2]) && allowed('at:' + i[1].split('?')[0]))
    return visible.length > 0 && { label, icon, items: visible.map(([name, to, , add, addTo]) => ({ name, to, here: isHere(to), add: add && allowed(add) ? addTo || to + '?new=1' : null })) }
  }).filter(Boolean)
)
function isHere(to) {
  const [path, query] = to.split('?'), search = address.value[1] ?? ''
  return (at.value === path || at.value.startsWith(path + '/')) && (query ? search.includes(query) : !search.includes('unmatched'))
}

const active = computed(() => MENU.find(m => Array.isArray(m[2]) && m[2].some(i => at.value.startsWith(i[1].split('?')[0])))?.[0])
const group = ref(active.value)
watch(active, name => name && (group.value = name))

const switching = ref(false), button = useTemplateRef('button')
function choose(id) {
  switching.value = false
  openCompany(id)
}
</script>

<template>
  <aside class="side" :class="{ open }">
    <Link href="/" class="brand"><Mark /><span>Khatapataapp</span></Link>
    <nav aria-label="Main">
      <Link href="/" :class="{ active: at === '/' }" :aria-current="at === '/' ? 'page' : undefined"><Icon name="home" />Home</Link>
      <template v-for="g in groups" :key="g.label">
        <Link v-if="g.to" :href="g.to" :class="{ active: at.startsWith(g.to) }" :aria-current="at.startsWith(g.to) ? 'page' : undefined"><Icon :name="g.icon" />{{ g.label }}</Link>
        <div v-else class="group">
          <button type="button" :aria-expanded="group === g.label" :class="{ in: active === g.label }" @click="group = group === g.label ? null : g.label"><Icon :name="g.icon" />{{ g.label }}<Icon name="down" :size="16" /></button>
          <ul v-if="group === g.label">
            <li v-for="i in g.items" :key="i.to">
              <Link :href="i.to" :aria-current="i.here ? 'page' : undefined">{{ i.name }}</Link>
              <Link v-if="i.add" class="add" :href="i.add" :aria-label="`Add to ${i.name.toLowerCase()}`"><Icon name="plus" :size="16" /></Link>
            </li>
          </ul>
        </div>
      </template>
    </nav>
    <button ref="button" type="button" class="company" @click="switching = !switching">
      <b><img v-if="company.logo" :src="`/api/c/${company.id}/logo?v=${company.logo}`" alt="" /><template v-else>{{ company.name.slice(0, 1).toUpperCase() }}</template></b>
      <span><strong>{{ company.name }}</strong><small>{{ ROLES[company.role].label }}, change company</small></span>
    </button>
    <Pop v-if="switching" :anchor="button" class="menu" @close="switching = false">
      <button v-for="c in me.companies" :key="c.id" type="button" :aria-current="c.id === company.id || undefined" @click="choose(c.id)">{{ c.name }}<Icon v-if="c.id === company.id" name="check" :size="16" /></button>
      <Link href="/organizations" @click="switching = false"><Icon name="menu" :size="16" />All organizations</Link>
      <Link href="/new-company" @click="switching = false"><Icon name="plus" :size="16" />Add an organization</Link>
    </Pop>
  </aside>
</template>
