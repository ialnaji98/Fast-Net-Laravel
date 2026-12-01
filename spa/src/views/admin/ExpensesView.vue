<template>
  <div class="page">
    <div class="page-hd">
      <h2>المصروفات</h2>
      <button class="btn primary sm" @click="openAdd"><span v-html="icon('plus',16)" /> مصروف</button>
    </div>

    <!-- Filter bar -->
    <div class="filter-bar">
      <div class="search-wrap">
        <span class="search-icon" v-html="icon('search',15)" />
        <input v-model="q" class="search-input" placeholder="بحث بالوصف أو الجهة أو الفئة…" @input="load" />
        <button v-if="q" class="search-clear" @click="q='';load()" v-html="icon('close',13)" />
      </div>
      <div class="filter-row">
        <label class="date-lbl">من<input v-model="from" type="date" @change="load" /></label>
        <label class="date-lbl">إلى<input v-model="to" type="date" @change="load" /></label>
        <button v-if="from||to||q" class="btn sm" @click="from='';to='';q='';load()">مسح</button>
        <span v-if="rows.length" class="total-pill">المجموع: {{ fMoney(total) }}</span>
      </div>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد مصروفات</div>
    <div v-else class="exp-list">
      <div
        v-for="e in rows" :key="e.id"
        class="exp-card"
        :class="[e.amount < 0 ? 'reversal' : (e.pay_account_id ? (e.account_type || 'transfer') : 'cash')]"
      >
        <!-- Row 1: description + amount -->
        <div class="exp-top">
          <span class="exp-desc">{{ e.note || e.category }}</span>
          <span class="exp-amount" :class="e.amount < 0 ? 'negative' : ''">
            {{ e.amount < 0 ? '−' : '' }}{{ fMoney(Math.abs(e.amount)) }}
          </span>
        </div>

        <!-- Row 2: date · category · paid-to -->
        <div class="exp-info">
          <span class="info-item date">{{ fDay(e.day) }}</span>
          <span v-if="e.category && e.note" class="info-item cat">{{ e.category }}</span>
          <span v-if="e.paid_to" class="info-item to">
            <span class="info-icon" v-html="icon('user', 11)" />{{ e.paid_to }}
          </span>
        </div>

        <!-- Row 3: payment method + transfer details -->
        <div class="exp-pay">
          <span v-if="!e.pay_account_id" class="pay-badge cash">نقداً</span>
          <span v-else class="pay-badge" :class="e.account_type">
            {{ e.account_name }}
            <span class="pay-type-label">{{ accountSubLabel(e) }}</span>
          </span>

          <template v-if="e.pay_account_id">
            <span v-if="e.sender_name" class="transfer-detail">
              <span class="td-label">المُرسِل</span>{{ e.sender_name }}
            </span>
            <span v-if="e.reference_no" class="transfer-detail ref" dir="ltr">
              <span class="td-label" dir="rtl">المرجع</span>{{ e.reference_no }}
            </span>
          </template>

          <a v-if="e.receipt_path" :href="'/' + e.receipt_path" target="_blank" class="receipt-btn">
            <span v-html="icon('paperclip', 12)" /> إشعار
          </a>

          <div class="exp-actions">
            <button v-if="e.amount > 0" class="icon-btn sm warn" @click="reverse(e)"
              :title="'قيد عكسي لـ ' + (e.note || e.category)"
              v-html="icon('reverse',15)" />
            <button class="icon-btn sm" @click="openEdit(e)" v-html="icon('edit',15)" />
            <button class="icon-btn sm danger" @click="del(e)" v-html="icon('trash',15)" />
          </div>
        </div>
      </div>
    </div>

    <!-- Add / Edit modal -->
    <div v-if="modal.show" class="modal-wrap in" @click.self="modal.show=false">
      <div class="modal wide">
        <header>
          <h3>{{ modal.id ? 'تعديل مصروف' : 'مصروف جديد' }}</h3>
          <button class="icon-btn" @click="modal.show=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form-grid">

            <label class="full">الوصف
              <input v-model="modal.note" placeholder="وصف المصروف" />
            </label>

            <label>المبلغ (₪)
              <input v-model.number="modal.amount" type="number" min="0.01" step="0.01" />
            </label>

            <label>التاريخ
              <input v-model="modal.day" type="date" />
            </label>

            <label>الفئة
              <input v-model="modal.category" placeholder="رواتب / صيانة / أخرى…" list="cats" />
              <datalist id="cats">
                <option v-for="c in categories" :key="c" :value="c" />
              </datalist>
            </label>

            <label>الجهة المستفيدة
              <input v-model="modal.paid_to" placeholder="اسم الجهة أو المورد" />
            </label>

            <label class="full">طريقة الدفع / الحساب
              <select v-model="modal.pay_account_id">
                <option value="">نقداً</option>
                <option v-for="a in accounts" :key="a.id" :value="a.id">
                  {{ accountLabel(a) }}
                </option>
              </select>
            </label>

            <!-- Transfer fields (non-cash) -->
            <template v-if="modal.pay_account_id">
              <label>اسم المُرسِل
                <input v-model="modal.sender_name" placeholder="اسم صاحب الحساب" />
              </label>

              <label>الرقم المرجعي
                <input v-model="modal.reference_no" placeholder="رقم الحوالة أو المرجع" dir="ltr" />
              </label>

              <label class="full">إشعار الدفع (اختياري)
                <input type="file" accept="image/*,application/pdf" @change="onFile" />
                <span v-if="modal.receipt_path" class="file-hint">
                  <a :href="'/' + modal.receipt_path" target="_blank">عرض الإشعار الحالي</a>
                </span>
              </label>
            </template>

          </div>
        </div>
        <footer>
          <button class="btn" @click="modal.show=false">إلغاء</button>
          <button class="btn primary" @click="save" :disabled="saving">
            {{ saving ? 'جاري…' : (modal.id ? 'حفظ التعديلات' : 'إضافة') }}
          </button>
        </footer>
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

