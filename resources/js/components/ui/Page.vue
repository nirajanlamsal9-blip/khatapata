<script setup>
import { Head } from '@inertiajs/vue3'

/** The frame of a screen: title, a line under it, buttons on the right, tabs. */
defineProps({ title: String, sub: null })
</script>

<template>
  <Head :title="title" />
  <div class="page">
    <header class="page-head">
      <div>
        <div v-if="$slots.crumb" class="crumbs"><slot name="crumb" /><h1>{{ title }}</h1></div>
        <h1 v-else>{{ title }}</h1>
        <p v-if="sub || $slots.sub"><slot name="sub">{{ sub }}</slot></p>
      </div>
      <div v-if="$slots.actions" class="actions"><slot name="actions" /></div>
    </header>
    <slot name="tabs" />
    <slot />
  </div>
</template>
