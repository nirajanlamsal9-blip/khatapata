<script setup>
import { Head } from '@inertiajs/vue3'
import Khata from '@/components/auth/Khata.vue'
import { IconButton } from '@/components/ui'
import { useApp } from '@/lib'

defineProps(['title'])
const { theme, setTheme } = useApp()
</script>

<template>
  <Head :title="title" />
  <div class="gate">
    <Khata />
    <div class="gate-form">
      <IconButton :name="theme === 'dark' ? 'sun' : 'moon'" :label="theme === 'dark' ? 'Light mode' : 'Dark mode'" @click="setTheme(theme === 'dark' ? 'light' : 'dark')" />
      <div class="gate-box"><h2>{{ title }}</h2><slot /></div>
    </div>
  </div>
</template>
