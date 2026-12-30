<script setup>
import { computed, onMounted, onUnmounted, ref, useTemplateRef, watch } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import QuickAdd from '@/components/lists/QuickAdd.vue'
import DaySales from '@/components/pos/DaySales.vue'
import Pay from '@/components/pos/Pay.vue'
import PosSettings from '@/components/pos/PosSettings.vue'
import PrintDoc from '@/components/print/PrintDoc.vue'
import { Button, Empty, Field, Icon, IconButton, Modal, MoneyInput, Panel, PercentInput, Picker, QtyInput } from '@/components/ui'
import { money, qtyText, rupees, showTime, toast, useAction, useApp, useCompanyApi } from '@/lib'
import { beep, setSound, soundOn } from '@/lib/beep.js'
import { EMPTY, recall, slot } from '@/lib/pos.js'
import { calcDoc, mulDiv } from '@/shared/calc.js'
import { printOf } from '@/shared/print.js'

const { products, units, contacts } = defineProps(['counter', 'products', 'categories', 'units', 'contacts'])
const { company, allowed, me } = useApp()
const call = useCompanyApi()
const boss = computed(() => allowed('approve'))
const o = computed(() => printOf(company.value))
const bill = ref(recall(company.value.id))
const put = x => (bill.value = { ...bill.value, ...(typeof x === 'function' ? x(bill.value) : x) })
const q = ref('')
const cat = ref(null)
const win = ref(null) // the window over the page: pay, name, holds, sales, set or { done, d } after a sale
const name = ref('')
const quick = ref(null)
const paper = ref(null) // the receipt for the printer
const sound = ref(soundOn())
const ring = bad => {
  if (sound.value) beep(bad)
}
const [go, busy] = useAction()
const box = useTemplateRef('box')
const focus = () => setTimeout(() => box.value?.focus(), 40)
const byId = computed(() => new Map(products.rows.map(p => [p.id, p])))
const unit = computed(() => new Map(units.rows.map(u => [u.id, u.symbol])))
const found = computed(() => {
  const t = q.value.trim().toLowerCase().split(/\s+/).filter(Boolean)
  return products.rows
    .filter(p => (!cat.value || p.category_id === cat.value) && t.every(w => `${p.name} ${p.sku} ${p.barcode ?? ''}`.toLowerCase().includes(w)))
    .slice(0, 120)
})
const lines = computed(() =>
  bill.value.lines
    .filter(l => byId.value.has(l.product_id))
    .map(l => {
      const p = byId.value.get(l.product_id)
      return { ...l, p, rate: boss.value && l.rate != null ? l.rate : p.sale_rate, disc_bp: boss.value ? l.disc_bp || 0 : 0 }
    })
)
const math = discount =>
  calcDoc(
    lines.value.map(l => ({ qty: l.qty, rate: l.rate, disc_bp: l.disc_bp, tax: company.value.vat_registered ? l.p.tax : 'EX' })),
    { discount, inclusive: !!company.value.pos_inclusive }
  )
