<script setup>
import Bars from '@/components/public/BarcodeBars.vue'
import Fake from '@/components/public/FakeButton.vue'
import FeatureRows from '@/components/public/FeatureRows.vue'
import Sum from '@/components/public/FeatureSum.vue'
import Meter from '@/components/public/Meter.vue'
import Ring from '@/components/public/Ring.vue'
import Scene from '@/components/public/Scene.vue'
import { Icon } from '@/components/ui'
import { DAYS } from '@/lib/features.js'

/** The picture of each feature. */
defineProps(['id'])
</script>

<template>
  <Scene v-if="id === 'pos'" set="a" title="Bill 65" :chips="[['wallet', 'Paid by QR'], ['sound', 'Item scanned'], ['print', 'Receipt printed']]">
    <FeatureRows :items="[[null, 'Rice 5 kg', '1 × 850', '850'], [null, 'Oil 1 L', '2 × 280', '560'], [null, 'Noodles', '4 × 25', '100']]" />
    <Sum l="Total" v="Rs 1,510" />
    <Fake>Pay and print</Fake>
  </Scene>
  <Scene v-else-if="id === 'billing'" set="d" title="Tax invoice" :chips="[['check', 'Paid in full'], ['csv', 'Saved as PDF'], ['books', 'In the ledger']]">
    <FeatureRows :items="[[null, 'Annapurna Agro Centre', 'INV-2083/84-00041', '13 Poush']]" />
    <FeatureRows :items="[[null, 'Organic fertilizer', '10 × 1,850', '18,500'], [null, 'VAT 13%', null, '2,405']]" />
    <Sum l="Total" v="Rs 20,905" />
  </Scene>
  <Scene v-else-if="id === 'stock'" set="a" title="Items" :chips="[['in', '60 sacks received'], ['check', 'Counted today'], ['reports', 'Value Rs 2,32,620']]">
    <FeatureRows :items="[['stock', 'Organic fertilizer', '84 sacks', { tag: 'In stock', tone: 'ok' }], ['stock', 'Steel hoe', '18 pieces', { tag: 'Low', tone: 'warn' }], ['stock', 'Garden pipe', '0 metres', { tag: 'Finished', tone: 'bad' }]]" />
  </Scene>
  <Scene v-else-if="id === 'low-stock'" set="b" :chips="[['stock', 'Only 18 left'], ['purchase', 'Order again'], ['check', 'Back in stock']]">
    <p class="fx-alert"><Icon name="stock" :size="20" />3 items are running low</p>
    <div class="fx-levels">
      <div v-for="[t, n, v] in [['Steel hoe', '18 of 25', 34], ['Rice 5 kg', '6 of 40', 15], ['Seed tray', '4 of 30', 11]]" :key="t">
        <span>{{ t }}</span>
        <b>{{ n }}</b>
        <Meter :v="v" k="bad" />
      </div>
    </div>
  </Scene>
  <Scene
    v-else-if="id === 'barcode'"
    set="c"
    title="Print labels"
    :chips="[['print', '24 labels printed'], ['stock', 'Code added'], ['search', 'Found by scan'], ['wallet', 'Sold in POS']]"
  >
    <div class="fx-labels">
      <div v-for="[t, p] in [['Tea 250 g', '195.00'], ['Soap', '45.00']]" :key="t"><small>{{ t }}</small><Bars /><b>Rs {{ p }}</b></div>
    </div>
    <Fake soft>Print 24 labels</Fake>
  </Scene>
  <Scene v-else-if="id === 'purchases'" set="d" title="Expenses, Poush" :chips="[['bank', 'Rent paid'], ['file', 'TDS kept'], ['purchase', 'New bill']]">
    <div class="fx-pie">
      <Ring :parts="[['#6e2c7a', 45], ['#d0762f', 25], ['#3f78b5', 18], ['#4b9552', 12]]" />
      <ul>
        <li
          v-for="[c, t, v] in [['#6e2c7a', 'Rent', '45,000'], ['#d0762f', 'Salaries', '25,000'], ['#3f78b5', 'Fuel', '18,000'], ['#4b9552', 'Other', '12,000']]"
          :key="t"
        ><i :style="{ background: c }" />{{ t }}<b>{{ v }}</b></li>
      </ul>
    </div>
    <Sum l="Total" v="Rs 1,00,000" />
  </Scene>
  <Scene
    v-else-if="id === 'parties'"
    set="c"
    title="Customers and suppliers"
    :chips="[['crm', 'Statement ready'], ['cal', '12 days late'], ['in', 'Rs 30,000 received'], ['check', 'Matched to bill']]"
  >
    <FeatureRows :items="[['user', 'Green Valley Farm', 'Receivable', '3,48,896'], ['user', 'Terai Farmers', 'Receivable', '3,28,264'], ['user', 'Lumbini Feed', 'Supplier, payable', '1,18,900']]" />
  </Scene>
  <Scene v-else-if="id === 'returns'" set="a" title="Credit note" :chips="[['stock', '2 pieces back'], ['file', 'VAT corrected'], ['check', 'Balance updated']]">
    <FeatureRows :items="[['sales', 'INV-00041', 'Sold', { text: '+ 5,650', tone: 'pos' }], ['out2', 'CN-00007', '2 pieces returned', { text: '− 1,130', tone: 'neg' }]]" />
    <Sum l="Left to receive" v="Rs 4,520" />
  </Scene>
  <Scene v-else-if="id === 'orders'" set="b" title="Quotation" :chips="[['file', 'Offer sent'], ['check', 'Customer agreed'], ['sales', 'Invoice made']]">
    <FeatureRows :items="[[null, 'Knapsack sprayer', '4 × 3,180', '12,720'], [null, 'Seed tray', '20 × 90', '1,800']]" />
    <Sum l="Total" v="Rs 14,520" />
    <Fake>Turn into invoice</Fake>
  </Scene>
  <Scene v-else-if="id === 'warehouses'" set="d" title="Warehouses" :chips="[['out2', 'Sent 40 boxes'], ['in', 'Received 40 boxes'], ['stock', '3 places']]">
    <div class="fx-levels">
      <div v-for="[t, n, v] in [['Kathmandu', '620 items', 88], ['Birgunj', '410 items', 60], ['Pokhara', '240 items', 36]]" :key="t">
        <span>{{ t }}</span>
        <b>{{ n }}</b>
        <Meter :v="v" />
      </div>
    </div>
  </Scene>
  <Scene
    v-else-if="id === 'making'"
    set="c"
    title="Work order 12"
    :chips="[['list', 'Recipe ready'], ['purchase', 'Buy 20 kg flour'], ['work', 'Being made'], ['check', '480 good']]"
  >
    <div class="fx-flow">
      <span><Icon name="stock" :size="20" />Flour, oil, spice</span>
      <Icon name="right" :size="20" />
      <span><Icon name="gear" :size="20" />500 packets</span>
    </div>
    <Meter :v="72" />
    <Sum l="Cost of each" v="Rs 18.40" />
  </Scene>
  <Scene v-else-if="id === 'banking'" set="a" title="Accounts" :chips="[['bank', 'Statement matched'], ['cal', 'Cheque due Friday'], ['check', 'Cheque cleared']]">
    <FeatureRows :items="[['wallet', 'Cash counter', null, '1,71,375'], ['bank', 'Current account', null, '9,11,733'], ['wallet', 'Digital wallet', null, '64,500']]" />
    <Sum l="In hand" v="Rs 11,47,608" />
  </Scene>
  <Scene v-else-if="id === 'tax'" set="d" title="VAT, Poush 2083" :chips="[['books', 'Registers agree'], ['lock', 'Month closed'], ['csv', 'Annex 13']]">
    <FeatureRows :items="[[null, 'Collected on sales', null, '78,875'], [null, 'Paid on purchases', null, '37,015']]" />
    <Sum l="VAT to pay" v="Rs 41,860" />
  </Scene>
  <Scene v-else-if="id === 'reports'" set="c" wide title="Sales and purchases" :chips="[['csv', 'Excel'], ['csv', 'PDF'], ['grid', 'Google Sheets'], ['print', 'Print']]">
    <div class="fx-kpis">
      <span><small>Sales</small><b>47.0 L</b></span>
      <span><small>Gross margin</small><b>22.4%</b></span>
      <span><small>Collection</small><b>24 days</b></span>
    </div>
    <div class="fx-bars">
      <span v-for="([a, b], i) in [[48, 34], [62, 48], [44, 40], [80, 46], [72, 58], [92, 52]]" :key="i">
        <i :style="{ height: a + '%' }" />
        <i :style="{ height: b + '%' }" />
      </span>
    </div>
  </Scene>
  <Scene v-else-if="id === 'staff'" set="b" title="Attendance, Poush" :chips="[['user', 'Present: 14'], ['print', 'Payslips printed'], ['bank', 'Salaries paid']]">
    <div class="fx-days"><i v-for="(d, i) in DAYS" :key="i" :class="d">{{ i + 1 }}</i></div>
    <Sum l="Salary for the month" v="Rs 3,84,500" />
  </Scene>
  <Scene v-else-if="id === 'team'" set="d" title="Who can do what" :chips="[['user', 'Invited by email'], ['check', 'Draft approved'], ['lock', 'Profit hidden']]">
    <table class="fx-roles">
      <thead>
        <tr>
          <th />
          <th>Bills</th>
          <th>Books</th>
          <th>Profit</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="[t, ...x] in [['Accountant', 1, 1, 0], ['Sales staff', 1, 0, 0], ['Admin', 1, 1, 1]]" :key="t">
          <td>{{ t }}</td>
          <td v-for="(y, i) in x" :key="i"><s :class="{ on: y }" /></td>
        </tr>
      </tbody>
    </table>
  </Scene>
  <Scene v-else-if="id === 'scans'" set="a" title="Purchase bill 19" :chips="[['file', 'Photo added'], ['search', 'Found in seconds'], ['books', 'Tied to the entry']]">
    <div class="fx-files">
      <div v-for="[t, s] in [['Supplier bill.pdf', '412 KB'], ['Delivery note.jpg', '1.2 MB']]" :key="t">
        <Icon name="file" :size="26" />
        <span>{{ t }}</span>
        <small>{{ s }}</small>
      </div>
    </div>
    <Fake soft>Add a file</Fake>
  </Scene>
  <Scene v-else-if="id === 'import'" set="b" title="Import items" :chips="[['csv', 'items.csv'], ['check', 'No mistakes'], ['stock', '412 items added']]">
    <table class="fx-sheet">
      <tbody>
        <tr v-for="r in [['name', 'unit', 'rate'], ['Rice 5 kg', 'pcs', '850'], ['Oil 1 L', 'pcs', '280'], ['Seed tray', 'pcs', '90']]" :key="r[0]">
          <td v-for="c in r" :key="c">{{ c }}</td>
        </tr>
      </tbody>
    </table>
    <Meter :v="100" k="ok" />
  </Scene>
  <Scene v-else-if="id === 'helper'" set="d" :chips="[['help', 'Day and night'], ['right', 'Opens the screen'], ['lock', 'Private']]">
    <div class="fx-chat">
      <p class="me">How do I enter opening balances?</p>
      <p>Go to Settings, Opening balances. Enter cash, bank and stock as they were the day before you start.</p>
      <p class="link"><Icon name="right" :size="15" />Open Opening balances</p>
    </div>
  </Scene>
  <Scene v-else-if="id === 'safety'" set="c" :chips="[['user', 'Two-step login'], ['file', 'Daily copy'], ['books', 'Every change logged'], ['csv', 'Download any time']]">
    <div class="fx-shield"><Icon name="lock" :size="44" /><strong>Your books are locked</strong><small>Last copy: today</small></div>
  </Scene>
  <div v-else-if="id === 'devices'" class="fx-art devices" aria-hidden="true">
    <div class="fx-laptop">
      <header><i /><i /><i /></header>
      <div>
        <aside />
        <main>
          <b />
          <span />
          <span />
          <div class="fx-bars">
            <span v-for="([a, b], i) in [[48, 34], [62, 48], [44, 40], [80, 46], [92, 52]]" :key="i">
              <i :style="{ height: a + '%' }" />
              <i :style="{ height: b + '%' }" />
            </span>
          </div>
        </main>
      </div>
    </div>
    <div class="fx-phone">
      <b>Cash in hand</b>
      <strong>Rs 1,75,689</strong>
      <span />
      <span />
      <span />
      <em>New invoice</em>
    </div>
  </div>
</template>
