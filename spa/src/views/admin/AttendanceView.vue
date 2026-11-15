<template>
  <div class="page">
    <div class="page-hd">
      <h2>الحضور والغياب</h2>
      <div class="page-hd-actions">
        <button class="btn sm" @click="shiftDay(-1)" v-html="icon('arrow-right',16)" />
        <span class="date-label">{{ fDay(day) }}</span>
        <button class="btn sm" @click="shiftDay(1)" v-html="icon('arrow-left',16)" />
        <button class="btn sm" @click="load" v-html="icon('refresh',16)" />
      </div>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div v-if="!rows.length" class="empty-state">لا يوجد حضور لهذا اليوم</div>
      <div v-else class="list">
        <div v-for="r in rows" :key="r.id" class="list-row">
          <div class="av av-def" :style="`background:var(--primary-soft);color:var(--primary)`">{{ (r.name||'?')[0] }}</div>
          <div class="list-info">
            <b>{{ r.name }}</b>
            <small>دخول {{ fTime(r.check_in) }}{{ r.check_out ? ' — خروج ' + fTime(r.check_out) : ' — لم يخرج بعد' }}</small>
          </div>
          <span class="badge" :class="r.check_out ? 'green' : 'amber'">{{ r.check_out ? 'خرج' : 'حاضر' }}</span>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { fDay, fTime, shiftDay as sd } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi()
const settings = useSettingsStore()
const loading = ref(true)
const rows = ref([])
const day = ref(settings.today || new Date().toISOString().slice(0,10))

function shiftDay(d) { day.value = sd(day.value, d); load() }

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/attendance', { params: { day: day.value } })).rows || [] }
  catch (e) { fail(e) }
  finally { loading.value = false }
}
onMounted(load)
</script>
