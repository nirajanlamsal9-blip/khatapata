<script setup>
import { Button, Modal } from '@/components/ui'
import { toast } from '@/lib'

const { link } = defineProps(['link', 'about'])
const emit = defineEmits(['close'])
const copy = () => navigator.clipboard.writeText(link).then(() => toast('Link copied'), () => toast('Select the link and copy it', true))
</script>

<template>
  <Modal title="Copy this link" @close="emit('close')">
    <p class="lead">{{ about }}</p>
    <div class="copy">
      <input readonly :value="link" aria-label="Link" @focus="$event.target.select()" />
      <Button kind="primary" @click="copy">Copy link</Button>
    </div>
  </Modal>
</template>
