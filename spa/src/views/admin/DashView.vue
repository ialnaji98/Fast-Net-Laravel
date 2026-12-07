<template>
  <div class="page">
    <div class="page-hd">
      <h2>لوحة التحكم</h2>
      <button class="btn sm" @click="load" v-html="icon('refresh',16)" />
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-label">الموظفون الحاضرون</div>
          <div class="kpi-val">{{ data.present ?? 0 }} / {{ data.employees ?? 0 }}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">المهام المفتوحة</div>
          <div class="kpi-val">{{ data.tasks_open ?? 0 }}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">بطاقات اليوم</div>
          <div class="kpi-val">{{ data.cards_today ?? 0 }}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">بطاقات الشهر</div>
          <div class="kpi-val">{{ data.cards_month ?? 0 }}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">طلبات معلّقة</div>
          <div class="kpi-val warn">{{ (data.money_pending ?? 0) + (data.leaves_pending ?? 0) }}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">مصروفات الشهر (₪)</div>
          <div class="kpi-val">{{ fMoney(data.expenses_month ?? 0) }}</div>
          <div v-if="spendParts.length" class="kpi-sub">
            <span v-for="p in spendParts" :key="p.label">{{ p.label }} {{ fMoney(p.value) }}</span>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi()
const loading = ref(true)
const data = ref({})

// What the month's spending is made of (only the non-zero parts).
const SPEND_LABELS = { expenses: 'مصروفات', salaries: 'رواتب', advances: 'سلف', purchases: 'مشتريات' }
const spendParts = computed(() => Object.entries(data.value.expenses_breakdown || {})
  .filter(([, v]) => v > 0)
  .map(([k, v]) => ({ label: SPEND_LABELS[k] || k, value: v })))

async function load() {
  loading.value = true
  try { data.value = await api('/admin/dashboard') } catch (e) { fail(e) }
  finally { loading.value = false }
}
onMounted(load)
</script>

<style scoped>
.kpi-sub { display:flex; flex-wrap:wrap; justify-content:center; gap:2px 10px; margin-top:6px; font-size:11.5px; color:var(--muted); font-weight:600 }
</style>
