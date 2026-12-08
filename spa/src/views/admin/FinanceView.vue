<template>
  <div class="page">
    <div class="page-hd">
      <h2>المالية — طلبات العهدة</h2>
      <button class="btn primary sm" @click="openAdd">
        <span v-html="icon('plus', 16)" /> طلب جديد
      </button>
    </div>

    <div class="tabs" style="margin-bottom:14px">
      <button :class="{ on: tab === 'pending' }"  @click="tab='pending';  load()">معلّقة</button>
      <button :class="{ on: tab === 'approved' }" @click="tab='approved'; load()">موافق عليها</button>
      <button :class="{ on: tab === 'rejected' }" @click="tab='rejected'; load()">مرفوضة</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد طلبات</div>
    <div v-else class="req-list">
      <div v-for="r in rows" :key="r.id" class="req-card">
        <!-- Tier 1: name + amount + status -->
        <div class="req-top">
          <div class="req-title">
            <span class="req-name">{{ r.name }}</span>
            <span class="type-badge" :class="r.type === 'advance' ? 'type-advance' : 'type-expense'">
              {{ r.type === 'advance' ? 'سلفة شخصية' : 'عهدة شركة' }}
            </span>
            <span v-if="r.type !== 'advance' && r.category" class="badge">{{ r.category }}</span>
          </div>
          <div class="req-amount">{{ fMoney(r.amount) }}</div>
        </div>

        <!-- Tier 2: description + paid_to + date -->
        <div class="req-meta">
          <span v-if="r.reason">{{ r.reason }}</span>
          <span v-if="r.paid_to" class="req-sep">·</span>
          <span v-if="r.paid_to">{{ r.paid_to }}</span>
          <span v-if="r.day" class="req-sep">·</span>
          <span v-if="r.day" class="req-date">{{ r.day }}</span>
        </div>

        <!-- Tier 3: payment info (if approved) + actions -->
        <div class="req-bottom">
          <div v-if="r.status === 'approved'" class="req-pay-info"
               :class="{ clickable: r.transfer_ref || r.transfer_account || r.transfer_note || r.admin_note }"
               @click="r.transfer_ref || r.transfer_account || r.transfer_note || r.admin_note ? (openRow = openRow === r.id ? null : r.id) : null">
            <span v-html="icon('wallet', 13)" />
            <span>{{ r.account_name ? (r.account_bank || r.account_name) : 'نقداً' }}</span>
            <span v-if="r.transfer_ref" class="transfer-ref">· {{ r.transfer_ref }}</span>
          </div>
          <span v-else-if="r.status === 'rejected'" class="badge red">مرفوض</span>
          <span v-else class="badge yellow">معلّق</span>

          <div class="req-actions">
            <template v-if="r.status === 'pending'">
              <button class="btn sm success" @click="openSettle(r)">
                <span v-html="icon('check', 13)" /> تسوية
              </button>
              <button class="btn sm danger" @click="reject(r)">رفض</button>
            </template>
            <span v-else-if="r.status === 'approved'" class="badge green">مسوّى</span>
            <button class="btn sm" @click="openEdit(r)">
              <span v-html="icon('edit', 13)" /> تعديل
            </button>
            <button class="icon-btn danger" @click="deleteRow(r)" v-html="icon('trash', 14)" title="حذف" />
          </div>
        </div>
        <!-- Transfer details (expandable) -->
        <div v-if="openRow === r.id" class="req-transfer-detail">
          <div v-if="r.transfer_ref" class="rtd-row">
            <span>رقم الحوالة</span><b class="ltr">{{ r.transfer_ref }}</b>
          </div>
          <div v-if="r.transfer_account" class="rtd-row">
            <span>الحساب</span><b class="ltr">{{ r.transfer_account }}</b>
          </div>
          <div v-if="r.transfer_note" class="rtd-row">
            <span>ملاحظة الحوالة</span><b>{{ r.transfer_note }}</b>
          </div>
          <div v-if="r.admin_note" class="rtd-row">
            <span>ملاحظة المدير</span><b>{{ r.admin_note }}</b>
          </div>
        </div>
      </div>
    </div>

    <!-- Add / Direct-record modal -->
    <Teleport to="body">
      <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
        <div class="modal">
          <header>
            <h3>{{ editId ? (form.type === 'advance' ? 'تعديل السلفة' : 'تعديل العهدة') : 'طلب جديد' }}</h3>
            <button class="icon-btn" @click="showAdd=false" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body">
            <div class="form">
              <label>الموظف <span class="req-star">*</span>
                <select v-model="form.user_id">
                  <option value="">— اختر —</option>
                  <option v-for="e in emps" :key="e.id" :value="e.id">{{ e.name }}</option>
                </select>
              </label>
              <div v-if="!editId" class="type-seg">
                <button type="button" :class="['type-opt', form.type === 'advance' && 'active']"
                  @click="form.type = 'advance'">سلفة شخصية</button>
                <button type="button" :class="['type-opt', form.type === 'expense' && 'active']"
                  @click="form.type = 'expense'">عهدة شركة</button>
              </div>
              <label>الوصف <span class="req-star">*</span>
                <input v-model="form.reason"
                  :placeholder="form.type === 'advance' ? 'سبب السلفة' : 'وصف العهدة أو سببها'" />
              </label>
              <div class="cols">
                <label>المبلغ (₪) <span class="req-star">*</span>
                  <input v-model.number="form.amount" type="number" min="1" />
                </label>
                <label>التاريخ <span class="req-star">*</span>
                  <input v-model="form.day" type="date" />
                </label>
              </div>
              <div v-if="form.type !== 'advance'" class="cols">
                <label>الفئة
                  <select v-model="form.category">
                    <option v-for="c in CATEGORIES" :key="c" :value="c">{{ c }}</option>
                  </select>
                </label>
                <label>الجهة المستفيدة
                  <input v-model="form.paid_to" placeholder="المورد أو الجهة" />
                </label>
              </div>
              <label>طريقة الدفع
                <select v-model="form.pay_account_id">
                  <option value="">نقداً</option>
                  <option v-for="a in accounts" :key="a.id" :value="a.id">
                    {{ a.name }} — {{ a.bank || TYPE_LABELS[a.type] || a.type }}
                  </option>
                </select>
              </label>
              <template v-if="form.pay_account_id">
                <label>رقم الحوالة
                  <input v-model="form.transfer_ref" placeholder="اختياري" />
                </label>
                <label>الحساب المحوَّل إليه
                  <input v-model="form.transfer_account" placeholder="اختياري" />
                </label>
                <label>ملاحظة الحوالة
                  <input v-model="form.transfer_note" placeholder="اختياري" />
                </label>
              </template>
            </div>
          </div>
          <footer>
            <button class="btn" @click="showAdd=false">إلغاء</button>
            <button class="btn primary" @click="save"
              :disabled="saving || !form.user_id || !form.reason || !form.amount || !form.day">
              {{ saving ? 'جاري…' : editId ? 'حفظ التعديل' : 'حفظ مباشرة' }}
            </button>
          </footer>
        </div>
      </div>
    </Teleport>

    <!-- Settle modal -->
    <Teleport to="body">
      <div v-if="settleModal.show" class="modal-wrap in" @click.self="settleModal.show=false">
        <div class="modal">
          <header>
            <h3>تسوية العهدة</h3>
            <button class="icon-btn" @click="settleModal.show=false" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body">
            <div class="settle-summary">
              <div class="settle-row">
                <span>الموظف</span>
                <b>{{ settleModal.row?.name }}</b>
              </div>
              <div class="settle-row">
                <span>المبلغ</span>
                <b>{{ fMoney(settleModal.row?.amount) }}</b>
              </div>
              <div v-if="settleModal.row?.reason" class="settle-row">
                <span>الوصف</span>
                <b>{{ settleModal.row.reason }}</b>
              </div>
            </div>
            <div class="form" style="margin-top:14px">
              <label>طريقة الدفع <span class="req-star">*</span>
                <select v-model="settleModal.pay_account_id">
                  <option value="">نقداً</option>
                  <option v-for="a in accounts" :key="a.id" :value="a.id">
                    {{ a.name }} — {{ a.bank || TYPE_LABELS[a.type] || a.type }}
                  </option>
                </select>
              </label>
              <template v-if="settleModal.pay_account_id">
                <label>رقم الحوالة
                  <input v-model="settleModal.transfer_ref" placeholder="اختياري" />
                </label>
                <label>الحساب المحوَّل إليه
                  <input v-model="settleModal.transfer_account" placeholder="اختياري" />
                </label>
                <label>ملاحظة الحوالة
                  <input v-model="settleModal.transfer_note" placeholder="اختياري" />
                </label>
              </template>
              <label>ملاحظة للموظف
                <input v-model="settleModal.note" placeholder="اختياري" />
              </label>
            </div>
          </div>
          <footer>
            <button class="btn" @click="settleModal.show=false">إلغاء</button>
            <button class="btn primary" @click="confirmSettle" :disabled="saving">
              {{ saving ? 'جاري…' : 'تأكيد التسوية' }}
            </button>
          </footer>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const loading = ref(true)
