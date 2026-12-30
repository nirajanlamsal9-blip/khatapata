<script setup>
import { onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import { ChatButton } from '@/components/chat'
import SiteFooter from './SiteFooter.vue'
import SiteHeader from './SiteHeader.vue'

/** The frame of every public page. A class given to it goes to the main part. */
defineOptions({ inheritAttrs: false })
defineProps({ title: String })
onMounted(() => location.hash && document.getElementById(location.hash.slice(1))?.scrollIntoView())
</script>

<template>
  <Head :title="title" />
  <div class="land">
    <a class="skip" href="#main">Skip to content</a>
    <SiteHeader />
    <main id="main" v-bind="$attrs"><slot /></main>
    <SiteFooter />
    <ChatButton />
  </div>
</template>
