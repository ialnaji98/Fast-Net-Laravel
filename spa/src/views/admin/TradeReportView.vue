<template>
  <div class="page">
    <div class="page-hd">
      <h2>المبيعات والمشتريات</h2>
      <div class="page-hd-actions">
        <button class="btn sm" @click="shiftMonth(-1)" v-html="icon('arrow-right',16)" />
        <span class="date-label">{{ fMonth(month) }}</span>
        <button class="btn sm" @click="shiftMonth(1)" v-html="icon('arrow-left',16)" />
        <button class="btn sm" @click="load" v-html="icon('refresh',16)" />
      </div>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div class="kpi-grid" style="--cols:3">
        <div class="kpi-card"><div class="kpi-label">إجمالي المبيعات</div><div class="kpi-val">₪{{ fMoney(data.total_sales) }}</div></div>
        <div class="kpi-card"><div class="kpi-label">إجمالي المشتريات</div><div class="kpi-val">₪{{ fMoney(data.total_purchases) }}</div></div>
        <div class="kpi-card"><div class="kpi-label">صافي الربح</div><div class="kpi-val">₪{{ fMoney(data.profit) }}</div></div>
      </div>
    </template>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { fMoney, fMonth } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi(); const settings = useSettingsStore()
const loading = ref(true); const data = ref({})
const month = ref((settings.today || new Date().toISOString().slice(0,10)).slice(0,7))

function shiftMonth(d) {
  const [y, m] = month.value.split('-').map(Number)
  const dt = new Date(Date.UTC(y, m - 1 + d, 1))
  month.value = dt.toISOString().slice(0,7)
  load()
}
async function load() {
  loading.value = true
  try { data.value = await api('/admin/trade-report', { params: { m: month.value } }) }
  catch (e) { fail(e) } finally { loading.value = false }
}
onMounted(load)
</script>
