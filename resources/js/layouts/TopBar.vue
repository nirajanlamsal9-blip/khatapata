<script setup>
import { computed, ref, useTemplateRef } from 'vue'
import { Link } from '@inertiajs/vue3'
import { AskButton } from '@/components/chat'
import { Icon, IconButton, Pop } from '@/components/ui'
import { showDate, todayAd, useApp } from '@/lib'
import SearchBar from './SearchBar.vue'

const emit = defineEmits(['menu'])
const { me, company, allowed, dateMode, setDateMode, theme, setTheme, logout } = useApp()
const open = ref(false), avatar = useTemplateRef('avatar'), today = todayAd()
const initials = computed(() => me.value.name.split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase())
</script>

<template>
  <header class="top">
    <IconButton name="menu" label="Menu" @click="emit('menu')" />
    <SearchBar />
    <Link v-if="allowed('pos')" href="/pos" class="btn primary pos-go"><Icon name="wallet" :size="18" />POS</Link>
    <AskButton />
    <span class="today">{{ showDate(today, dateMode, true) }}<small>{{ showDate(today, dateMode === 'BS' ? 'AD' : 'BS', true) }}</small></span>
    <div class="seg" role="group" aria-label="Calendar"><button v-for="m in ['BS', 'AD']" :key="m" type="button" :aria-pressed="dateMode === m" @click="setDateMode(m)">{{ m }}</button></div>
    <IconButton :name="theme === 'dark' ? 'sun' : 'moon'" :label="theme === 'dark' ? 'Light mode' : 'Dark mode'" @click="setTheme(theme === 'dark' ? 'light' : 'dark')" />
    <button ref="avatar" type="button" class="avatar" aria-label="My account" @click="open = !open">{{ initials }}</button>
    <Pop v-if="open" :anchor="avatar" :width="230" align="right" class="menu" @close="open = false">
      <p><strong>{{ me.name }}</strong><small>{{ me.email }}</small></p>
      <Link v-if="company" href="/settings/profile" @click="open = false"><Icon name="user" :size="16" />My account</Link>
      <button type="button" @click="logout()"><Icon name="out" :size="16" />Log out</button>
    </Pop>
  </header>
</template>
