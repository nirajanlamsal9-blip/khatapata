<script setup>
import { computed, ref } from 'vue'
import QuickAdd from '@/components/lists/QuickAdd.vue'
import { Button, Check, DateInput, Field, IconButton, MoneyInput, Page, Panel, PercentInput, Picker, QtyInput, VatPicker } from '@/components/ui'
import { money, nav, qtyText, rupees, todayAd, useAction, useApp, useCompanyApi } from '@/lib'
import { COUNTRIES } from '@/lib/countries.js'
import { COST_NAMES, DOCS, METHODS, blank, lineKey, refLabel } from '@/lib/papers.js'
import { TDS_RATES, calcDoc } from '@/shared/calc.js'

const { type, source, editing, contacts, products, units, warehouses, accounts } = defineProps(['type', 'source', 'editing', 'contacts', 'products', 'units', 'warehouses', 'accounts'])
// source is the draft being changed, or the paper this one is made from
const old = editing ? source : null, from = editing ? null : source
const D = computed(() => DOCS[type])
const sales = computed(() => D.value.side === 'sales')
const { company, allowed } = useApp()
const call = useCompanyApi()
const [go, busy] = useAction()
const books = computed(() => allowed('books.read'))
const base = computed(() => (company.value.vat_registered || !sales.value ? 'V13' : 'EX'))
const f = ref({
  date: old?.date || todayAd(),
  contact_id: source?.contact_id ?? (Number(new URLSearchParams(location.search).get('contact')) || null),
  due_date: old?.due_date ?? null,
  reference: old?.reference || '',
  warehouse_id: source?.warehouse_id ?? null,
  inclusive: !!source?.inclusive,
  discount: source?.discount || 0,
  tds_bp: source?.tds_bp || 0,
  is_import: !!source?.is_import,
  is_export: !!source?.is_export,
  trade_country: source?.trade_country ?? null,
  customs_no: source?.customs_no || '',
  customs_date: source?.customs_date ?? null,
  cost_split: old?.cost_split || 'value',
  notes: source?.notes || ''
})
const lines = ref(
  source
    ? source.lines.map(l => ({
        k: lineKey(),
        pick: l.product_id ? 'p' + l.product_id : books.value && l.account_id ? 'a' + l.account_id : null,
        description: l.description,
        qty: l.qty,
        rate: l.rate,
        disc_bp: l.disc_bp,
        tax: l.tax,
        unit: l.unit || ''
      }))
    : [blank()]
)
// freight, duty and the like. account_id null: this supplier charges it
const costs = ref((old?.costs ?? []).map(x => ({ k: lineKey(), name: x.name, account_id: x.account_id, amount: x.amount })))
const addCost = () => costs.value.push({ k: lineKey(), name: '', account_id: null, amount: 0 })
const pay = ref(null)
const quick = ref(null)
const put = x => (f.value = { ...f.value, ...x })
const setLine = (k, x) => (lines.value = lines.value.map(l => (l.k === k ? { ...l, ...x } : l)))
const acc = computed(() => accounts?.rows ?? [])
const cash = computed(() => acc.value.filter(a => ['cash', 'bank'].includes(a.subtype)))
const payers = computed(() => [
  ['Paid from', cash.value],
  ['Owed to customs', acc.value.filter(a => a.system_key === 'customs_payable')],
  ['Already entered as an expense', acc.value.filter(a => a.type === 'expense' && !a.system_key)]
].filter(([, list]) => list.length))
const sumOf = list => list.reduce((s, x) => s + (x.amount || 0), 0)
const added = computed(() => sumOf(costs.value))
const owed = computed(() => sumOf(costs.value.filter(x => !x.account_id)))
const unitOf = computed(() => new Map(units.rows.map(u => [u.id, u.symbol])))
const options = computed(() => [
  ...(type === 'expense'
    ? []
    : products.rows.map(p => ({
        id: 'p' + p.id,
        label: p.name,
        sub: `${p.sku}${p.track_stock ? `, ${qtyText(p.qty) || 0} ${unitOf.value.get(p.unit_id) || ''} in stock` : ''}`,
        p
      }))),
  ...acc.value
    .filter(a =>
      sales.value
        ? a.type === 'income' && a.system_key !== 'sales_return'
        : (a.type === 'expense' || a.subtype === 'fixed_asset' || (a.subtype === 'current_asset' && !a.system_key)) &&
          !['cogs', 'stock_adjust'].includes(a.system_key)
    )
    .map(a => ({ id: 'a' + a.id, label: a.name, sub: `Account ${a.code}`, a }))
])
// An export is zero rated. Each line remembers its usual VAT, for when the tick is taken away again.
const usualTax = p => (sales.value && !company.value.vat_registered ? 'EX' : p.tax)
const taxOf = p => (f.value.is_export && company.value.vat_registered ? { was: usualTax(p), tax: 'Z0' } : { was: null, tax: usualTax(p) })
function setExport(on) {
  put({ is_export: on })
  if (!company.value.vat_registered) return
  const items = new Map(products.rows.map(p => ['p' + p.id, p]))
  lines.value = lines.value.map(l => (on ? { ...l, was: l.tax, tax: 'Z0' } : { ...l, was: null, tax: l.was ?? (items.has(l.pick) ? usualTax(items.get(l.pick)) : 'EX') }))
}
const newLine = () => (f.value.is_export && company.value.vat_registered ? { ...blank(), was: 'EX', tax: 'Z0' } : blank())
const choose = (k, id, o) =>
  setLine(
    k,
    o?.p
      ? {
          pick: id,
          description: '',
          rate: sales.value ? o.p.sale_rate : o.p.purchase_rate || 0,
          ...taxOf(o.p),
          unit: unitOf.value.get(o.p.unit_id) || ''
        }
      : { pick: id }
  )
