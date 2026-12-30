<script setup>
import PostCard from '@/components/public/PostCard.vue'
import Site from '@/components/public/Site.vue'
import { Empty } from '@/components/ui'

defineProps({ posts: Array })
</script>

<template>
  <Site title="Blog" class="blog-page">
    <header><h1>Blog</h1><p>Short, practical reading about accounts, VAT and running a business in Nepal.</p></header>
    <ul v-if="posts.length" class="post-list"><PostCard v-for="p in posts" :key="p.slug" :p="p" /></ul>
    <Empty v-else title="No articles yet" />
  </Site>
</template>
