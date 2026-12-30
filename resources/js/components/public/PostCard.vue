<script setup>
import { Link } from '@inertiajs/vue3'
import Cover from '@/components/public/Cover.vue'
import { day } from '@/lib/blog.js'

defineProps(['p'])
</script>

<template>
  <li>
    <Link :href="`/blog/${p.slug}`" class="panel post-card">
      <Cover :look="p.look" />
      <span><strong>{{ p.title }}</strong><span>{{ p.summary }}</span><small>{{ day(p.created_at) }}</small></span>
    </Link>
  </li>
</template>
