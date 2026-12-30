<script setup>
import { ref, useTemplateRef } from 'vue'
import { Button, Icon, Pop } from '@/components/ui'
import { can, useApp } from '@/lib'
import { ROLES } from '@/shared/permissions.js'

defineProps(['c'])
const emit = defineEmits(['open', 'leave'])
const { openCompany } = useApp()
const menu = ref(false)
const b = useTemplateRef('b')
</script>

<template>
  <li class="panel org-card">
    <span :class="`badge b${c.id % 6}`" aria-hidden="true">
      <img v-if="c.logo" :src="`/api/c/${c.id}/logo?v=${c.logo}`" alt="" />
      <template v-else>{{ c.name.split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase() }}</template>
    </span>
    <div>
      <h2>{{ c.name }}</h2>
      <p>{{ ROLES[c.role].label }}<template v-if="c.pan">{{ `, PAN ${c.pan}` }}</template>{{ c.suspended ? ' ' : '' }}<span v-if="c.suspended" class="status bad">Paused</span></p>
    </div>
    <footer>
      <Button kind="primary" :aria-label="`Open ${c.name}`" @click="emit('open')">Open books</Button>
      <button ref="b" type="button" class="icon-btn" :aria-label="`More for ${c.name}`" :aria-expanded="menu" @click="menu = !menu">
        <Icon name="down" />
      </button>
    </footer>
    <Pop v-if="menu" :anchor="b" :width="220" align="right" class="menu" @close="menu = false">
      <template v-if="can(c.role, 'admin')">
        <button type="button" @click="openCompany(c.id, '/settings/organization')"><Icon name="gear" :size="16" />Settings</button>
        <button type="button" @click="openCompany(c.id, '/settings/team')"><Icon name="crm" :size="16" />Users and permissions</button>
      </template>
      <button type="button" @click="menu = false; emit('leave')"><Icon name="out" :size="16" />Leave</button>
    </Pop>
  </li>
</template>