const sub = computed(() => math(0).subtotal)
const discount = computed(() =>
  boss.value ? Math.min(sub.value, bill.value.pct ? mulDiv(sub.value, Math.min(bill.value.dv, 10000), 10000) : bill.value.dv) : 0
)
const c = computed(() => math(discount.value))
const who = computed(() => contacts.rows.find(x => x.id === bill.value.contact_id))
const count = computed(() => lines.value.reduce((s, l) => s + l.qty, 0))
const add = p => {
  ring()
  put(b => {
    const at = b.lines.findIndex(l => l.product_id === p.id)
    return {
      lines:
        at < 0 ? [...b.lines, { product_id: p.id, qty: 1000, rate: null, disc_bp: 0 }] : b.lines.map((l, i) => (i === at ? { ...l, qty: l.qty + 1000 } : l))
    }
  })
  q.value = ''
}
const set = (id, x) => put(b => ({ lines: b.lines.map(y => (y.product_id === id ? { ...y, ...x } : y)) }))
const drop = id => put(b => ({ lines: b.lines.filter(y => y.product_id !== id) }))
const clear = () => {
  bill.value = { ...EMPTY }
  focus()
}
/** A barcode scanner types the code and presses Enter. */
const enter = () => {
  const t = q.value.trim().toLowerCase()
  if (!t) return
  const p = products.rows.find(x => x.barcode?.toLowerCase() === t || x.sku.toLowerCase() === t) ?? (found.value.length === 1 ? found.value[0] : null)
  if (p) add(p)
  else {
    ring(true)
    toast(found.value.length ? 'More than one item matches. Tap the right one' : `No item has “${q.value.trim()}”`, true)
    box.value?.select()
  }
}
const low = computed(() => lines.value.find(l => l.p.track_stock && l.qty > l.p.qty))
const ready = computed(() => lines.value.length > 0 && lines.value.every(l => l.qty > 0) && c.value.total > 0 && !low.value)
const body = () => lines.value.map(l => ({ product_id: l.product_id, qty: l.qty, disc_bp: l.disc_bp, ...(boss.value ? { rate: l.rate } : {}) }))
const hold = () => {
  name.value = bill.value.hold?.label ?? who.value?.name ?? ''
  win.value = 'name'
}
const holdIt = () => {
  go(async () => {
    await call('/pos/holds', {
      method: 'POST',
      body: { label: name.value, lines: body(), contact_id: bill.value.contact_id, discount: discount.value, notes: bill.value.notes, instead_of: bill.value.hold?.id ?? null }
    })
    win.value = null
    clear()
  }, 'Bill is on hold')
}
const take = h => {
  const x = Array.isArray(h.cart) ? { lines: h.cart } : h.cart
  bill.value = { ...EMPTY, lines: x.lines, contact_id: x.contact_id ?? null, dv: x.discount || 0, notes: x.notes || '', hold: { id: h.id, label: h.label } }
  win.value = null
}
const receipt = async (id, print) => {
  const [d, r] = await Promise.all([call(`/documents/${id}`), call(`/pos/receipt/${id}`)])
  paper.value = { p: d, r }
  if (print) {
    await call(`/documents/${id}/printed`, { method: 'POST', quiet: true })
    setTimeout(() => window.print(), 350)
  }
  return d
}
const full = () => (document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.())?.catch?.(() => {})
const sell = async payment => {
  const sale = await call('/pos/sale', { method: 'POST', body: { ...payment, contact_id: bill.value.contact_id, notes: bill.value.notes, discount: discount.value, hold_id: bill.value.hold?.id ?? null, lines: body() } })
  win.value = { done: sale, d: await receipt(sale.id, o.value.receipt_auto) }
  bill.value = { ...EMPTY }
}
function next() {
  win.value = null
  focus()
}
function switchSound() {
  sound.value = !sound.value
  setSound(sound.value)
  if (sound.value) beep()
}
const heldLines = h => (Array.isArray(h.cart) ? h.cart : h.cart.lines).length
const onBill = p => bill.value.lines.find(l => l.product_id === p.id)?.qty ?? 0
const addContact = name => (quick.value = { name: 'contacts', init: { name, kind: 'customer' }, done: id => put({ contact_id: id }) })

// The bill on screen is kept in this browser, so a reload does not lose it.
watch(bill, b => {
  try {
    localStorage.setItem(slot(company.value.id), JSON.stringify(b))
  } catch {
    // the bill just will not survive a reload
  }
}, { deep: true })

function shortcut(e) {
  if (document.querySelector('dialog[open]')) return
  if (e.key === 'F9' && ready.value) {
    e.preventDefault()
    win.value = 'pay'
  } else if (e.key === 'F2') {
    e.preventDefault()
    box.value.focus()
    box.value.select()
  } else if (e.key === 'F4' && ready.value) {
    e.preventDefault()
    hold()
  }
}
onMounted(() => {
  focus()
  addEventListener('keydown', shortcut)
})
onUnmounted(() => removeEventListener('keydown', shortcut))
</script>

