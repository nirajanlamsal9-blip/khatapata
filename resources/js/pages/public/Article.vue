<script setup>
import { Link } from '@inertiajs/vue3'
import Article from '@/components/public/Article.vue'
import Cover from '@/components/public/Cover.vue'
import Site from '@/components/public/Site.vue'
import { Button, Icon } from '@/components/ui'
import { useApp } from '@/lib'
import { day } from '@/lib/blog.js'

defineProps({ post: Object })
const { me } = useApp()
</script>

<template>
  <Site :title="post.title" class="post-page">
    <Link href="/blog" class="back"><Icon name="left" :size="16" />All articles</Link>
    <article>
      <Cover :look="post.look" big />
      <h1>{{ post.title }}</h1>
      <small>{{ day(post.created_at) }}</small>
      <Article :text="post.body" />
    </article>
    <aside v-if="!me.id && me.signups !== false" class="panel post-cta">
      <div><h2>Keep your khata in one place</h2><p>Bills, stock, bank and VAT. Free to start.</p></div>
      <Button kind="primary big" to="/signup">Start free trial</Button>
    </aside>
  </Site>
</template>
