<template>
  <div class="page">
    <div class="page-hd"><h2>الرئيسية</h2><span class="date-label">{{ fDay(today) }}</span></div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>

      <!-- Check-in / Check-out card -->
      <div class="emp-clock-card">
        <div v-if="!shift" class="emp-clock-row">
          <span class="muted">لم تسجّل دخولك بعد</span>
          <button class="btn primary" @click="checkIn" :disabled="acting">تسجيل دخول</button>
        </div>
        <div v-else-if="!shift.check_out" class="emp-clock-row">
          <div>
            <div>دخلت الساعة <b>{{ fTime(shift.check_in) }}</b></div>
            <div class="muted" style="font-size:13px">{{ clockStr(elapsed) }}</div>
          </div>
          <button class="btn danger" @click="checkOut" :disabled="acting">تسجيل خروج</button>
        </div>
        <div v-else class="emp-clock-row done">
          <span>دخول {{ fTime(shift.check_in) }} — خروج {{ fTime(shift.check_out) }}</span>
          <span class="badge green">{{ fDur(shift.check_out - shift.check_in) }}</span>
        </div>
      </div>

      <!-- Temp exit section (only when shift is open) -->
      <div v-if="shift && !shift.check_out" class="emp-exit-card">
        <div v-if="!openExit" class="emp-clock-row">
          <span class="muted">خروج مؤقت</span>
          <button class="btn sm" @click="showExitModal=true" :disabled="acting">خروج مؤقت</button>
        </div>
        <div v-else class="emp-clock-row">
          <div>
            <div>خارج منذ <b>{{ fTime(openExit.out_at) }}</b></div>
            <small class="muted">{{ EXIT_KIND[openExit.kind] || openExit.kind }}</small>
          </div>
          <button class="btn primary sm" @click="exitBack" :disabled="acting">رجعت</button>
        </div>
      </div>

      <!-- KPI cards -->
      <div class="kpi-grid" style="--cols:3;margin-top:16px">
        <div class="kpi-card"><div class="kpi-label">مهامي المفتوحة</div><div class="kpi-val">{{ openTasks }}</div></div>
        <div class="kpi-card"><div class="kpi-label">عملت اليوم</div><div class="kpi-val">{{ workedMs ? fDur(workedMs) : '—' }}</div></div>
        <div class="kpi-card"><div class="kpi-label">المطلوب</div><div class="kpi-val">{{ fDur(shiftMs) }}</div></div>
      </div>

    </template>

    <!-- Exit modal -->
    <div v-if="showExitModal" class="modal-wrap in" @click.self="showExitModal=false">
      <div class="modal" style="max-width:360px">
        <header>
          <h3>خروج مؤقت</h3>
          <button class="icon-btn" @click="showExitModal=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form">
            <label>النوع
              <select v-model="exitForm.kind">
                <option value="personal">خروج شخصي</option>
                <option value="work">مهمة شغل</option>
              </select>
            </label>
            <label>المدة المتوقعة (دقيقة)<input v-model.number="exitForm.expected_min" type="number" min="0" placeholder="0" /></label>
            <label class="span2">السبب<input v-model="exitForm.reason" required placeholder="أدخل سبب الخروج…" /></label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="exitOut" :disabled="acting">خروج</button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { fDay, fTime, fDur, clockStr, EXIT_KIND } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const settings = useSettingsStore()
const loading  = ref(true)
const acting   = ref(false)
const shift    = ref(null)
const openExit = ref(null)
const openTasks= ref(0)
const workedMs = ref(0)
const shiftMs  = ref(28800000) // 8h default
const today    = ref(settings.today || new Date().toISOString().slice(0,10))
const elapsed  = ref(0)
let timer

const showExitModal = ref(false)
const exitForm = ref({ kind: 'personal', expected_min: 30, reason: '' })

async function load() {
  loading.value = true
  try {
    const d = await api('/me/home')
    shift.value    = d.open_shift
    openExit.value = d.open_exit
    openTasks.value= d.open_tasks || 0
    workedMs.value = d.worked_ms  || 0
    shiftMs.value  = d.shift_ms   || 28800000
    today.value    = d.today      || settings.today
  } catch (e) { fail(e) }
  finally { loading.value = false }
}

function tick() {
  if (shift.value && !shift.value.check_out)
    elapsed.value = Date.now() - shift.value.check_in
}

async function checkIn() {
  acting.value = true
  try { await api('/attendance/in', { method: 'POST' }); toast('تم تسجيل الدخول'); load() }
  catch (e) { fail(e) } finally { acting.value = false }
}

async function checkOut() {
  acting.value = true
  try { await api('/attendance/out', { method: 'POST' }); toast('تم تسجيل الخروج'); load() }
  catch (e) { fail(e) } finally { acting.value = false }
}

async function exitOut() {
  if (!exitForm.value.reason?.trim()) return fail({ message: 'سبب الخروج إجباري' })
  acting.value = true
  try {
    await api('/exits/out', { method: 'POST', data: exitForm.value })
    toast('سجّلنا خروجك المؤقت')
    showExitModal.value = false
    load()
  } catch (e) { fail(e) } finally { acting.value = false }
}

async function exitBack() {
  acting.value = true
  try { await api('/exits/back', { method: 'POST' }); toast('أهلاً بعودتك'); load() }
  catch (e) { fail(e) } finally { acting.value = false }
}

onMounted(() => { load(); timer = setInterval(tick, 1000) })
onUnmounted(() => clearInterval(timer))
</script>

<style scoped>
.emp-exit-card {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 14px;
  padding: 14px 16px;
  margin-top: 10px;
}
</style>
