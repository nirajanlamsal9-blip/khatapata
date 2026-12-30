<script setup>
defineProps({ title: String })
</script>

<template>
  <section class="panel">
    <header v-if="title || $slots.title || $slots.action" class="panel-head">
      <h2><slot name="title">{{ title }}</slot></h2>
      <slot name="action" />
    </header>
    <slot />
  </section>
</template>
