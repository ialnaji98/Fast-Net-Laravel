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
      <div v-for="r in rows" :key="r.id" class="list-row">
        <div class="list-info">
          <b>{{ fDay(r.day) }}</b>
          <small>{{ fTime(r.check_in) }}{{ r.check_out ? ' — ' + fTime(r.check_out) : '' }}</small>
        </div>
        <span v-if="r.check_out" class="badge green">{{ fDur(r.check_out - r.check_in) }}</span>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { fDay, fTime, fDur, fMonth } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi(); const settings = useSettingsStore()
const loading = ref(true); const rows = ref([])
const month = ref((settings.today || new Date().toISOString().slice(0,10)).slice(0,7))

function shiftMonth(d) {
  const [y, m] = month.value.split('-').map(Number)
  const dt = new Date(Date.UTC(y, m - 1 + d, 1))
  month.value = dt.toISOString().slice(0,7)
  load()
}
async function load() {
  loading.value = true
  try { rows.value = (await api('/me/attendance', { params: { month: month.value } })).rows || [] }
  catch (e) { fail(e) } finally { loading.value = false }
}
onMounted(load)
</script>
