<script setup>
import Figures from '@/components/public/Figures.vue'
import Card from '@/components/public/MiniCard.vue'
import T from '@/components/public/MiniTable.vue'
import { Icon, Status } from '@/components/ui'
import { BARS } from '@/lib/showcase.js'

/** The pictures beside the product tabs. */
defineProps(['id'])
</script>

<template>
  <template v-if="id === 'accounting'">
    <Card at="m1" title="Ledger entry">
      <template #side>
        <span>INV-2083/84-00041</span>
      </template>
      <T
        :head="['Account', 'Debit', 'Credit']"
        :rows="[['Annapurna Agro Centre', '56,500.00', ''], ['Sales', '', '50,000.00'], ['VAT on sales', '', '6,500.00']]"
        :foot="['Total', '56,500.00', '56,500.00']"
      />
    </Card>
    <Card at="m2" title="JV-2083/84-00012">
      <template #side>
        <Status of="approved" />
      </template>
      <p>Depreciation for Kartik</p>
      <b>Rs 12,400.00</b>
    </Card>
    <Card at="m3">
      <Figures :items="[['Assets', '48,20,000'], ['Equity and liabilities', '48,20,000'], ['Difference', '0.00', 'pos']]" />
    </Card>
  </template>
  <template v-else-if="id === 'inventory'">
    <Card at="m1" title="Inventory position">
      <T
        :head="['Item', 'In stock', 'Value']"
        :rows="[['Organic fertilizer 50 kg', '84 sack', '1,24,320.00'], ['Knapsack sprayer 16 L', '31 pcs', '98,580.00'], ['Steel hoe', '18 pcs', '9,720.00']]"
        :foot="['Total', '', '2,32,620.00']"
      />
    </Card>
    <Card at="m2" title="Running low">
      <template #side>
        <span class="status warn">Buy again</span>
      </template>
      <p>Steel hoe</p>
      <b>18 left, warn at 25</b>
    </Card>
    <Card at="m3"><Figures :items="[['Opening', '120'], ['In', '60'], ['Out', '96'], ['Closing', '84', 'pos']]" /></Card>
  </template>
  <template v-else-if="id === 'invoicing'">
    <Card at="m1" title="Invoice">
      <template #side>
        <span>12 Poush 2083</span>
      </template>
      <T
        :head="['Item', 'Quantity', 'Amount']"
        :rows="[['Poultry feed 50 kg', '10', '34,200.00'], ['Organic fertilizer 50 kg', '8', '14,800.00'], ['VAT 13%', '', '6,370.00']]"
        :foot="['Total', '', '55,370.00']"
      />
    </Card>
    <Card at="m2" title="Green Valley Farm">
      <template #side>
        <Status of="part" />
      </template>
      <p>Left to pay</p>
      <b>Rs 25,370.00</b>
    </Card>
    <Card at="m3"><Figures :items="[['Billed', '55,370'], ['Received', '30,000', 'pos'], ['Due in', '15 days']]" /></Card>
  </template>
  <template v-else-if="id === 'banking'">
    <Card at="m1" title="Bank accounts">
      <T
        :head="['Account', 'Balance']"
        :rows="[['Cash counter', '1,71,375.00'], ['Current account', '9,11,733.00'], ['Savings account', '2,04,500.00']]"
        :foot="['Total', '12,87,608.00']"
      />
    </Card>
    <Card at="m2" title="Cheque 700128">
      <template #side>
        <Status of="postdated" />
      </template>
      <p>Terai Farmers Cooperative</p>
      <b>Rs 96,400.00</b>
    </Card>
    <Card at="m3"><Figures :items="[['Statement', '9,11,733'], ['Ticked so far', '9,11,733'], ['Difference', '0.00', 'pos']]" /></Card>
  </template>
  <template v-else-if="id === 'documents'">
    <Card at="m1" title="Purchase bill PB-2083/84-00019">
      <ul class="mini-files">
        <li v-for="[n, s] in [['Supplier bill.pdf', '412 KB'], ['Delivery note.jpg', '1.2 MB'], ['Agreement.pdf', '230 KB']]" :key="n"><Icon name="file" :size="18" />{{ n }}<small>{{ s }}</small></li>
      </ul>
    </Card>
    <Card at="m2" title="Sales draft">
      <template #side>
        <Status of="draft" />
      </template>
      <p>Made by your sales staff</p>
      <b>Rs 18,080.00</b>
    </Card>
    <Card at="m3"><Figures :items="[['Approved today', '14'], ['Waiting', '1'], ['Cancelled', '0']]" /></Card>
  </template>
  <template v-else-if="id === 'reporting'">
    <Card at="m1" title="Sales and purchases">
      <template #side>
        <span>in lakh</span>
      </template>
      <svg viewBox="0 0 330 150" role="img" aria-label="Example chart of sales and purchases over six months">
        <g v-for="([m, a, b], i) in BARS" :key="m" :transform="`translate(${14 + i * 54} 0)`">
          <rect class="c1" x="0" :y="126 - a * 1.4" width="17" :height="a * 1.4" rx="3" />
          <rect class="c2" x="19" :y="126 - b * 1.4" width="17" :height="b * 1.4" rx="3" />
          <text x="18" y="145" text-anchor="middle">{{ m }}</text>
        </g>
      </svg>
      <p class="mini-key"><i class="c1" />Sales<i class="c2" />Purchases</p>
    </Card>
    <Card at="m2" title="VAT, Poush"><p>To pay</p><b>Rs 41,860.00</b></Card>
    <Card at="m3"><Figures :items="[['Gross margin', '22.4%'], ['Net margin', '9.1%', 'pos'], ['Collection', '24 days']]" /></Card>
  </template>
</template>
