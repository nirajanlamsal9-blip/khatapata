<script setup>
import { useApp } from '@/lib'

/** Shown only when the super admin has set it up. A plain link, because the whole page moves to Google and back. */
const { me } = useApp()
</script>

<template>
  <template v-if="me.google">
    <a class="btn big google-btn" href="/api/auth/google/start"><slot /></a>
    <div class="or">or</div>
  </template>
</template>
