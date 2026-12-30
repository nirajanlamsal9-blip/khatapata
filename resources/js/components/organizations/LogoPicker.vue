<script setup>
import { computed, ref, useTemplateRef, watch } from 'vue'
import { Icon } from '@/components/ui'
import { toast } from '@/lib'
import { shrink } from '@/lib/pictures.js'

const { src } = defineProps(['src'])
const emit = defineEmits(['pick', 'clear'])
const input = useTemplateRef('input')
const url = ref(null)
const over = ref(false)
const shown = computed(() => url.value || src)
const take = async f => {
  if (!f) return
  try {
    const b = await shrink(f)
    url.value = URL.createObjectURL(b)
    emit('pick', b)
  } catch (e) {
    toast(e.message, true)
  }
}
function onChange(e) {
  const f = e.target.files[0]
  e.target.value = ''
  take(f)
}
watch(url, (_, old) => old && URL.revokeObjectURL(old))
</script>

<template>
  <div class="logo-pick">
    <span>Company logo</span>
    <button
      type="button"
      :class="{ over }"
      @click="input.click()"
      @dragover.prevent="over = true"
      @dragleave="over = false"
      @drop.prevent="over = false; take($event.dataTransfer.files[0])"
    >
      <i><img v-if="shown" :src="shown" alt="Your logo" /><Icon v-else name="out" :size="26" /></i>
      <strong>{{ shown ? 'Change logo' : 'Upload logo here' }}</strong>
      <small>300 x 300 px or larger</small>
      <small>Up to 5 MB</small>
      <small>PNG, JPG or WebP</small>
    </button>
    <button v-if="shown" type="button" class="link" @click="url = null; emit('clear')">Remove logo</button>
    <input ref="input" type="file" hidden accept="image/png,image/jpeg,image/webp" @change="onChange" />
  </div>
</template>
