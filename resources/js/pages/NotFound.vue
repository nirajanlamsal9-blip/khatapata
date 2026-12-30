<script setup>
import { Head } from '@inertiajs/vue3'
import { Button, Empty } from '@/components/ui'
</script>

<template>
  <Head title="Not found" />
  <Empty title="There is no page here">
    <template #action><Button to="/">Go home</Button></template>
  </Empty>
</template>
