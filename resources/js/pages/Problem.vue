<script setup>
import { Head } from '@inertiajs/vue3'
import { Button, Empty } from '@/components/ui'

/** What the server says instead of a page: no right to see it, no such record, or a fault. */
defineProps({ message: String })
</script>

<template>
  <Head title="Sorry" />
  <Empty :title="message">
    <template #action><Button to="/">Go home</Button></template>
  </Empty>
</template>