const { api } = useApi()
const loading = ref(true)
const saving  = ref(false)
const rows    = ref([])
const accounts = ref([])
const q    = ref('')
const from = ref('')
const to   = ref('')

const emptyModal = () => ({
  show: false, id: null,
  note: '', amount: '', day: new Date().toISOString().slice(0, 10),
  category: '', paid_to: '',
  pay_account_id: '', sender_name: '', reference_no: '',
  receipt_path: '', receiptFile: null,
})
const modal = ref(emptyModal())

const total = computed(() => rows.value.reduce((s, r) => s + (+r.amount || 0), 0))

const categories = [
  'رواتب', 'صيانة', 'إيجار', 'كهرباء وماء', 'اتصالات', 'قرطاسية', 'تجهيزات', 'وقود', 'أخرى',
]

const TYPE_LABELS = { jawwal: 'جوال باي', palpay: 'بال باي', bank: 'بنكي', cash: 'نقداً' }
const typeLabel   = (t) => TYPE_LABELS[t] || t
// Label for account selector: show bank name when available
const accountLabel = (a) => `${a.name} — ${a.bank || TYPE_LABELS[a.type] || a.type}`
// Sub-label for expense list badge
const accountSubLabel = (e) => e.account_bank || typeLabel(e.account_type)

async function load() {
  loading.value = true
  const params = {}
  if (q.value)    params.q    = q.value
  if (from.value) params.from = from.value
  if (to.value)   params.to   = to.value
  try { rows.value = (await api('/admin/expenses', { params })).rows || [] }
  catch (e) { fail(e) }
  finally { loading.value = false }
}

async function loadAccounts() {
  try { accounts.value = (await api('/admin/pay-accounts')).rows || [] }
  catch {}
}

function openAdd() {
  modal.value = emptyModal()
  modal.value.show = true
}

function openEdit(e) {
  modal.value = {
    show: true, id: e.id,
    note: e.note || '', amount: e.amount, day: e.day,
    category: e.category || '', paid_to: e.paid_to || '',
    pay_account_id: e.pay_account_id || '',
    sender_name: e.sender_name || '',
    reference_no: e.reference_no || '',
    receipt_path: e.receipt_path || '',
    receiptFile: null,
  }
}

