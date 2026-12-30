<script setup>
import { ref } from 'vue'
import { useAction } from '@/lib'
import Button from './Button.vue'
import Field from './Field.vue'
import Modal from './Modal.vue'

/** "Are you sure?", with a reason when the books must say why. yes(reason) may return a promise. */
const { yes } = defineProps({ title: String, text: String, action: String, danger: Boolean, reason: Boolean, yes: Function })
const emit = defineEmits(['close'])
const why = ref('')
const [go, busy] = useAction()
</script>

<template>
  <Modal :title="title" @close="emit('close')">
    <form @submit.prevent="go(() => yes(why))">
      <p v-if="text" class="lead">{{ text }}</p>
      <Field v-if="reason" label="Reason"><input v-model="why" v-focus required maxlength="300" /></Field>
      <footer>
        <Button @click="emit('close')">Keep it</Button>
        <Button :kind="danger ? 'danger' : 'primary'" type="submit" :busy="busy">{{ action }}</Button>
      </footer>
    </form>
  </Modal>
</template>
