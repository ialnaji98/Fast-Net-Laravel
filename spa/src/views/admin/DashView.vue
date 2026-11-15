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
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi()
const loading = ref(true)
const data = ref({})

async function load() {
  loading.value = true
  try { data.value = await api('/admin/dashboard') } catch (e) { fail(e) }
  finally { loading.value = false }
}
onMounted(load)
</script>