const real = computed(() => lines.value.filter(l => l.pick || l.description || l.rate))
const c = computed(() => {
  try {
    return calcDoc(real.value, f.value)
  } catch {
    return null
  }
})
const importVat = computed(() => (f.value.is_import ? c.value?.vat || 0 : 0))
const who = computed(() => contacts.rows.find(x => x.id === f.value.contact_id))
const save = approve =>
  go(
    async () => {
      if (!f.value.contact_id) throw new Error(sales.value ? 'Pick a customer' : 'Pick a supplier')
      if (!real.value.length) throw new Error('Add at least one line')
      if (real.value.some(l => !l.pick && !l.description)) throw new Error('Pick an item on every line')
      const body = {
        ...f.value,
        due_date: f.value.due_date || null,
        from_doc_id: from?.id ?? null,
        costs: costs.value.filter(x => x.name || x.amount).map(({ name, account_id, amount }) => ({ name: name || null, account_id, amount })),
        approve,
        pay: approve && pay.value ? pay.value : null,
        lines: real.value.map(l => ({
          product_id: l.pick?.[0] === 'p' ? +l.pick.slice(1) : null,
          account_id: l.pick?.[0] === 'a' ? +l.pick.slice(1) : null,
          description: l.description || null,
          unit: l.unit || null,
          qty: l.qty,
          rate: l.rate,
          disc_bp: l.disc_bp,
          tax: l.tax
        }))
      }
      await call(old ? `/documents/${old.id}` : `/documents/${type}`, { method: old ? 'PUT' : 'POST', body })
    },
    D.value.posts ? (approve ? 'Approved' : 'Saved for approval') : 'Saved'
  )
const addContact = name => (quick.value = { name: 'contacts', init: { name, kind: sales.value ? 'customer' : 'supplier' }, done: id => put({ contact_id: id }) })
const addItem = (line, name) =>
  (quick.value = { name: 'products', init: { name, tax: base.value }, done: (id, p) => setLine(line.k, { pick: 'p' + id, rate: sales.value ? p.sale_rate : p.purchase_rate, ...taxOf(p) }) })
const canApprove = computed(() => D.value.posts && allowed('approve'))
</script>

