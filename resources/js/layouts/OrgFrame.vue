<script setup>
import { computed, ref, useTemplateRef } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ChatPanel } from '@/components/chat'
import { Icon, IconButton, Mark, Pop } from '@/components/ui'
import { logout, useApp } from '@/lib'

/** The frame of pages outside a company: the list of organizations, a new one, super admin. */
const { me, theme, setTheme } = useApp()
const open = ref(false), avatar = useTemplateRef('avatar')
const initials = computed(() => me.value.name.split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase())
</script>

<template>
  <div class="org">
    <header class="org-top panel">
      <Link href="/organizations" class="org-brand"><Mark :size="36" />Khatapataapp</Link>
      <span class="push" />
      <slot name="action" />
      <IconButton :name="theme === 'dark' ? 'sun' : 'moon'" :label="theme === 'dark' ? 'Light mode' : 'Dark mode'" @click="setTheme(theme === 'dark' ? 'light' : 'dark')" />
      <button ref="avatar" type="button" class="avatar" aria-label="My account" @click="open = !open">{{ initials }}</button>
      <Pop v-if="open" :anchor="avatar" :width="230" align="right" class="menu" @close="open = false">
        <p><strong>{{ me.name }}</strong><small>{{ me.email }}</small></p>
        <Link v-if="me.companies.length" href="/settings/profile"><Icon name="user" :size="16" />My account</Link>
        <button type="button" @click="logout()"><Icon name="out" :size="16" />Log out</button>
      </Pop>
    </header>
    <main id="main"><slot /></main>
    <ChatPanel inside />
  </div>
</template>
