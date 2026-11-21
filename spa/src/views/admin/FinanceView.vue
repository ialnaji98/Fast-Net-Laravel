<template>
  <div class="page">
    <div class="page-hd">
      <h2>المالية — طلبات العهدة</h2>
      <button class="btn primary sm" @click="showAdd=true">
        <span v-html="icon('plus',16)" /> طلب جديد
      </button>
    </div>

    <div class="tabs">
      <button :class="{on:tab==='pending'}" @click="tab='pending';load()">معلّقة</button>
      <button :class="{on:tab==='approved'}" @click="tab='approved';load()">موافق عليها</button>
      <button :class="{on:tab==='rejected'}" @click="tab='rejected';load()">مرفوضة</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div v-if="!rows.length" class="empty-state">لا توجد طلبات</div>
      <div v-else class="list">
        <div v-for="r in rows" :key="r.id" class="list-row">
          <div class="list-info">
            <b>{{ r.name }} — ₪{{ fMoney(r.amount) }}</b>
            <small>{{ r.reason }} · {{ fDate(r.created_at) }}</small>
          </div>
          <div v-if="r.status==='pending'" style="display:flex;gap:6px">
            <button class="btn success sm" @click="approve(r)">قبول</button>
            <button class="btn danger sm" @click="reject(r)">رفض</button>
          </div>
          <span v-else class="badge" :class="r.status==='approved'?'green':'red'">{{ r.status==='approved'?'مقبول':'مرفوض' }}</span>
        </div>
      </div>
    </template>

    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>طلب عهدة جديد</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الموظف
              <select v-model="form.user_id">
                <option value="">— اختر —</option>
                <option v-for="e in emps" :key="e.id" :value="e.id">{{ e.name }}</option>
              </select>
            </label>
            <label>المبلغ (₪)<input v-model.number="form.amount" type="number" min="1" /></label>
            <label>السبب<input v-model="form.reason" /></label>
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
import { fDate, fMoney } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const loading = ref(true); const saving = ref(false); const tab = ref('pending')
const rows = ref([]); const emps = ref([]); const showAdd = ref(false)
const form = ref({ user_id: '', amount: '', reason: '' })

async function load() {
  loading.value = true
  try {
    const [m, e] = await Promise.all([
      api('/admin/money', { params: { status: tab.value } }),
      emps.value.length ? Promise.resolve({ rows: emps.value }) : api('/admin/employees'),
    ])
    rows.value = m.rows || []; emps.value = e.rows || emps.value
  } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/money', { method: 'POST', data: form.value }); toast('تم الإرسال'); showAdd.value = false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
async function approve(r) {
  try { await api(`/admin/money/${r.id}/decide`, { method: 'POST', data: { status: 'approved' } }); load() } catch (e) { fail(e) }
}
async function reject(r) {
  try { await api(`/admin/money/${r.id}/decide`, { method: 'POST', data: { status: 'rejected' } }); load() } catch (e) { fail(e) }
}
onMounted(load)
</script>
