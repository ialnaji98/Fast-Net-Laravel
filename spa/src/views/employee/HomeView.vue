<template>
  <div class="page">
    <div class="page-hd"><h2>الرئيسية</h2><span class="date-label">{{ fDay(now) }}</span></div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <!-- Clock in/out -->
      <div class="emp-clock-card">
        <div v-if="!attendance" class="emp-clock-row">
          <span class="muted">لم تسجّل دخولك بعد</span>
          <button class="btn primary" @click="checkIn" :disabled="acting">تسجيل دخول</button>
        </div>
        <div v-else-if="!attendance.check_out" class="emp-clock-row">
          <div>
            <div>دخلت الساعة <b>{{ fTime(attendance.check_in) }}</b></div>
            <div class="muted" style="font-size:13px">{{ clockStr(elapsed) }}</div>
          </div>
          <button class="btn danger" @click="checkOut" :disabled="acting">تسجيل خروج</button>
        </div>
        <div v-else class="emp-clock-row done">
          <span>دخول {{ fTime(attendance.check_in) }} — خروج {{ fTime(attendance.check_out) }}</span>
          <span class="badge green">{{ fDur(attendance.check_out - attendance.check_in) }}</span>
        </div>
      </div>

      <!-- Summary cards -->
      <div class="kpi-grid" style="--cols:3;margin-top:16px">
        <div class="kpi-card"><div class="kpi-label">مهامي المفتوحة</div><div class="kpi-val">{{ summary.open_tasks }}</div></div>
        <div class="kpi-card"><div class="kpi-label">الأوفرتايم (ساعات)</div><div class="kpi-val">{{ (summary.overtime_hours||0).toFixed(1) }}</div></div>
        <div class="kpi-card"><div class="kpi-label">الراتب المتوقع (₪)</div><div class="kpi-val">{{ fMoney(summary.expected_salary||0) }}</div></div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { fDay, fTime, fDur, fMoney, clockStr } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const settings = useSettingsStore()
const loading = ref(true); const acting = ref(false)
const attendance = ref(null); const summary = ref({})
const now = ref(settings.today || Date.now())
const elapsed = ref(0)
let timer

async function load() {
  loading.value = true
  try {
    const d = await api('/me/home')
    attendance.value = d.attendance
    summary.value = d.summary
    now.value = d.now || Date.now()
  } catch (e) { fail(e) }
  finally { loading.value = false }
}
function tick() {
  if (attendance.value && !attendance.value.check_out)
    elapsed.value = Date.now() - attendance.value.check_in
}
async function checkIn() {
  acting.value = true
  try { await api('/attendance/in', { method:'POST' }); toast('تم تسجيل الدخول'); load() }
  catch (e) { fail(e) } finally { acting.value = false }
}
async function checkOut() {
  acting.value = true
  try { await api('/attendance/out', { method:'POST' }); toast('تم تسجيل الخروج'); load() }
  catch (e) { fail(e) } finally { acting.value = false }
}
onMounted(() => { load(); timer = setInterval(tick, 1000) })
onUnmounted(() => clearInterval(timer))
</script>
