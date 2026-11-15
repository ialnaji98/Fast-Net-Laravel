<template>
  <div class="page">
    <div class="page-hd"><h2>طلب إجازة</h2><button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> طلب جديد</button></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد طلبات إجازة</div>
    <div v-else class="list">
      <div v-for="l in rows" :key="l.id" class="list-row">
        <div class="list-info">
          <b>{{ fDay(l.from_day) }} – {{ fDay(l.to_day) }}</b>
          <p v-if="l.reason" style="color:var(--muted);font-size:13px;margin:4px 0 0">{{ l.reason }}</p>
        </div>
        <span class="badge" :class="l.status==='approved'?'green':l.status==='rejected'?'red':'amber'">
          {{ l.status==='approved'?'مقبول':l.status==='rejected'?'مرفوض':'معلّق' }}
        </span>
      </div>
    </div>
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>طلب إجازة</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>من<input v-model="form.from_day" type="date" required /></label>
            <label>إلى<input v-model="form.to_day" type="date" required /></label>
            <label>السبب<textarea v-model="form.reason" rows="3" /></label>
          </div>
        </div>
        <footer><button class="btn primary" @click="add" :disabled="saving">{{ saving?'جاري…':'إرسال الطلب' }}</button></footer>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fDay } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const saving = ref(false)
const rows = ref([]); const showAdd = ref(false)
const form = ref({ from_day:'', to_day:'', reason:'' })

async function load() {
  loading.value = true
  try { rows.value = (await api('/me/leaves')).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/leaves', { method:'POST', data: form.value }); toast('تم إرسال الطلب'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