const saving  = ref(false)
const tab     = ref('pending')
const rows    = ref([])
const emps    = ref([])
const accounts = ref([])

const CATEGORIES = ['مواصلات', 'مشتريات', 'خدمات', 'إيجار', 'رواتب', 'أدوات مكتبية', 'صيانة', 'أخرى']
const TYPE_LABELS = { jawwal: 'جوال باي', palpay: 'بال باي', bank: 'بنكي' }

const emptyForm = () => ({
  user_id: '', type: 'expense', reason: '', amount: '', day: new Date().toISOString().slice(0, 10),
  category: 'أخرى', paid_to: '', pay_account_id: '',
  transfer_ref: '', transfer_account: '', transfer_note: '',
})
const form    = ref(emptyForm())
const showAdd = ref(false)
const editId  = ref(null)

const settleModal = ref({ show: false, row: null, pay_account_id: '', note: '', transfer_ref: '', transfer_account: '', transfer_note: '' })
const openRow     = ref(null)

function openAdd() {
  editId.value  = null
  form.value    = emptyForm()
  showAdd.value = true
}

function openEdit(r) {
  editId.value = r.id
  form.value = {
    user_id:          r.user_id,
    type:             r.type             || 'expense',
    reason:           r.reason           || '',
    amount:           r.amount           || '',
    day:              r.day              || new Date().toISOString().slice(0, 10),
    category:         r.category         || 'أخرى',
    paid_to:          r.paid_to          || '',
    pay_account_id:   r.pay_account_id   || '',
    transfer_ref:     r.transfer_ref     || '',
    transfer_account: r.transfer_account || '',
    transfer_note:    r.transfer_note    || '',
  }
  showAdd.value = true
}

