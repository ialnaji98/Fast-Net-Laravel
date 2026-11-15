<template>
  <div class="page">
    <div class="page-hd"><h2>المصروفات</h2><button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> مصروف</button></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد مصروفات</div>
    <div v-else class="list">
      <div v-for="e in rows" :key="e.id" class="list-row">
        <div class="list-info"><b>{{ e.note || e.category }}</b><small>{{ fDay(e.day) }}</small></div>
        <span>₪{{ fMoney(e.amount) }}</span>
      </div>
    </div>
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>مصروف جديد</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الوصف<input v-model="form.note" required /></label>
            <label>المبلغ (₪)<input v-model.number="form.amount" type="number" min="0.01" step="0.01" /></label>
            <label>التاريخ<input v-model="form.day" type="date" /></label>
          </div>
        </div>
        <footer><button class="btn primary" @click="add" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button></footer>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney, fDay } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const saving = ref(false)
const rows = ref([]); const showAdd = ref(false)
const form = ref({ note:'', amount:'', day: new Date().toISOString().slice(0,10) })

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/expenses')).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/expenses', { method:'POST', data: form.value }); toast('تم'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
