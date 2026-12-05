<template>
  <div class="page">
    <div class="page-hd">
      <h2>الصناديق</h2>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!funds.length" class="empty-state">لا توجد صناديق</div>
    <div v-else class="funds-grid">
      <div
        v-for="f in funds" :key="f.id ?? 'cash'"
        class="fund-card"
        :class="{ negative: f.balance < 0 }"
      >
        <div class="fund-header">
          <div>
            <div class="fund-name">{{ f.name }}</div>
            <span class="type-badge" :class="f.type">{{ f.id == null ? typeLabel(f.type) : (f.bank || typeLabel(f.type)) }}</span>
          </div>
          <div class="fund-balance" :class="{ neg: f.balance < 0 }">
            {{ fMoney(f.balance) }}
          </div>
        </div>
        <div class="fund-stats">
          <div class="stat in">
            <span class="stat-label">إيداعات</span>
            <span class="stat-val">{{ fMoney(f.in) }}</span>
          </div>
          <div class="stat out">
            <span class="stat-label">سحوبات</span>
            <span class="stat-val">{{ fMoney(f.out) }}</span>
          </div>
        </div>
        <div class="fund-actions">
          <button class="btn sm" @click="openTx(f)">
            <span v-html="icon('list', 13)" /> المعاملات
          </button>
          <button class="btn sm primary" @click="openAdd(f)">
            <span v-html="icon('plus', 13)" /> إضافة
          </button>
        </div>
      </div>
    </div>

    <!-- Transaction History Modal -->
    <Teleport to="body">
      <div v-if="txModal.show" class="modal-wrap in" @click.self="txModal.show = false">
        <div class="modal wide tx-modal">
          <header>
            <h3>معاملات — {{ txModal.fund?.name }}</h3>
            <button class="icon-btn" @click="txModal.show = false" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body">
            <div v-if="txModal.loading" class="empty-state">جاري التحميل…</div>
            <div v-else-if="!txModal.rows.length" class="empty-state">لا توجد معاملات مسجلة</div>
            <div v-else class="tx-list">
              <div v-for="r in txModal.rows" :key="r.source + r.ref_id" class="tx-row">
                <div class="tx-main">
                  <span class="tx-note">{{ r.note }}</span>
                  <span class="source-chip" :class="r.source">{{ sourceLabel(r.source) }}</span>
                </div>
                <div class="tx-right">
                  <span v-if="+r.credit > 0" class="tx-credit">+{{ fMoney(r.credit) }}</span>
                  <span v-if="+r.debit > 0"  class="tx-debit">−{{ fMoney(r.debit) }}</span>
                  <span class="tx-day">{{ r.day }}</span>
                  <button
                    v-if="r.source === 'manual'"
                    class="icon-btn sm danger"
                    @click="delTx(r)"
                    v-html="icon('trash', 13)"
                  />
                </div>
              </div>
            </div>
          </div>
          <footer>
            <button class="btn" @click="txModal.show = false">إغلاق</button>
            <button class="btn primary sm" @click="openAdd(txModal.fund)">
              <span v-html="icon('plus', 13)" /> إضافة معاملة
            </button>
          </footer>
        </div>
      </div>
    </Teleport>

    <!-- Add Transaction Modal -->
    <Teleport to="body">
      <div v-if="addModal.show" class="modal-wrap in" @click.self="addModal.show = false">
        <div class="modal">
          <header>
            <h3>إضافة معاملة — {{ addModal.fund?.name }}</h3>
            <button class="icon-btn" @click="addModal.show = false" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body">
            <div class="form">
              <label>النوع
                <div class="type-toggle">
                  <button
                    class="toggle-btn"
                    :class="{ active: addModal.type === 'deposit' }"
                    @click="addModal.type = 'deposit'"
                  >إيداع</button>
                  <button
                    class="toggle-btn"
                    :class="{ active: addModal.type === 'withdrawal' }"
                    @click="addModal.type = 'withdrawal'"
                  >سحب</button>
                </div>
              </label>
              <label>المبلغ (₪)
                <input v-model.number="addModal.amount" type="number" min="0.01" step="0.01" />
              </label>
              <label>التاريخ
                <input v-model="addModal.day" type="date" />
              </label>
              <label>ملاحظة
                <input v-model="addModal.note" placeholder="وصف اختياري" />
              </label>
            </div>
          </div>
          <footer>
            <button class="btn" @click="addModal.show = false">إلغاء</button>
            <button class="btn primary" @click="saveTx" :disabled="saving">
              {{ saving ? 'جاري…' : 'حفظ' }}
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
const funds   = ref([])

