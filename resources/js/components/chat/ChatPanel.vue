<script setup>
import { onMounted, onUnmounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Button, Icon, IconButton } from '@/components/ui'
import { useApp } from '@/lib'
import { chat, helperName as name, learn } from './chat.js'
import ChatBox from './ChatBox.vue'

/** The panel at the bottom right. */
defineProps({ inside: Boolean })
const { me } = useApp()
const key = e => chat.open && e.key === 'Escape' && !document.querySelector('dialog[open]') && (chat.open = false)
onMounted(() => {
  learn()
  addEventListener('keydown', key)
})
onUnmounted(() => removeEventListener('keydown', key))
</script>

<template>
  <section v-if="chat.open" class="chat-pop" role="dialog" :aria-label="name">
    <header>
      <span class="spark"><Icon name="spark" :size="18" /></span>
      <strong>{{ name }}</strong>
      <Button v-if="chat.list.length" kind="quiet small" @click="chat.list = []">Clear</Button>
      <IconButton name="x" label="Close" @click="chat.open = false" />
    </header>
    <ChatBox :inside="inside" focus />
    <footer v-if="!inside">
      <a href="/#questions" @click="chat.open = false">Common questions</a>
      <Link href="/forgot">Forgot password</Link>
      <a v-if="me.support" :href="`mailto:${me.support}`">Write to us</a>
    </footer>
  </section>
</template>
