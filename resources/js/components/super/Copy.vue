<script setup>
import { Button } from '@/components/ui'
import { toast } from '@/lib'

const { value } = defineProps(['value', 'label'])
const copy = () => navigator.clipboard.writeText(value).then(() => toast('Copied'), () => {})
</script>

<template>
  <div class="copy">
    <input readonly :value="value" :aria-label="label" @focus="$event.target.select()" />
    <Button @click="copy">Copy</Button>
  </div>
</template>