const TYPE_LABELS   = { cash: 'نقد', jawwal: 'جوال باي', palpay: 'بال باي', bank: 'بنكي' }
const SOURCE_LABELS = {
  bb_credit:           'دفعة برودباند',
  subscriber_payment:  'دفعة مشترك',
  expense:             'مصروف',
  distributor_payment: 'دفعة موزع',
  manual:              'تسوية يدوية',
  salary:              'راتب',
  advance:             'سلفة',
}
const typeLabel   = (t) => TYPE_LABELS[t]   || t
const sourceLabel = (s) => SOURCE_LABELS[s] || s

// fund id used in API: null → 0
const fundApiId = (f) => f.id ?? 0

const txModal = ref({ show: false, fund: null, loading: false, rows: [] })
const addModal = ref({ show: false, fund: null, type: 'deposit', amount: '', day: new Date().toISOString().slice(0, 10), note: '' })

async function load() {
  loading.value = true
  try { funds.value = (await api('/admin/funds')).funds || [] }
  catch (e) { fail(e) }
  finally { loading.value = false }
}

async function openTx(f) {
  txModal.value = { show: true, fund: f, loading: true, rows: [] }
  try {
    const res = await api(`/admin/funds/${fundApiId(f)}/transactions`)
    txModal.value.rows = res.rows || []
  } catch (e) { fail(e) }
  finally { txModal.value.loading = false }
}

function openAdd(f) {
  addModal.value = {
    show: true, fund: f, type: 'deposit',
    amount: '', day: new Date().toISOString().slice(0, 10), note: '',
  }
}

