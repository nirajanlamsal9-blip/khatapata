<script setup>
import { ref } from 'vue'
import { Button, Check, Field, Modal, Picker } from '@/components/ui'
import { useAction, useCompanyApi } from '@/lib'
import { OTHER } from '@/lib/money.js'
import { BANK_OPTIONS, WALLETS } from '@/shared/banks.js'

const { row } = defineProps(['row'])
const emit = defineEmits(['close', 'saved'])
const call = useCompanyApi()
const [go, busy] = useAction()
const known = n => BANK_OPTIONS.some(b => b.id === n) || WALLETS.includes(n)
const f = ref({
  kind: row ? (row.subtype === 'cash' ? 'cash' : WALLETS.includes(row.bank_name) ? 'wallet' : 'bank') : 'bank',
  bank: row?.bank_name ? (known(row.bank_name) ? row.bank_name : OTHER) : null,
  other: row?.bank_name && !known(row.bank_name) ? row.bank_name : '',
  name: row?.name ?? '',
  number: row?.bank_account ?? '',
  code: row?.code ?? '',
  active: row ? !!row.active : true
})
const put = x => (f.value = { ...f.value, ...x })
const touched = ref(!!row)
const pick = bank => put({ bank, ...(!touched.value ? { name: bank && bank !== OTHER ? bank : '' } : {}) })
const save = () => {
  go(async () => {
    const bank_name = f.value.kind === 'cash' ? '' : f.value.bank === OTHER ? f.value.other.trim() : f.value.bank
    if (f.value.kind !== 'cash' && !bank_name) throw new Error(f.value.kind === 'bank' ? 'Pick the bank' : 'Pick the wallet')
    await call('/accounts' + (row ? `/${row.id}` : ''), {
      method: row ? 'PUT' : 'POST',
      body: {
        code: f.value.code,
        name: f.value.name,
        type: 'asset',
        subtype: f.value.kind === 'cash' ? 'cash' : 'bank',
        bank_name,
        bank_account: f.value.kind === 'cash' ? '' : f.value.number,
        active: f.value.active
      }
    })
    emit('saved')
  }, 'Account saved')
}
</script>

<template>
  <Modal :title="row ? 'Edit account' : 'Add a bank or cash account'" @close="emit('close')">
    <form @submit.prevent="save">
      <div v-if="!row" class="seg wide" role="group" aria-label="Kind of account">
        <button
          v-for="[k, l] in [['bank', 'Bank'], ['cash', 'Cash'], ['wallet', 'Digital wallet']]"
          :key="k"
          type="button"
          :aria-pressed="f.kind === k"
          @click="put({ kind: k, bank: null, ...(!touched ? { name: '' } : {}) })"
        >{{ l }}</button>
      </div>
      <div class="grid">
        <div v-if="f.kind === 'bank'" class="field w2">
          <span>Bank</span>
          <Picker
            :model-value="f.bank"
            label="Bank"
            :options="[...BANK_OPTIONS, { id: OTHER, label: 'Another bank or finance company', sub: 'Type the name yourself' }]"
            placeholder="Search all commercial and development banks"
            @update:model-value="pick"
          />
        </div>
        <Field v-if="f.kind === 'wallet'" label="Wallet">
          <select required :value="f.bank ?? ''" @change="pick($event.target.value)">
            <option value="" disabled>Pick one</option>
            <option v-for="w in WALLETS" :key="w">{{ w }}</option>
          </select>
        </Field>
        <Field v-if="f.kind === 'bank' && f.bank === OTHER" label="Bank name" class="w2">
          <input required maxlength="120" :value="f.other" @input="put({ other: $event.target.value, ...(!touched ? { name: $event.target.value } : {}) })" />
        </Field>
        <Field label="Account name" :hint="f.kind === 'cash' ? 'For example Cash counter, or Cash with accountant' : 'How it shows in your books'" class="w2">
          <input required maxlength="120" :value="f.name" @input="touched = true; put({ name: $event.target.value })" />
        </Field>
        <Field v-if="f.kind !== 'cash'" :label="f.kind === 'bank' ? 'Account number' : 'Wallet ID'">
          <input v-model="f.number" maxlength="60" />
        </Field>
      </div>
      <Check v-if="row" v-model="f.active" label="Active" hint="Turn off to hide it when recording payments." />
      <footer><Button @click="emit('close')">Discard</Button><Button type="submit" kind="primary" :busy="busy">Save account</Button></footer>
    </form>
  </Modal>
</template>