<template>
  <Head title="POS" />
  <div class="page pos-page">
    <header class="pos-bar">
      <Link href="/" class="icon-btn" aria-label="Back to the app" title="Back to the app"><Icon name="left" /></Link>
      <div><h1>POS</h1><small>{{ company.name }}, {{ me.name }}</small></div>
      <div class="search-box">
        <Icon name="search" :size="18" />
        <input ref="box" v-model="q" type="search" placeholder="Scan or search items (F2)" aria-label="Find an item" autocomplete="off" @keydown.enter.prevent="enter" />
      </div>
      <Button icon="sales" @click="win = 'sales'">Today’s sales</Button>
      <Button icon="menu" @click="win = 'holds'">On hold{{ counter.holds.length ? ` (${counter.holds.length})` : '' }}</Button>
      <IconButton v-if="allowed('admin')" name="gear" label="POS settings" @click="win = 'set'" />
      <IconButton :name="sound ? 'sound' : 'mute'" :label="sound ? 'Sound is on. Turn it off' : 'Sound is off. Turn it on'" :aria-pressed="sound" @click="switchSound" />
      <IconButton name="grid" label="Full screen" @click="full" />
    </header>
    <div class="pos-main">
      <section class="pos-items">
        <div v-if="categories.rows.length > 0" class="chips" role="group" aria-label="Category">
          <button v-for="x in [{ id: null, name: 'All items' }, ...categories.rows]" :key="x.id ?? 0" type="button" :aria-pressed="cat === x.id" @click="cat = x.id">{{ x.name }}</button>
        </div>
        <div v-if="found.length" class="tiles">
          <button
            v-for="p in found"
            :key="p.id"
            type="button"
            class="tile"
            :class="{ in: onBill(p) }"
            :disabled="!!p.track_stock && p.qty <= 0"
            @click="add(p); box?.focus()"
          >
            <span>{{ p.name }}</span>
            <i v-if="onBill(p) > 0">{{ qtyText(onBill(p)) }}</i>
            <div>
              <b>{{ money(p.sale_rate) || '0.00' }}</b>
              <small :class="{ neg: p.track_stock && p.reorder_level && p.qty <= p.reorder_level }">{{ p.track_stock ? p.qty > 0 ? `${qtyText(p.qty)} ${unit.get(p.unit_id) ?? ''} left` : 'None left' : 'Service' }}</small>
            </div>
          </button>
        </div>
        <Empty v-else :title="q ? 'Nothing matches' : 'No items yet'">
          <template v-if="!q && allowed('inventory.write')" #action>
            <Button kind="primary" to="/inventory/products?new=1">New item</Button>
          </template>
        </Empty>
      </section>
      <Panel class="cart">
        <div class="cart-who">
          <Picker
            :model-value="bill.contact_id"
            label="Customer"
            clearable
            placeholder="Cash customer"
            :options="contacts.rows.filter(x => x.name !== 'Cash customer').map(x => ({ id: x.id, label: x.name, sub: x.phone || x.pan && `PAN ${x.pan}` }))"
            :new-label="allowed('crm.write') ? 'New customer' : undefined"
            @update:model-value="put({ contact_id: $event })"
            @new="addContact"
          />
          <small v-if="who?.receivable > 0">Receivable: {{ rupees(who.receivable) }}</small>
          <small v-if="bill.hold">Held bill: {{ bill.hold.label }}</small>
        </div>
        <div class="cart-lines">
          <template v-if="lines.length">
            <div v-for="(l, i) in lines" :key="l.product_id" class="cart-line">
              <span>{{ l.p.name }}<small v-if="l.p.track_stock && l.qty > l.p.qty" class="neg block">Only {{ qtyText(l.p.qty) }} left</small></span>
              <b>{{ money(c.lines[i].entered) || '0.00' }}</b>
              <div>
                <span class="stepper">
                  <button type="button" :aria-label="`One less ${l.p.name}`" @click="l.qty > 1000 ? set(l.product_id, { qty: l.qty - 1000 }) : drop(l.product_id)">−</button>
                  <QtyInput :model-value="l.qty" :aria-label="`Quantity of ${l.p.name}`" @update:model-value="set(l.product_id, { qty: $event })" />
                  <button type="button" :aria-label="`One more ${l.p.name}`" @click="ring(); set(l.product_id, { qty: l.qty + 1000 })">+</button>
                </span>
                <template v-if="boss">
                  <MoneyInput
                    :model-value="l.rate"
                    class="num rate"
                    :aria-label="`Rate of ${l.p.name}`"
                    title="Rate"
                    @update:model-value="set(l.product_id, { rate: $event })"
                  />
                  <label class="off"><PercentInput
                    :model-value="l.disc_bp"
                    :aria-label="`Discount percent on ${l.p.name}`"
                    @update:model-value="set(l.product_id, { disc_bp: Math.min($event, 10000) })"
                  />% off</label>
                </template>
                <span v-else>× {{ money(l.rate) }}</span>
                <IconButton name="x" :label="`Remove ${l.p.name}`" @click="drop(l.product_id)" />
              </div>
            </div>
          </template>
          <p v-else class="quiet">Scan or tap an item to start.</p>
        </div>
        <input
          v-if="lines.length > 0"
          class="remark"
          maxlength="500"
          aria-label="Remarks"
          placeholder="Remarks (optional)"
          :value="bill.notes"
          @input="put({ notes: $event.target.value })"
        />
        <dl>
          <dt>Subtotal, {{ qtyText(count) || 0 }} {{ count === 1000 ? 'piece' : 'pieces' }}</dt>
          <dd>{{ money(c.subtotal) || '0.00' }}</dd>
          <template v-if="boss">
            <dt class="disc-row">
              <label for="pos-disc">Discount</label>
              <span class="seg" role="group" aria-label="Discount in">
                <button v-for="[v, l] in [[false, 'Rs'], [true, '%']]" :key="l" type="button" :aria-pressed="bill.pct === v" @click="put({ pct: v, dv: 0 })">{{ l }}</button>
              </span>
            </dt>
            <dd>
              <PercentInput v-if="bill.pct" :model-value="bill.dv" id="pos-disc" @update:model-value="put({ dv: Math.min($event, 10000) })" />
              <MoneyInput v-else :model-value="bill.dv" id="pos-disc" @update:model-value="put({ dv: $event })" />
            </dd>
          </template>
          <template v-if="c.vat > 0">
            <dt>{{ company.pos_inclusive ? 'VAT inside the price' : 'VAT' }}</dt>
            <dd>{{ money(c.vat) }}</dd>
          </template>
        </dl>
        <div class="cart-acts">
          <Button kind="primary" :disabled="!ready" @click="win = 'pay'"><span>Pay (F9)</span><b>{{ rupees(c.total) }}</b></Button>
          <Button :disabled="!ready" @click="hold">Hold (F4)</Button>
          <Button :disabled="!lines.length" @click="clear">Clear</Button>
        </div>
      </Panel>
    </div>
  </div>
  <Modal v-if="win === 'name'" title="Hold this bill" @close="win = null">
    <form @submit.prevent="holdIt">
      <Field label="Name for this bill" hint="A table number or the customer’s name.">
        <input v-model="name" v-focus required maxlength="60" placeholder="Table 4" />
      </Field>
      <footer><Button @click="win = null">Go back</Button><Button type="submit" kind="primary" :busy="busy">Hold bill</Button></footer>
    </form>
  </Modal>
  <Modal v-if="win === 'holds'" title="Bills on hold" @close="win = null">
    <div class="held">
      <Empty v-if="!counter.holds.length" title="No bills on hold" />
      <p v-if="lines.length > 0 && counter.holds.length > 0" class="note">Hold or clear the bill on screen before you open another.</p>
      <div v-for="h in counter.holds" :key="h.id">
        <span>
          <strong>{{ h.label }}</strong>
          <small class="block">{{ heldLines(h) }} {{ heldLines(h) === 1 ? 'item' : 'items' }}, {{ h.user }}, {{ showTime(h.created_at) }}</small>
        </span>
        <Button kind="small primary" :disabled="lines.length > 0" @click="take(h)">Open</Button>
        <IconButton name="bin" :label="`Delete ${h.label}`" @click="go(() => call(`/pos/holds/${h.id}`, { method: 'DELETE' }), 'Held bill deleted')" />
      </div>
    </div>
  </Modal>
  <Pay
    v-if="win === 'pay'"
    :total="c.total"
    :who="who"
    :accounts="counter.accounts"
    :sell="sell"
    @close="win = null"
    @customer="win = null; toast('Pick the customer at the top of the bill')"
  />
  <DaySales v-if="win === 'sales'" :busy="busy" @close="win = null" @print="go(() => receipt($event, true))" />
  <PosSettings v-if="win === 'set'" @close="win = null" />
  <Modal v-if="win?.done" :title="win.d.number" @close="next">
    <form @submit.prevent="next">
      <div class="big-sum">
        <span>{{ win.done.change > 0 ? 'Change to give' : win.d.due > 0 ? 'Left on credit' : 'Paid in full' }}</span>
        <strong>{{ money(win.done.change || win.d.due || win.d.total) }}</strong>
      </div>
      <p class="note">{{ win.d.contact?.name }}, {{ rupees(win.d.total) }}. <Link :href="`/paper/${win.d.id}`">Open the invoice</Link></p>
      <footer>
        <Button icon="print" :busy="busy" @click="go(() => receipt(win.d.id, true))">{{ o.receipt_auto ? 'Print again' : 'Print receipt' }}</Button>
        <Button v-focus type="submit" kind="primary">New sale</Button>
      </footer>
    </form>
  </Modal>
  <QuickAdd v-if="quick" v-bind="quick" @close="quick = null" />
  <PrintDoc v-if="paper" :p="paper.p" :r="paper.r" :company="company" small />
</template>
