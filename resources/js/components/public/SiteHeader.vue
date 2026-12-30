<script setup>
import { computed, ref, useTemplateRef } from 'vue'
import { Link } from '@inertiajs/vue3'
import Drop from '@/components/public/Drop.vue'
import Items from '@/components/public/Items.vue'
import { Button, Icon, IconButton, Mark, Pop } from '@/components/ui'
import { useApp } from '@/lib'
import { KINDS } from '@/lib/kinds.js'
import { PRODUCTS } from '@/lib/showcase.js'

const { theme, setTheme, me } = useApp()
const menu = ref(false)
const b = useTemplateRef('b')
const products = PRODUCTS.map(p => [`/#product-${p.id}`, p.name, p.line, p.icon])
const kinds = KINDS.map(([id, icon, name, line]) => [`/business#${id}`, name, line, icon])
const open = computed(() => me.value.signups !== false)
const choose = e => e.target.closest('a') && (menu.value = false)
</script>

<template>
  <header class="land-top panel">
    <Link href="/" class="org-brand"><Mark :size="36" />Khatapataapp</Link>
    <nav aria-label="Main">
      <Drop label="Products" class="mega"><Items :list="products" /></Drop>
      <Link href="/features">Features</Link>
      <Link href="/pricing">Pricing</Link>
      <Drop label="For business" tone="hot" class="mega">
        <Items :list="kinds" />
        <a class="wide-item" href="/business#accountants">
          <span class="disc g"><Icon name="books" :size="20" /></span>
          <span><strong>For accountants and auditors</strong><small>All your clients with one login</small></span>
        </a>
        <a class="wide-item all" href="/business">See everything for business<Icon name="right" :size="16" /></a>
      </Drop>
      <Link href="/blog">Blog</Link>
      <Link href="/about">About us</Link>
    </nav>
    <span class="push" />
    <IconButton :name="theme === 'dark' ? 'sun' : 'moon'" :label="theme === 'dark' ? 'Light mode' : 'Dark mode'" @click="setTheme(theme === 'dark' ? 'light' : 'dark')" />
    <span class="land-acts">
      <Button v-if="me.id" kind="primary" to="/organizations">Open my books</Button>
      <template v-else>
        <Button v-if="open" kind="primary" to="/signup">Start free trial</Button>
        <Button to="/login">Log in</Button>
      </template>
    </span>
    <button ref="b" type="button" class="icon-btn burger" aria-label="Menu" :aria-expanded="menu" @click="menu = !menu">
      <Icon :name="menu ? 'x' : 'menu'" />
    </button>
    <Pop v-if="menu" :anchor="b" :width="280" align="right" class="menu site-menu" @close="menu = false">
      <div @click="choose">
        <a href="/#products">Products</a>
        <Link href="/features">Features</Link>
        <Link href="/pricing">Pricing</Link>
        <Link href="/business" class="hot">For business</Link>
        <a href="/business#accountants">For accountants and auditors</a>
        <Link href="/blog">Blog</Link>
        <Link href="/about">About us</Link>
        <Link v-if="!me.id" href="/login">Log in</Link>
      </div>
    </Pop>
  </header>
</template>
