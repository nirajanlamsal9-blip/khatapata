<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Button, Check, Modal } from '@/components/ui'
import { useAction, useApp, useCompanyApi } from '@/lib'

const emit = defineEmits(['close'])
const { company } = useApp()
const call = useCompanyApi()
const f = ref({ pos_sales: !!company.value.pos_sales, pos_inclusive: !!company.value.pos_inclusive })
const [go, busy] = useAction()
async function save() {
  await call('/pos/settings', { method: 'PUT', body: f.value })
  emit('close')
}
</script>

<template>
  <Modal title="POS settings" @close="emit('close')">
    <form @submit.prevent="go(save, 'POS settings saved')">
      <Check v-model="f.pos_inclusive" label="Selling rates already include VAT" hint="For shops that sell at the printed price. Only POS uses this." />
      <Check v-model="f.pos_sales" label="Sales staff can use POS" hint="Their POS sales are approved at once. They cannot change rates or give discounts." />
      <p class="note">Receipt size, logo and automatic printing are in <Link href="/settings/invoice">Invoice settings</Link>.</p>
      <footer><Button @click="emit('close')">Discard</Button><Button type="submit" kind="primary" :busy="busy">Save settings</Button></footer>
    </form>
  </Modal>
</template>
