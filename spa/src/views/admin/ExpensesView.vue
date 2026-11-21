<template>
  <div class="page">
    <div class="page-hd"><h2>المصروفات</h2><button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> مصروف</button></div>

    <div class="filter-bar">
      <div class="date-range">
        <label>من<input v-model="from" type="date" @change="load" /></label>
        <label>إلى<input v-model="to" type="date" @change="load" /></label>
      </div>
      <button v-if="from||to" class="btn sm" @click="from='';to='';load()">مسح</button>
      <span v-if="rows.length" class="total-pill">المجموع: ₪{{ fMoney(total) }}</span>
    </div>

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
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney, fDay } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const saving = ref(false)
const rows = ref([]); const showAdd = ref(false)
const from = ref(''); const to = ref('')
const form = ref({ note:'', amount:'', day: new Date().toISOString().slice(0,10) })
const total = computed(() => rows.value.reduce((s, r) => s + (+r.amount || 0), 0))

async function load() {
  loading.value = true
  const params = {}
  if (from.value) params.from = from.value
  if (to.value)   params.to   = to.value
  try { rows.value = (await api('/admin/expenses', { params })).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/expenses', { method:'POST', data: form.value }); toast('تم'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
<style scoped>
.filter-bar  { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:12px }
.date-range  { display:flex; gap:8px; align-items:center; flex-wrap:wrap }
.date-range label { display:flex; align-items:center; gap:5px; font-size:13px; color:var(--muted) }
.date-range input { border:1px solid var(--line); border-radius:8px; padding:6px 8px; background:var(--surface); color:var(--ink); font-size:13px }
.total-pill  { margin-right:auto; font-size:13px; font-weight:600; color:var(--primary) }
</style>
