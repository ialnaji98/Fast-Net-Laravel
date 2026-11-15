<template>
  <div class="page">
    <div class="page-hd"><h2>مهامي</h2></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد مهام مسندة إليك</div>
    <div v-else class="list">
      <div v-for="t in rows" :key="t.id" class="list-row task-card">
        <div class="list-info">
          <b>{{ t.title }}</b>
          <small>{{ fDate(t.due_at) }}</small>
          <p v-if="t.body" class="task-body">{{ t.body }}</p>
        </div>
        <button v-if="t.status==='open'" class="btn success sm" @click="done(t)">إنجاز</button>
        <span v-else class="badge green">منجزة</span>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { fDate } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const rows = ref([])

async function load() {
  loading.value = true
  try { rows.value = (await api('/me/tasks')).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function done(t) {
  try { await api(`/tasks/${t.id}/submit`, { method:'POST' }); toast('أحسنت!'); load() } catch (e) { fail(e) }
}
onMounted(load)
</script>