async function saveTx() {
  if (!addModal.value.amount || !addModal.value.day) return
  saving.value = true
  try {
    await api(`/admin/funds/${fundApiId(addModal.value.fund)}/transactions`, {
      method: 'POST',
      data: {
        type:   addModal.value.type,
        amount: addModal.value.amount,
        day:    addModal.value.day,
        note:   addModal.value.note,
      }
    })
    toast('تمت الإضافة')
    addModal.value.show = false
    // Refresh fund list and open tx modal if it was open
    await load()
    if (txModal.value.show && txModal.value.fund?.id === addModal.value.fund?.id) {
      await openTx(addModal.value.fund)
    }
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function delTx(r) {
  if (!confirm('حذف هذه المعاملة اليدوية؟')) return
  try {
    await api(`/admin/fund-transactions/${r.ref_id}`, { method: 'DELETE' })
    toast('تم الحذف')
    // Refresh tx list
    if (txModal.value.show) await openTx(txModal.value.fund)
    await load()
  } catch (e) { fail(e) }
}

onMounted(load)
</script>

<style scoped>
.page-hd { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px }

/* Grid */
.funds-grid {
  display:grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap:14px;
}

/* Fund card */
.fund-card {
  background:var(--surface); border:1px solid var(--line); border-radius:14px;
  padding:16px; display:flex; flex-direction:column; gap:12px;
}
.fund-card.negative { border-color:color-mix(in srgb,var(--danger) 30%,var(--line)) }

.fund-header { display:flex; justify-content:space-between; align-items:flex-start; gap:8px }
.fund-name   { font-size:15px; font-weight:700; color:var(--ink); margin-bottom:4px }
.fund-balance { font-size:22px; font-weight:800; color:var(--ok); white-space:nowrap }
.fund-balance.neg { color:var(--danger) }

.type-badge {
  font-size:11px; padding:2px 8px; border-radius:20px; font-weight:600;
  display:inline-block;
}
.type-badge.cash   { background:color-mix(in srgb,var(--ok) 15%,transparent); color:var(--ok) }
.type-badge.jawwal { background:color-mix(in srgb,#f59e0b 15%,transparent); color:#b45309 }
.type-badge.palpay { background:color-mix(in srgb,#8b5cf6 15%,transparent); color:#6d28d9 }
.type-badge.bank   { background:color-mix(in srgb,var(--primary) 12%,transparent); color:var(--primary) }

.fund-stats { display:flex; gap:12px }
.stat { flex:1; display:flex; flex-direction:column; gap:2px; padding:8px 10px; border-radius:8px }
.stat.in  { background:color-mix(in srgb,var(--ok) 8%,transparent) }
.stat.out { background:color-mix(in srgb,var(--danger) 8%,transparent) }
.stat-label { font-size:11px; color:var(--muted) }
.stat-val   { font-size:13px; font-weight:700 }
.stat.in  .stat-val { color:var(--ok) }
.stat.out .stat-val { color:var(--danger) }

.fund-actions { display:flex; gap:8px; padding-top:4px; border-top:1px solid var(--line) }

/* Transaction list */
.tx-modal { max-width:580px }
.tx-list { display:flex; flex-direction:column; gap:6px; max-height:420px; overflow-y:auto }

.tx-row {
  display:flex; align-items:flex-start; justify-content:space-between; gap:10px;
  background:var(--bg,#fff); border:1px solid var(--line); border-radius:8px;
  padding:9px 11px;
}
.tx-main  { display:flex; flex-direction:column; gap:4px; min-width:0; flex:1 }
.tx-note  { font-size:13px; font-weight:500; color:var(--ink); overflow:hidden; text-overflow:ellipsis; white-space:nowrap }

.source-chip {
  font-size:10px; padding:1px 6px; border-radius:12px; width:fit-content;
  background:color-mix(in srgb,var(--line) 60%,transparent); color:var(--muted);
}
.source-chip.manual             { background:color-mix(in srgb,var(--primary) 10%,transparent); color:var(--primary) }
.source-chip.bb_credit          { background:color-mix(in srgb,var(--ok) 10%,transparent); color:var(--ok) }
.source-chip.subscriber_payment { background:color-mix(in srgb,#06b6d4 10%,transparent); color:#0e7490 }
.source-chip.expense            { background:color-mix(in srgb,var(--danger) 10%,transparent); color:var(--danger) }
.source-chip.distributor_payment{ background:color-mix(in srgb,#f59e0b 10%,transparent); color:#b45309 }
.source-chip.salary             { background:color-mix(in srgb,#8b5cf6 10%,transparent); color:#6d28d9 }
.source-chip.advance            { background:color-mix(in srgb,#f97316 10%,transparent); color:#c2410c }

.tx-right  { display:flex; align-items:center; gap:7px; flex-shrink:0 }
.tx-credit { font-size:13px; font-weight:700; color:var(--ok) }
.tx-debit  { font-size:13px; font-weight:700; color:var(--danger) }
.tx-day    { font-size:11px; color:var(--muted) }
.icon-btn.sm.danger { width:24px; height:24px; padding:3px; color:var(--muted) }
.icon-btn.sm.danger:hover { color:var(--danger) }

/* Add form */
.form { display:flex; flex-direction:column; gap:12px }
.form label { display:flex; flex-direction:column; gap:5px; font-size:13px; font-weight:600; color:var(--muted) }
.form input {
  border:1px solid var(--line); border-radius:8px; padding:8px 10px;
  background:var(--bg,#fff); color:var(--ink); font-size:13px; outline:none;
  transition:border-color .15s;
}
.form input:focus { border-color:var(--primary) }

/* Type toggle */
.type-toggle { display:flex; gap:0; border:1px solid var(--line); border-radius:8px; overflow:hidden }
.toggle-btn {
  flex:1; padding:8px; font-size:13px; font-weight:600;
  background:transparent; border:none; cursor:pointer; color:var(--muted);
  transition:background .15s, color .15s;
}
.toggle-btn.active.in-deposit  { background:color-mix(in srgb,var(--ok) 15%,transparent); color:var(--ok) }
.toggle-btn.active              { background:var(--primary); color:#fff }
.toggle-btn:first-child { border-radius:7px 0 0 7px }
.toggle-btn:last-child  { border-radius:0 7px 7px 0 }

@media (max-width:500px) {
  .funds-grid { grid-template-columns:1fr }
}
</style>
