<template>
  <div class="page">
    <div class="page-hd">
      <h2>المبيعات والمشتريات</h2>
      <div class="page-hd-actions">
        <button class="btn sm" @click="shiftMonth(-1)" v-html="icon('arrow-right',16)" />
        <span class="date-label">{{ fMonth(month) }}</span>
        <button class="btn sm" @click="shiftMonth(1)" v-html="icon('arrow-left',16)" />
        <button class="btn sm" @click="load" v-html="icon('refresh',16)" />
      </div>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div class="kpi-grid" style="--cols:3">
        <div class="kpi-card"><div class="kpi-label">إجمالي المبيعات</div><div class="kpi-val">₪{{ fMoney(data.total_sales) }}</div></div>
        <div class="kpi-card"><div class="kpi-label">إجمالي المشتريات</div><div class="kpi-val">₪{{ fMoney(data.total_purchases) }}</div></div>
        <div class="kpi-card"><div class="kpi-label">صافي الربح</div><div class="kpi-val" :style="{color: data.profit>=0?'var(--success)':'var(--danger)'}">₪{{ fMoney(data.profit) }}</div></div>
      </div>

      <!-- Sales -->
      <div class="section-hd">
        <span>المبيعات العامة</span>
        <button class="btn primary sm" @click="openAdd('sale')"><span v-html="icon('plus',14)" /> إضافة</button>
      </div>
      <div v-if="!sales.length" class="empty-state sm">لا توجد مبيعات هذا الشهر</div>
      <div v-else class="list">
        <div v-for="r in sales" :key="r.id" class="list-row">
          <div class="list-info">
            <b>{{ r.title || 'مبيعات' }}</b>
            <small>{{ fDay(r.day) }}{{ r.note ? ' · ' + r.note : '' }}</small>
          </div>
          <span class="amount-pos">+₪{{ fMoney(r.amount) }}</span>
          <div style="display:flex;gap:4px">
            <button class="icon-btn sm" @click="openEdit('sale', r)" v-html="icon('edit',15)" />
            <button class="icon-btn sm danger" @click="del('sale', r)" v-html="icon('trash',15)" />
          </div>
        </div>
      </div>

      <!-- Purchases -->
      <div class="section-hd" style="margin-top:20px">
        <span>المشتريات العامة</span>
        <button class="btn primary sm" @click="openAdd('purchase')"><span v-html="icon('plus',14)" /> إضافة</button>
      </div>
      <div v-if="!purchases.length" class="empty-state sm">لا توجد مشتريات هذا الشهر</div>
      <div v-else class="list">
        <div v-for="r in purchases" :key="r.id" class="list-row">
          <div class="list-info">
            <b>{{ r.title || 'مشتريات' }}</b>
            <small>{{ fDay(r.day) }}{{ r.note ? ' · ' + r.note : '' }}</small>
          </div>
          <span class="amount-neg">-₪{{ fMoney(r.amount) }}</span>
          <div style="display:flex;gap:4px">
            <button class="icon-btn sm" @click="openEdit('purchase', r)" v-html="icon('edit',15)" />
            <button class="icon-btn sm danger" @click="del('purchase', r)" v-html="icon('trash',15)" />
          </div>
        </div>
      </div>
    </template>

    <!-- Add/Edit modal -->
    <div v-if="showModal" class="modal-wrap in" @click.self="showModal=false">
      <div class="modal">
        <header>
          <h3>{{ editId ? 'تعديل' : 'إضافة' }} {{ modalKind === 'sale' ? 'مبيعات' : 'مشتريات' }}</h3>
          <button class="icon-btn" @click="showModal=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form">
            <label>العنوان<input v-model="form.title" /></label>
            <label>المبلغ (₪)<input v-model.number="form.amount" type="number" min="0.01" step="0.01" /></label>
            <label>التاريخ<input v-model="form.day" type="date" /></label>
            <label>ملاحظة<input v-model="form.note" /></label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="save" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { fMoney, fDay, fMonth } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const settings = useSettingsStore()

const loading   = ref(true)
const saving    = ref(false)
const showModal = ref(false)
const modalKind = ref('sale')
const editId    = ref(null)

const month     = ref((settings.today || new Date().toISOString().slice(0,10)).slice(0,7))
const data      = ref({ total_sales:0, total_purchases:0, profit:0 })
const sales     = computed(() => data.value.sales || [])
const purchases = computed(() => data.value.purchases || [])

const form = ref({ title:'', amount:'', day: new Date().toISOString().slice(0,10), note:'' })

function shiftMonth(d) {
  const [y, m] = month.value.split('-').map(Number)
  const dt = new Date(Date.UTC(y, m - 1 + d, 1))
  month.value = dt.toISOString().slice(0,7)
  load()
}

async function load() {
  loading.value = true
  try { data.value = await api('/admin/trade-report', { params: { m: month.value } }) }
  catch(e) { fail(e) } finally { loading.value = false }
}

function openAdd(kind) {
  modalKind.value = kind
  editId.value = null
  form.value = { title:'', amount:'', day: month.value + '-01', note:'' }
  showModal.value = true
}

function openEdit(kind, row) {
  modalKind.value = kind
  editId.value = row.id
  form.value = { title: row.title || '', amount: row.amount, day: row.day, note: row.note || '' }
  showModal.value = true
}

async function save() {
  saving.value = true
  const url = editId.value
    ? `/admin/general-${modalKind.value === 'sale' ? 'sales' : 'purchases'}/${editId.value}`
    : `/admin/general-${modalKind.value === 'sale' ? 'sales' : 'purchases'}`
  const method = editId.value ? 'PUT' : 'POST'
  try {
    await api(url, { method, data: form.value })
    toast('تم الحفظ')
    showModal.value = false
    load()
  } catch(e) { fail(e) } finally { saving.value = false }
}

async function del(kind, row) {
  if (!confirm('حذف هذا السجل؟')) return
  const url = `/admin/general-${kind === 'sale' ? 'sales' : 'purchases'}/${row.id}`
  try { await api(url, { method:'DELETE' }); load() } catch(e) { fail(e) }
}

onMounted(load)
</script>

<style scoped>
.section-hd { display:flex; justify-content:space-between; align-items:center; padding:14px 0 8px; font-weight:600; font-size:14px; border-bottom:1px solid var(--border) }
.amount-pos { color:var(--success); font-weight:600; white-space:nowrap }
.amount-neg { color:var(--danger); font-weight:600; white-space:nowrap }
.empty-state.sm { padding:12px 0; font-size:13px }
</style>
