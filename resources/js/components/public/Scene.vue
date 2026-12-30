<script setup>
import { Icon } from '@/components/ui'
import { SETS } from '@/lib/features.js'

defineProps({ set: null, chips: null, title: null, wide: Boolean })
</script>

<template>
  <div class="fx-art" aria-hidden="true">
    <svg class="fx-lines" viewBox="0 0 100 100" preserveAspectRatio="none">
      <path v-for="(c, i) in chips" :key="c[1]" :d="SETS[set][i][2]" />
    </svg>
    <div class="fx-card" :class="{ wide }"><h3 v-if="title">{{ title }}</h3><slot /></div>
    <span v-for="([icon, t], i) in chips" :key="t" class="fx-chip" :style="{ left: SETS[set][i][0] + '%', top: SETS[set][i][1] + '%', animationDelay: `${-i * 1.7}s` }"><i><Icon :name="icon" :size="17" /></i>{{ t }}</span>
  </div>
</template>
