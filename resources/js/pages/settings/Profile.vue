<script setup>
import { ref } from 'vue'
import PasswordTicks from '@/components/auth/PasswordTicks.vue'
import TwoStep from '@/components/settings/TwoStep.vue'
import { Button, Field, Modal, Page, Panel } from '@/components/ui'
import { send, useAction, useApp } from '@/lib'
import { device } from '@/lib/settings.js'
import { PASSWORD_PATTERN } from '@/shared/password.js'

defineProps({ sessions: Array })
const { me } = useApp()
const [go, busy] = useAction()
const name = ref(me.value.name)
const p = ref({ password: '', new_password: '' })
const two = ref(false)
const off = ref(null)

const rename = () => send('/auth/profile', 'patch', { name: name.value })
async function changePassword() {
  await send('/auth/password', 'post', p.value)
  p.value = { password: '', new_password: '' }
}
async function turnOff() {
  await send('/auth/2fa/disable', 'post', off.value)
  off.value = null
}
</script>

<template>
  <Page title="My account" :sub="me.email">
    <div class="cols">
      <div class="stack">
        <Panel title="Name">
          <form @submit.prevent="go(rename, 'Name saved')">
            <Field label="Your name"><input v-model="name" required maxlength="100" /></Field>
            <Button type="submit" kind="primary" :busy="busy">Save name</Button>
          </form>
        </Panel>
        <Panel title="Password">
          <p v-if="me.google" class="note">You can log in with Google as {{ me.email }}.<template v-if="!me.has_password">{{ ' ' }}You have no password yet. To make one, log out and use “Forgot your password?” on the log in page.</template></p>
          <form @submit.prevent="go(changePassword, 'Password changed. Other devices are logged out')">
            <Field label="Current password"><input v-model="p.password" type="password" required autocomplete="current-password" /></Field>
            <Field label="New password">
              <input
                v-model="p.new_password"
                type="password"
                required
                :pattern="PASSWORD_PATTERN"
                title="At least 10 characters, with a small letter, a capital letter, a number and a symbol"
                autocomplete="new-password"
              />
            </Field>
            <PasswordTicks v-if="p.new_password" :value="p.new_password" />
            <Button type="submit" kind="primary" :busy="busy">Change password</Button>
          </form>
        </Panel>
      </div>
      <div class="stack">
        <Panel title="Two-step login">
          <p>{{ me.two_step ? `On. ${me.recovery_left} recovery codes left.` : 'Off. Turn it on so a stolen password is not enough to open your books.' }}</p>
          <Button v-if="me.two_step" @click="off = { password: '', code: '' }">Turn off</Button>
          <Button v-else kind="primary" @click="two = true">Turn on two-step login</Button>
        </Panel>
        <Panel title="Where you are logged in">
          <template v-if="sessions.length > 1" #action>
            <Button kind="small" @click="go(() => send('/auth/sessions', 'delete'), 'Other devices logged out')">Log out others</Button>
          </template>
          <ul class="rows">
            <li v-for="s in sessions" :key="s.id">
              <span>{{ device(s.user_agent) }}<small>{{ s.ip }}</small></span>
              <b>{{ s.current ? 'This device' : '' }}</b>
            </li>
          </ul>
        </Panel>
      </div>
    </div>
    <TwoStep v-if="two" @close="two = false" />
    <Modal v-if="off" title="Turn off two-step login" @close="off = null">
      <form @submit.prevent="go(turnOff, 'Two-step login is off')">
        <Field label="Your password"><input v-model="off.password" v-focus type="password" required /></Field>
        <Field label="6-digit code, or a recovery code"><input v-model="off.code" required minlength="6" /></Field>
        <footer><Button @click="off = null">Keep it on</Button><Button type="submit" kind="danger" :busy="busy">Turn off</Button></footer>
      </form>
    </Modal>
  </Page>
</template>
