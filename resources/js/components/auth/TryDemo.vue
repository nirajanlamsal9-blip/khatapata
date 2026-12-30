<script setup>
import DemoButton from '@/components/public/DemoButton.vue'
import { useApp } from '@/lib'

const { me } = useApp()
</script>

<template>
  <template v-if="me.demo_on">
    <div class="or">or</div>
    <div class="demo-try"><DemoButton kind="big" /><small>Sample books, ready to look at. No account needed.</small></div>
  </template>
</template>
