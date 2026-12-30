<script setup>
import { Icon } from '@/components/ui'

/** Rows of a small list: [icon or null, text, small text, right side] */
defineProps(['items'])
</script>

<template>
  <ul class="fx-rows">
    <li v-for="[icon, t, s, r] in items" :key="t">
      <i v-if="icon"><Icon :name="icon" :size="16" /></i>
      <span>{{ t }}<small v-if="s">{{ s }}</small></span>
      <em v-if="r?.tag" class="fx-tag" :class="r.tone">{{ r.tag }}</em>
      <b v-else-if="r != null" :class="r.tone">{{ r.text ?? r }}</b>
    </li>
  </ul>
</template>
