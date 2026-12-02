<template>
  <div class="page">
    <div class="page-hd">
      <h2>سجل الحضور</h2>
      <div class="page-hd-actions">
        <button class="btn sm" @click="shiftMonth(-1)" v-html="icon('arrow-right',16)" />
        <span class="date-label">{{ fMonth(month) }}</span>
        <button class="btn sm" @click="shiftMonth(1)" v-html="icon('arrow-left',16)" />
      </div>
    </div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد سجلات لهذا الشهر</div>
    <div v-else class="list">
      <div v-for="r in rows" :key="r.id" class="att-row">
        <!-- Attendance row -->
        <div class="list-row" style="border-bottom:none">
          <div class="list-info">
            <b>{{ fDay(r.day) }}</b>
            <small>{{ fTime(r.check_in) }}{{ r.check_out ? ' — ' + fTime(r.check_out) : ' (لم يُسجَّل الخروج)' }}</small>
          </div>
          <span v-if="r.check_out" class="badge green">{{ fDur(r.check_out - r.check_in) }}</span>
          <span v-else class="badge amber">مفتوحة</span>
        </div>

        <!-- Exits for this attendance -->
        <div v-if="exitsByAtt[r.id]?.length" class="exits-list">
          <div v-for="e in exitsByAtt[r.id]" :key="e.id" class="exit-row">
            <span class="exit-icon" v-html="icon('arrow-left', 13)" />
            <div class="exit-info">
              <span class="exit-kind">{{ e.kind === 'work' ? 'مهمة شغل' : 'خروج شخصي' }}</span>
              <span class="exit-time">{{ fTime(e.out_at) }}{{ e.back_at ? ' — ' + fTime(e.back_at) : ' (لم يرجع)' }}</span>
              <span v-if="e.back_at" class="exit-dur">· {{ fDur(e.back_at - e.out_at) }}</span>
              <span v-else-if="e.expected_min" class="exit-dur">· متوقع {{ e.expected_min }} د</span>
            </div>
            <span v-if="e.reason" class="exit-reason">{{ e.reason }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { fDay, fTime, fDur, fMonth } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi()
const settings = useSettingsStore()
const loading = ref(true)
const rows    = ref([])
const exits   = ref([])
const month   = ref((settings.today || new Date().toISOString().slice(0,10)).slice(0,7))

const exitsByAtt = computed(() => {
  const map = {}
  for (const e of exits.value) {
    if (!map[e.attendance_id]) map[e.attendance_id] = []
    map[e.attendance_id].push(e)
  }
  return map
})

function shiftMonth(d) {
  const [y, m] = month.value.split('-').map(Number)
  const dt = new Date(Date.UTC(y, m - 1 + d, 1))
  month.value = dt.toISOString().slice(0,7)
  load()
}

async function load() {
  loading.value = true
  try {
    const r = await api('/me/attendance', { params: { month: month.value } })
    rows.value  = r.rows  || []
    exits.value = r.exits || []
  } catch (e) { fail(e) } finally { loading.value = false }
}

onMounted(load)
</script>

<style scoped>
.att-row       { background: var(--surface); border: 1px solid var(--line); border-radius: 12px; margin-bottom: 8px; overflow: hidden }
.att-row .list-row { border-radius: 0 }
.exits-list    { border-top: 1px solid var(--line); padding: 6px 14px 8px }
.exit-row      { display: flex; align-items: baseline; gap: 6px; padding: 4px 0; font-size: 12px; color: var(--muted) }
.exit-row:not(:last-child) { border-bottom: 1px dashed var(--line) }
.exit-icon     { flex-shrink: 0; color: var(--primary); opacity: .7 }
.exit-info     { display: flex; gap: 6px; flex-wrap: wrap; align-items: baseline }
.exit-kind     { font-weight: 600; color: var(--ink); font-size: 12px }
.exit-time     { direction: ltr }
.exit-dur      { color: var(--muted) }
.exit-reason   { flex: 1; text-align: left; color: var(--muted); font-size: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis }
</style>