function openSettle(r) {
  settleModal.value = { show: true, row: r, pay_account_id: '', note: '', transfer_ref: '', transfer_account: '', transfer_note: '' }
}

async function load() {
  loading.value = true
  try {
    const [m, e, a] = await Promise.all([
      api('/admin/money', { params: { status: tab.value } }),
      emps.value.length ? Promise.resolve({ rows: emps.value }) : api('/admin/employees'),
      accounts.value.length ? Promise.resolve({ rows: accounts.value }) : api('/admin/pay-accounts'),
    ])
    rows.value     = m.rows || []
    emps.value     = e.rows || emps.value
    accounts.value = a.rows || accounts.value
  } catch (e) { fail(e) } finally { loading.value = false }
}

async function save() {
  if (!form.value.user_id || !form.value.reason || !form.value.amount || !form.value.day) return
  saving.value = true
  try {
    if (editId.value) {
      await api(`/admin/money/${editId.value}`, { method: 'PUT', data: form.value })
      toast('تم التعديل')
    } else {
      await api('/admin/money', { method: 'POST', data: form.value })
      toast('تمت الإضافة')
    }
    showAdd.value = false
    editId.value  = null
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

async function confirmSettle() {
  saving.value = true
  try {
    await api(`/admin/money/${settleModal.value.row.id}/decide`, {
      method: 'POST',
      data: {
        status:           'approved',
        pay_account_id:   settleModal.value.pay_account_id || null,
        note:             settleModal.value.note,
        transfer_ref:     settleModal.value.transfer_ref     || null,
        transfer_account: settleModal.value.transfer_account || null,
        transfer_note:    settleModal.value.transfer_note    || null,
      },
    })
    toast('تمت التسوية')
    settleModal.value.show = false
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

async function reject(r) {
  if (!confirm(`رفض طلب "${r.name}"؟`)) return
  try {
    await api(`/admin/money/${r.id}/decide`, { method: 'POST', data: { status: 'rejected' } })
    toast('تم الرفض')
    load()
  } catch (e) { fail(e) }
}

async function deleteRow(r) {
  const label = r.type === 'advance' ? 'السلفة' : 'العهدة'
  if (!confirm(`حذف ${label} "${r.name}" (${r.amount} ₪)؟`)) return
  try {
    await api(`/admin/money/${r.id}`, { method: 'DELETE' })
    toast('تم الحذف')
    load()
  } catch (e) { fail(e) }
}

onMounted(load)
</script>

<style scoped>
.req-list { display: flex; flex-direction: column; gap: 10px; max-width: 680px; }

.req-card {
  background: var(--surface); border: 1px solid var(--line); border-radius: 12px;
  padding: 14px 16px; display: flex; flex-direction: column; gap: 8px;
}

.req-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
.req-title { display: flex; flex-direction: column; gap: 4px; }
.req-name { font-weight: 700; font-size: 15px; color: var(--ink); }
.req-amount { font-size: 18px; font-weight: 800; color: var(--primary); white-space: nowrap; }

.req-meta { display: flex; gap: 5px; align-items: center; font-size: 13px; color: var(--muted); flex-wrap: wrap; }
.req-sep { color: var(--line); }
.req-date { color: var(--muted); font-size: 12px; }

.req-bottom {
  display: flex; align-items: center; justify-content: space-between;
  gap: 8px; padding-top: 8px; border-top: 1px solid var(--line);
}
.req-pay-info { display: flex; align-items: center; gap: 5px; font-size: 12.5px; color: var(--muted); flex-wrap: wrap; }
.req-pay-info.clickable { cursor: pointer; }
.req-pay-info.clickable:hover { color: var(--primary); }
.transfer-ref { font-size: 11.5px; color: var(--muted); }
.req-transfer-detail { display: flex; flex-direction: column; gap: 4px; padding: 8px 10px; background: var(--surface-2); border-radius: 8px; }
.rtd-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; font-size: 13px; }
.rtd-row span { color: var(--muted); flex-shrink: 0; }
.rtd-row b { font-weight: 600; text-align: left; }
.ltr { direction: ltr; display: inline-block; }
.req-actions { display: flex; gap: 6px; }

.req-star { color: var(--danger, #dc2626); }

/* Settle summary */
.settle-summary {
  background: var(--surface-2); border-radius: 10px; padding: 12px 14px;
  display: flex; flex-direction: column; gap: 6px;
}
.settle-row { display: flex; justify-content: space-between; align-items: center; font-size: 14px; }
.settle-row span { color: var(--muted); }
.settle-row b { font-weight: 700; }

/* form */
.form { display: flex; flex-direction: column; gap: 12px; }
.form label { display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 600; color: var(--muted); }
.form input, .form select {
  border: 1px solid var(--line); border-radius: 8px; padding: 8px 10px;
  background: var(--bg, #fff); color: var(--ink); font-size: 14px;
  outline: none; transition: border-color .15s; font-family: inherit;
}
.form input:focus, .form select:focus { border-color: var(--primary); }

.btn.success { background: var(--ok-soft); color: var(--ok); border-color: transparent; }
.btn.success:hover { background: color-mix(in srgb, var(--ok) 20%, transparent); }

/* Type badge on cards */
.type-badge { display: inline-block; font-size: 11px; font-weight: 600; padding: 1px 7px; border-radius: 20px; }
.type-advance { background: color-mix(in srgb, var(--primary) 12%, transparent); color: var(--primary); }
.type-expense { background: color-mix(in srgb, var(--muted) 12%, transparent); color: var(--muted); }

/* Type segmented control */
.type-seg { display: flex; border: 1px solid var(--line); border-radius: 8px; overflow: hidden; }
.type-opt {
  flex: 1; padding: 8px 0; font-size: 13px; font-weight: 600;
  background: none; border: none; cursor: pointer; color: var(--muted); transition: all .15s;
}
.type-opt.active { background: var(--primary); color: #fff; }
.type-opt:not(.active):hover { background: var(--surface-2, var(--line)); }
</style>
