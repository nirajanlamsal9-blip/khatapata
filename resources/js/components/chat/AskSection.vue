<script setup>
import { computed } from 'vue'
import { Icon } from '@/components/ui'
import { chat, helperName as name } from './chat.js'
import ChatBox from './ChatBox.vue'

const points = computed(() => ['Shows you where every feature is', ...(chat.ai ? ['Understands English and Nepali, also Nepali in English letters'] : ['Prices, plans and features explained in simple words']), 'Inside the app too, on every screen', 'It cannot see or change your books'])
</script>

<!-- Landing page: the highlighted part with a live chat -->
<template>
  <section id="ask" class="ask-land">
    <div>
      <span class="spark big"><Icon name="spark" :size="30" /></span>
      <h2>Meet {{ name }}, your helper day and night</h2>
      <p>No waiting for a phone call. Ask how to do something, and get the steps and a link to the right screen.</p>
      <ul>
        <li v-for="t in points" :key="t"><Icon name="check" :size="19" />{{ t }}</li>
      </ul>
    </div>
    <div class="ask-box">
      <header><span class="spark"><Icon name="spark" :size="18" /></span><strong>{{ name }}</strong><i>Online</i></header>
      <ChatBox />
    </div>
  </section>
</template>