function onFile(evt) {
  modal.value.receiptFile = evt.target.files[0] || null
}

async function save() {
  if (!modal.value.amount || !modal.value.day) return
  saving.value = true
  try {
    const hasFile = !!modal.value.receiptFile
    let result

    if (hasFile) {
      const fd = new FormData()
      fd.append('note',           modal.value.note)
      fd.append('amount',         modal.value.amount)
      fd.append('day',            modal.value.day)
      fd.append('category',       modal.value.category)
      fd.append('paid_to',        modal.value.paid_to)
      fd.append('pay_account_id', modal.value.pay_account_id || '')
      fd.append('sender_name',    modal.value.sender_name)
      fd.append('reference_no',   modal.value.reference_no)
      fd.append('receipt',        modal.value.receiptFile)
      if (modal.value.id) fd.append('_method', 'PUT')

      result = await api(
        modal.value.id ? `/admin/expenses/${modal.value.id}` : '/admin/expenses',
        { method: 'POST', data: fd }
      )
    } else {
      const data = {
        note: modal.value.note, amount: modal.value.amount, day: modal.value.day,
        category: modal.value.category, paid_to: modal.value.paid_to,
        pay_account_id: modal.value.pay_account_id || null,
        sender_name: modal.value.sender_name, reference_no: modal.value.reference_no,
      }
      result = await api(
        modal.value.id ? `/admin/expenses/${modal.value.id}` : '/admin/expenses',
        { method: modal.value.id ? 'PUT' : 'POST', data }
      )
    }

    toast(modal.value.id ? 'تم التعديل' : 'تم الإضافة')
    modal.value.show = false
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function reverse(e) {
  if (!confirm(`إنشاء قيد عكسي لـ "${e.note || e.category}" بمبلغ ${e.amount}₪ ؟`)) return
  try {
    await api(`/admin/expenses/${e.id}/reverse`, { method: 'POST' })
    toast('تم إنشاء القيد العكسي')
    load()
  } catch (err) { fail(err) }
}

async function del(e) {
  if (!confirm(`حذف "${e.note || e.category}" بمبلغ ${e.amount}₪ ؟`)) return
  try {
    await api(`/admin/expenses/${e.id}`, { method: 'DELETE' })
    toast('تم الحذف')
    load()
  } catch (e) { fail(e) }
}

onMounted(() => { load(); loadAccounts() })
</script>

<style scoped>
.page-hd { display:flex; align-items:center; justify-content:space-between; margin-bottom:16px }

/* Filter */
.filter-bar  { display:flex; flex-direction:column; gap:8px; margin-bottom:14px }
.search-wrap { position:relative; display:flex; align-items:center; width:100% }
.search-icon { position:absolute; right:9px; color:var(--muted); pointer-events:none; display:flex }
.search-input { width:100%; border:1px solid var(--line); border-radius:8px; padding:7px 32px 7px 30px; background:var(--surface); color:var(--ink); font-size:13px; outline:none; transition:border-color .15s; box-sizing:border-box }
.search-input:focus { border-color:var(--primary) }
.search-clear { position:absolute; left:8px; background:none; border:none; cursor:pointer; color:var(--muted); display:flex; padding:0 }
.filter-row  { display:flex; gap:8px; align-items:center; flex-wrap:wrap }
.date-lbl    { display:flex; align-items:center; gap:5px; font-size:13px; color:var(--muted) }
.date-lbl input { border:1px solid var(--line); border-radius:8px; padding:6px 8px; background:var(--surface); color:var(--ink); font-size:13px }
.total-pill  { font-size:13px; font-weight:700; color:var(--primary); margin-right:auto }

/* List */
.exp-list { display:flex; flex-direction:column; gap:8px }

.exp-card {
  background:var(--surface); border:1px solid var(--line); border-radius:12px;
  padding:13px 14px; display:flex; flex-direction:column; gap:7px;
  border-right:3px solid var(--line);
}
.exp-card.cash     { border-right-color: var(--ok) }
.exp-card.jawwal   { border-right-color: #f59e0b }
.exp-card.palpay   { border-right-color: #8b5cf6 }
.exp-card.bank     { border-right-color: var(--primary) }
.exp-card.transfer { border-right-color: var(--primary) }
.exp-card.reversal {
  border-right-color: var(--danger, #dc2626);
  background: color-mix(in srgb, var(--danger, #dc2626) 4%, var(--surface));
  opacity: 0.85;
}

/* Row 1 */
.exp-top    { display:flex; justify-content:space-between; align-items:baseline; gap:10px }
.exp-desc   { font-size:14px; font-weight:700; color:var(--ink); flex:1; min-width:0;
              white-space:nowrap; overflow:hidden; text-overflow:ellipsis }
.exp-amount { font-size:17px; font-weight:800; color:var(--primary); white-space:nowrap; flex-shrink:0 }

/* Row 2 */
.exp-info { display:flex; flex-wrap:wrap; gap:6px; align-items:center }
.info-item {
  font-size:12px; color:var(--muted);
  display:flex; align-items:center; gap:3px;
}
.info-item.date { font-weight:500; color:var(--ink) }
.info-item.cat  {
  background:color-mix(in srgb,var(--line) 60%,transparent);
  padding:1px 7px; border-radius:20px;
}
.info-item.to   { color:var(--ink); font-weight:500 }
.info-icon      { display:flex; opacity:.5 }

/* Row 3 */
.exp-pay { display:flex; flex-wrap:wrap; gap:6px; align-items:center }

.pay-badge {
  font-size:11px; font-weight:700; padding:2px 9px; border-radius:20px;
  display:inline-flex; align-items:center; gap:4px;
}
.pay-badge.cash   { background:color-mix(in srgb,var(--ok) 15%,transparent); color:var(--ok) }
.pay-badge.jawwal { background:color-mix(in srgb,#f59e0b 15%,transparent); color:#b45309 }
.pay-badge.palpay { background:color-mix(in srgb,#8b5cf6 15%,transparent); color:#6d28d9 }
.pay-badge.bank, .pay-badge.transfer { background:color-mix(in srgb,var(--primary) 12%,transparent); color:var(--primary) }
.pay-type-label { font-weight:400; opacity:.75 }

.transfer-detail {
  font-size:11px; color:var(--muted);
  display:inline-flex; align-items:center; gap:4px;
}
.td-label {
  background:color-mix(in srgb,var(--line) 70%,transparent);
  padding:1px 5px; border-radius:4px; font-size:10px; color:var(--muted);
}
.transfer-detail.ref { direction:ltr }

.receipt-btn {
  display:inline-flex; align-items:center; gap:3px;
  font-size:11px; color:var(--primary); text-decoration:none;
  border:1px solid color-mix(in srgb,var(--primary) 30%,transparent);
  padding:1px 7px; border-radius:20px;
}
.receipt-btn:hover { background:color-mix(in srgb,var(--primary) 8%,transparent) }

.exp-actions { display:flex; gap:4px; margin-right:auto }
.icon-btn.sm { padding:4px; width:28px; height:28px }
.icon-btn.sm.danger:hover { color:var(--danger) }
.icon-btn.sm.warn:hover { color:#d97706 }
.exp-amount.negative { color: var(--danger, #dc2626) }

/* Modal */
.modal.wide { max-width:600px }
.form-grid {
  display:grid; grid-template-columns:1fr 1fr; gap:14px;
}
.form-grid label { display:flex; flex-direction:column; gap:5px; font-size:13px; font-weight:500; color:var(--muted) }
.form-grid label.full { grid-column:1 / -1 }
.form-grid input, .form-grid select {
  border:1px solid var(--line); border-radius:8px; padding:8px 10px;
  background:var(--bg,#fff); color:var(--ink); font-size:13px; outline:none;
  transition:border-color .15s; box-sizing:border-box; width:100%;
}
.form-grid input:focus, .form-grid select:focus { border-color:var(--primary) }
.file-hint { font-size:11px; color:var(--primary) }

@media (max-width:500px) { .form-grid { grid-template-columns:1fr } .form-grid label.full { grid-column:1 } }
</style>
