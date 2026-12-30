<script setup>
import { Ask } from '@/components/ui'
import { send, toast } from '@/lib'

const { p } = defineProps(['p'])
const emit = defineEmits(['close', 'done'])
const cancel = async () => {
  await send(`/platform/payments/${p.id}/cancel`)
  toast('Payment cancelled')
  emit('done')
}
</script>

<template>
  <Ask
    title="Cancel this payment?"
    text="Use this for a mistake. The plan and end date go back to what they were before it."
    danger
    action="Cancel payment"
    :yes="cancel"
    @close="emit('close')"
  />
</template>