<template>
  <Page :title="old ? `Edit ${D.one.toLowerCase()} draft` : `New ${D.one.toLowerCase()}`" :sub="from ? `From ${DOCS[from.type].one.toLowerCase()} ${from.number}` : undefined">
    <form class="stack" @submit.prevent="save(canApprove)">
      <Panel>
        <div class="grid">
          <div class="field w2">
            <span>{{ sales ? 'Customer' : 'Supplier' }}</span>
            <Picker
              v-model="f.contact_id"
              :label="sales ? 'Customer' : 'Supplier'"
              :options="contacts.rows.filter(x => !sales || x.kind !== 'supplier').map(x => ({ id: x.id, label: x.name, sub: x.pan ? `PAN ${x.pan}` : x.phone }))"
              :new-label="allowed('crm.write') ? sales ? 'Add a customer' : 'Add a supplier' : undefined"
              @new="addContact"
            />
            <small v-if="who && books && (sales ? who.receivable : who.payable) !== 0">{{ sales ? who.receivable > 0 ? `Receivable: ${rupees(who.receivable)}` : `Has paid ${rupees(-who.receivable)} in advance` : who.payable > 0 ? `Payable: ${rupees(who.payable)}` : `You have paid ${rupees(-who.payable)} in advance` }}</small>
          </div>
          <div class="field"><span>Date</span><DateInput v-model="f.date" label="Date" /></div>
          <div v-if="D.posts" class="field">
            <span>Due date</span>
            <DateInput v-model="f.due_date" label="Due date" clearable />
            <small>Left empty, uses {{ who ? `${who.credit_days} credit days` : 'the credit days' }}</small>
          </div>
          <Field :label="refLabel(type)">
            <input v-model="f.reference" maxlength="80" />
          </Field>
          <Field v-if="warehouses.rows.length > 1 && type !== 'expense'" label="Warehouse">
            <select :value="f.warehouse_id ?? warehouses.rows[0].id" @change="put({ warehouse_id: +$event.target.value })">
              <option v-for="w in warehouses.rows" :key="w.id" :value="w.id">{{ w.name }}</option>
            </select>
          </Field>
        </div>
        <Check v-if="type === 'bill'" v-model="f.is_import" label="Is Import" hint="VAT is paid at customs, not to the supplier" />
        <Check v-if="type === 'invoice'" :model-value="f.is_export" label="Is Export" :hint="company.vat_registered ? 'Every line becomes 0 VAT' : undefined" @update:model-value="setExport" />
        <div v-if="f.is_import || f.is_export" class="grid">
          <div class="field"><span>Country</span><Picker v-model="f.trade_country" label="Country" :options="COUNTRIES" placeholder="Pick a country" clearable /></div>
          <div class="field"><span>Document date</span><DateInput v-model="f.customs_date" label="Document date" clearable /></div>
          <Field label="Document no."><input v-model="f.customs_no" maxlength="60" placeholder="Customs declaration no." /></Field>
        </div>
      </Panel>
      <Panel :title="type === 'expense' ? 'What it was for' : 'Items'">
        <p v-if="f.inclusive" class="note">The rates below already include VAT.</p>
        <div class="lines">
          <div class="line head">
            <span>{{ type === 'expense' ? 'Expense account' : 'Item' }}</span>
            <span class="r">Quantity</span>
            <span class="r">Rate</span>
            <span class="r">Less %</span>
            <span>VAT</span>
            <span class="r">Amount</span>
            <span />
          </div>
          <div v-for="(l, i) in lines" :key="l.k" class="line">
            <div class="what">
              <Picker
                :model-value="l.pick"
                :label="`Line ${i + 1} item`"
                :options="options"
                :placeholder="type === 'expense' ? 'Pick an account' : 'Pick an item'"
                :new-label="allowed('inventory.write') && type !== 'expense' ? &quot;Add an item&quot; : undefined"
                @pick="o => choose(l.k, o?.id ?? null, o)"
                @new="addItem(l, $event)"
              />
              <input v-model="l.description" class="desc" :aria-label="`Line ${i + 1} description`" placeholder="Description (optional)" maxlength="300" />
            </div>
            <label data-l="Quantity"><QtyInput v-model="l.qty" :aria-label="`Line ${i + 1} quantity`" /><em v-if="l.unit">{{ l.unit }}</em></label>
            <label data-l="Rate"><MoneyInput v-model="l.rate" :aria-label="`Line ${i + 1} rate`" /></label>
            <label data-l="Less %">
              <PercentInput
                :model-value="l.disc_bp"
                :aria-label="`Line ${i + 1} discount percent`"
                @update:model-value="setLine(l.k, { disc_bp: Math.min($event, 10000) })"
              />
            </label>
            <div class="cell" data-l="VAT">
              <VatPicker v-model="l.tax" :label="`Line ${i + 1} VAT`" :disabled="sales && !company.vat_registered" />
            </div>
            <output class="r">{{ c?.lines[real.indexOf(l)] ? money((c?.lines[real.indexOf(l)]).entered) : '–' }}</output>
            <IconButton name="x" :label="`Remove line ${i + 1}`" @click="lines = lines.length > 1 ? lines.filter(y => y.k !== l.k) : [newLine()]" />
          </div>
          <Button icon="plus" kind="quiet" @click="lines = [...lines, newLine()]">{{ type === 'expense' ? 'Add expense' : 'Add item' }}</Button>
        </div>
        <template v-if="type === 'bill'">
          <div v-if="costs.length" class="lines costs">
            <h3>Additional cost</h3>
            <p class="note">Added to the cost of the items above, so stock and profit are right. It does not change the VAT.</p>
            <div class="line head"><span>Cost</span><span>Charged by or paid from</span><span class="r">Amount</span><span /></div>
            <div v-for="(x, i) in costs" :key="x.k" class="line">
              <input v-model="x.name" :aria-label="`Cost ${i + 1} name`" list="cost-names" placeholder="Freight, customs duty" maxlength="60" />
              <select :value="x.account_id ?? ''" :aria-label="`Cost ${i + 1} charged by or paid from`" @change="x.account_id = +$event.target.value || null">
                <option value="">This supplier</option>
                <optgroup v-for="[label, list] in payers" :key="label" :label="label"><option v-for="a in list" :key="a.id" :value="a.id">{{ a.name }}</option></optgroup>
              </select>
              <MoneyInput v-model="x.amount" :aria-label="`Cost ${i + 1} amount`" />
              <IconButton name="x" :label="`Remove cost ${i + 1}`" @click="costs = costs.filter(y => y.k !== x.k)" />
            </div>
            <datalist id="cost-names"><option v-for="n in COST_NAMES" :key="n" :value="n" /></datalist>
            <Field v-if="real.length > 1" label="Share between items by"><select v-model="f.cost_split"><option value="value">Value</option><option value="qty">Quantity</option></select></Field>
          </div>
          <div class="add-cost"><Button icon="plus" kind="quiet" @click="addCost">Add Additional Cost</Button></div>
        </template>
      </Panel>
      <div class="cols">
        <Panel>
          <Field label="Notes"><textarea v-model="f.notes" rows="3" maxlength="2000" /></Field>
          <Field v-if="!sales && D.posts" label="TDS to deduct" hint="Check the rate that applies with your accountant.">
            <select v-model="f.tds_bp"><option v-for="t in TDS_RATES" :key="t.bp" :value="t.bp">{{ t.label }}</option></select>
          </Field>
          <template v-if="canApprove && allowed('accounting.write')">
            <Check
              :model-value="!!pay"
              :label="sales ? 'Paid now' : 'Already paid'"
              @update:model-value="pay = $event ? { account_id: cash[0]?.id, method: 'cash', cheque_no: '' } : null"
            />
            <div v-if="pay" class="grid">
              <Field :label="sales ? 'Into' : 'From'">
                <select :value="pay.account_id ?? ''" @change="pay = { ...pay, account_id: +$event.target.value }">
                  <option v-for="a in cash" :key="a.id" :value="a.id">{{ a.name }}</option>
                </select>
              </Field>
              <Field label="How">
                <select v-model="pay.method"><option v-for="[k, v] in METHODS" :key="k" :value="k">{{ v }}</option></select>
              </Field>
              <Field v-if="pay.method === 'cheque'" label="Cheque no."><input v-model="pay.cheque_no" required maxlength="40" /></Field>
            </div>
          </template>
        </Panel>
        <Panel class="sums">
          <dl v-if="c">
            <dt>Subtotal</dt>
            <dd>{{ money(c.subtotal) }}</dd>
            <dt><label for="disc">Discount</label></dt>
            <dd><MoneyInput v-model="f.discount" id="disc" /></dd>
            <template v-if="c.exempt > 0">
              <dt>Not taxable</dt>
              <dd>{{ money(c.exempt) }}</dd>
            </template>
            <template v-if="c.zero > 0">
              <dt>Zero rated</dt>
              <dd>{{ money(c.zero) }}</dd>
            </template>
            <dt>Taxable</dt>
            <dd>{{ money(c.taxable) }}</dd>
            <dt>VAT</dt>
            <dd>{{ money(c.vat) }}</dd>
            <dt class="grand">Total</dt>
            <dd class="grand">{{ money(c.total) }}</dd>
            <template v-if="c.tds > 0">
              <dt>Less TDS</dt>
              <dd>{{ money(c.tds) }}</dd>
            </template>
            <template v-if="importVat > 0">
              <dt>Less VAT paid at customs</dt>
              <dd>{{ money(importVat) }}</dd>
            </template>
            <template v-if="owed > 0">
              <dt>Additional cost from supplier</dt>
              <dd>{{ money(owed) }}</dd>
            </template>
            <template v-if="c.tds > 0 || importVat > 0 || owed > 0">
              <dt class="grand">Pay supplier</dt>
              <dd class="grand">{{ money(c.total - c.tds - importVat + owed) }}</dd>
            </template>
            <template v-if="added > 0">
              <dt>Cost of items with additional cost</dt>
              <dd>{{ money(c.net + added) }}</dd>
            </template>
          </dl>
          <p v-else>These numbers are too large.</p>
        </Panel>
      </div>
      <div class="save-bar">
        <Button @click="nav(-1)">Discard</Button>
        <Button v-if="canApprove" :busy="busy" @click="save(false)">Save as draft</Button>
        <Button type="submit" kind="primary" :busy="busy">{{ canApprove ? pay ? 'Approve and record payment' : 'Approve' : D.posts ? 'Send for approval' : `Save ${D.one.toLowerCase()}` }}</Button>
      </div>
    </form>
    <QuickAdd v-if="quick" v-bind="quick" @close="quick = null" />
  </Page>
</template>
