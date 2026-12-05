<template>
  <div class="page">
    <div class="page-hd" style="gap:10px;flex-wrap:wrap">
      <button class="btn sm" @click="router.push({name:'asubs'})" v-html="icon('arrow-right',16)" />
      <h2 style="flex:1;min-width:0">{{ sub?.name || 'تفاصيل المشترك' }}</h2>
      <template v-if="sub">
        <button class="btn sm" @click="openEdit" v-html="icon('edit',16)" />
        <button class="btn sm" :class="sub.active ? 'danger-soft' : 'primary'" @click="toggleActive">
          {{ sub.active ? 'إيقاف' : 'تفعيل' }}
        </button>
        <button class="btn danger sm" @click="del" v-html="icon('trash',15)" />
      </template>
    </div>

    <div v-if="!subId" class="empty-state">اختر مشتركاً من القائمة</div>
    <div v-else-if="loading" class="empty-state">جاري التحميل…</div>

    <template v-else-if="sub">
      <!-- Status strip -->
      <div class="status-strip">
        <div class="status-item">
          <span class="status-lbl">الحالة</span>
          <span class="badge" :class="sub.active?'green':'red'">{{ sub.active?'نشط':'موقوف' }}</span>
        </div>
        <div class="status-item" v-if="sub.device_type">
          <span class="status-lbl">نوع الجهاز</span>
          <span class="status-val">{{ sub.device_type }}</span>
        </div>
        <div class="status-item" v-if="sub.ip_address">
          <span class="status-lbl">IP</span>
          <span class="status-val dir-ltr">{{ sub.ip_address }}</span>
        </div>
        <div class="status-item" v-if="sub.device_name">
          <span class="status-lbl">الجهاز المغذي</span>
          <span class="status-val">{{ sub.device_name }}</span>
        </div>
        <div class="status-item" v-if="sub.address">
          <span class="status-lbl">العنوان</span>
          <span class="status-val">{{ sub.address }}</span>
        </div>
      </div>

      <!-- Tabs -->
      <nav class="tab-bar">
        <button :class="{on:tab==='info'}"    @click="tab='info'">المعلومات</button>
        <button :class="{on:tab==='conn'}"    @click="tab='conn'">بيانات الاتصال</button>
        <button :class="{on:tab==='wallet'}"  @click="tab='wallet'">
          المحفظة
          <span v-if="ledger.length" class="tab-cnt">{{ ledger.length }}</span>
        </button>
      </nav>

      <!-- Tab: المعلومات -->
      <div v-if="tab==='info'" class="info-grid">
        <div class="info-sec">
          <div class="info-sec-title">بيانات المشترك</div>
          <div class="info-row"><span class="info-lbl">الاسم</span><span class="info-val">{{ sub.name }}</span></div>
          <div class="info-row"><span class="info-lbl">الجوال</span><span class="info-val">{{ sub.phone || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">العنوان</span><span class="info-val">{{ sub.address || '—' }}</span></div>
        </div>
        <div class="info-sec">
          <div class="info-sec-title">بيانات الجهاز</div>
          <div class="info-row"><span class="info-lbl">نوع الجهاز (AP)</span><span class="info-val">{{ sub.device_type || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">عنوان IP</span><span class="info-val dir-ltr">{{ sub.ip_address || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">الجهاز المغذي</span><span class="info-val">{{ sub.device_name || '—' }}</span></div>
        </div>
        <div v-if="sub.notes" class="info-sec" style="grid-column:1/-1">
          <div class="info-sec-title">ملاحظات</div>
          <p style="margin:0;white-space:pre-line;color:var(--muted)">{{ sub.notes }}</p>
        </div>
      </div>

      <!-- Tab: بيانات الاتصال -->
      <div v-else-if="tab==='conn'" class="info-grid">
        <div class="info-sec">
          <div class="info-sec-title">الراوتر</div>
          <div class="info-row">
            <span class="info-lbl">اسم المستخدم</span>
            <div class="cred-row">
              <span class="info-val dir-ltr">{{ sub.router_username || '—' }}</span>
              <button v-if="sub.router_username" class="icon-btn xs" @click="copy(sub.router_username)" v-html="icon('copy',14)" title="نسخ" />
            </div>
          </div>
          <div class="info-row">
            <span class="info-lbl">كلمة المرور</span>
            <div class="cred-row">
              <span class="info-val dir-ltr">{{ showRouterPw ? (sub.router_password||'—') : '••••••••' }}</span>
              <button v-if="sub.router_password" class="icon-btn xs" @click="showRouterPw=!showRouterPw" v-html="icon(showRouterPw?'eye-off':'eye',14)" :title="showRouterPw?'إخفاء':'إظهار'" />
              <button v-if="sub.router_password" class="icon-btn xs" @click="copy(sub.router_password)" v-html="icon('copy',14)" title="نسخ" />
            </div>
          </div>
        </div>
        <div class="info-sec">
          <div class="info-sec-title">شبكة الواي فاي</div>
          <div class="info-row">
            <span class="info-lbl">اسم الشبكة (SSID)</span>
            <div class="cred-row">
              <span class="info-val dir-ltr">{{ sub.wifi_ssid || '—' }}</span>
              <button v-if="sub.wifi_ssid" class="icon-btn xs" @click="copy(sub.wifi_ssid)" v-html="icon('copy',14)" title="نسخ" />
            </div>
          </div>
          <div class="info-row">
            <span class="info-lbl">كلمة المرور</span>
            <div class="cred-row">
              <span class="info-val dir-ltr">{{ showWifiPw ? (sub.wifi_password||'—') : '••••••••' }}</span>
              <button v-if="sub.wifi_password" class="icon-btn xs" @click="showWifiPw=!showWifiPw" v-html="icon(showWifiPw?'eye-off':'eye',14)" :title="showWifiPw?'إخفاء':'إظهار'" />
              <button v-if="sub.wifi_password" class="icon-btn xs" @click="copy(sub.wifi_password)" v-html="icon('copy',14)" title="نسخ" />
            </div>
          </div>
        </div>
      </div>

      <!-- Tab: المحفظة -->
      <div v-else-if="tab==='wallet'">

        <!-- Wallet summary card -->
        <div class="wallet-card">
          <div class="wallet-kpis">
            <div class="wallet-kpi">
              <span class="wallet-kpi-lbl">الرصيد الافتتاحي</span>
              <span class="wallet-kpi-val">{{ fMoney(wallet.opening) }}</span>
            </div>
            <div class="wallet-kpi">
              <span class="wallet-kpi-lbl">مجموع الدفعات</span>
              <span class="wallet-kpi-val ok">+{{ fMoney(wallet.total_in) }}</span>
            </div>
            <div class="wallet-kpi">
              <span class="wallet-kpi-lbl">مجموع الخصومات</span>
              <span class="wallet-kpi-val" style="color:var(--danger)">−{{ fMoney(wallet.total_out) }}</span>
            </div>
            <div class="wallet-kpi wallet-kpi-bal">
              <span class="wallet-kpi-lbl">الرصيد الحالي</span>
              <span class="wallet-kpi-val" :class="balanceClass">{{ fMoney(wallet.balance) }}</span>
            </div>
          </div>
          <div v-if="wallet.credit_limit > 0" class="wallet-limit">
            <span>الحد المسموح بالسالب:</span>
            <b>{{ fMoney(wallet.credit_limit) }}</b>
            <span v-if="wallet.balance < 0" style="margin-right:10px">
              · المتاح قبل الحد:
              <b :class="wallet.balance < -wallet.credit_limit ? 'txt-danger' : 'txt-warn'">
                {{ fMoney(wallet.credit_limit + wallet.balance) }}
              </b>
            </span>
          </div>
        </div>

        <!-- Action buttons -->
        <div style="display:flex;gap:8px;margin-bottom:12px">
          <button class="btn primary sm" @click="openCredit"><span v-html="icon('plus',14)" /> دفعة واردة</button>
          <button class="btn danger-soft sm" @click="openDebit"><span v-html="icon('minus',14)" /> خصم / اشتراك</button>
        </div>

        <!-- Unified ledger -->
        <div v-if="!ledger.length" class="empty-state">لا توجد حركات</div>
        <div v-else class="ledger-list">
          <div class="ledger-head">
            <span>التاريخ</span><span>البيان</span><span style="text-align:left">المبلغ</span><span style="text-align:left">الرصيد</span><span></span>
          </div>
          <div v-for="entry in ledger" :key="entry._key" class="ledger-row" :class="entry.type==='credit' ? 'row-credit' : 'row-debit'">
            <span class="ledger-day">{{ fDay(entry.day) }}</span>
            <span class="ledger-note">
              <span class="ledger-badge" :class="entry.type==='credit' ? 'badge-credit' : 'badge-debit'">
                {{ entry.type==='credit' ? 'دفعة' : 'خصم' }}
              </span>
              {{ entry.note || '—' }}
            </span>
            <span class="ledger-amount" :class="entry.type==='credit' ? 'txt-ok' : 'txt-danger'">
              {{ entry.type==='credit' ? '+' : '−' }}{{ fMoney(entry.amount) }}
            </span>
            <span class="ledger-bal" :class="entry.runBalance >= 0 ? 'txt-ok' : 'txt-warn'">
              {{ fMoney(entry.runBalance) }}
            </span>
            <button class="icon-btn xs danger" @click="delEntry(entry)" v-html="icon('trash',13)" />
          </div>
        </div>
      </div>
    </template>

    <!-- Edit modal -->
    <div v-if="showEdit" class="modal-wrap in" @click.self="showEdit=false">
      <div class="modal" style="max-width:520px">
        <header>
          <h3>تعديل بيانات المشترك</h3>
          <button class="icon-btn" @click="showEdit=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form cols">
            <label>الاسم<input v-model="editForm.name" required /></label>
            <label>الجوال<input v-model="editForm.phone" inputmode="tel" /></label>
            <label class="span2">العنوان<input v-model="editForm.address" /></label>
            <label>نوع الجهاز (AP)<input v-model="editForm.device_type" /></label>
            <label>عنوان IP<input v-model="editForm.ip_address" dir="ltr" /></label>
            <label class="span2">الجهاز المغذي
              <select v-model="editForm.network_device_id">
                <option :value="null">— بدون —</option>
                <option v-for="d in networkDevices" :key="d.id" :value="d.id">{{ d.name }}</option>
              </select>
            </label>
            <label>اسم مستخدم الراوتر<input v-model="editForm.router_username" dir="ltr" /></label>
            <label>كلمة مرور الراوتر<input v-model="editForm.router_password" dir="ltr" /></label>
            <label>اسم شبكة الواي فاي (SSID)<input v-model="editForm.wifi_ssid" dir="ltr" /></label>
            <label>كلمة مرور الواي فاي<input v-model="editForm.wifi_password" dir="ltr" /></label>
            <label class="span2">ملاحظات<textarea v-model="editForm.notes" rows="2" /></label>
            <label>الرصيد الافتتاحي (₪)
              <input v-model.number="editForm.wallet_opening" type="number" step="0.01" />
            </label>
            <label>حد السالب المسموح (₪)
              <input v-model.number="editForm.credit_limit" type="number" min="0" step="0.01" placeholder="0 = بلا حد" />
            </label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="saveEdit" :disabled="saving">{{ saving?'جاري…':'حفظ التعديل' }}</button>
        </footer>
      </div>
    </div>

    <!-- Credit modal (دفعة واردة) -->
    <div v-if="showCreditModal" class="modal-wrap in" @click.self="showCreditModal=false">
      <div class="modal" style="max-width:360px">
        <header>
          <h3>دفعة واردة</h3>
          <button class="icon-btn" @click="showCreditModal=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form cols">
            <label>المبلغ (₪)<input v-model.number="creditForm.amount" type="number" min="0.01" step="0.01" /></label>
            <label>التاريخ<input v-model="creditForm.day" type="date" /></label>
            <label class="span2">طريقة الدفع
              <select v-model="creditForm.pay_account_id">
                <option :value="null">نقد</option>
                <option v-for="a in payAccounts" :key="a.id" :value="a.id">{{ a.name }}</option>
              </select>
            </label>
            <label class="span2">ملاحظة<input v-model="creditForm.note" /></label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="addCredit" :disabled="saving">{{ saving?'جاري…':'تسجيل' }}</button>
        </footer>
      </div>
    </div>

    <!-- Debit modal (خصم / اشتراك) -->
    <div v-if="showDebitModal" class="modal-wrap in" @click.self="showDebitModal=false">
      <div class="modal" style="max-width:360px">
        <header>
          <h3>خصم / اشتراك</h3>
          <button class="icon-btn" @click="showDebitModal=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form cols">
            <label>المبلغ (₪)<input v-model.number="debitForm.amount" type="number" min="0.01" step="0.01" /></label>
            <label>التاريخ<input v-model="debitForm.day" type="date" /></label>
            <label class="span2">البيان<input v-model="debitForm.note" placeholder="مثال: اشتراك شهر يناير" /></label>
          </div>
        </div>
        <footer>
          <button class="btn danger" @click="addDebit" :disabled="saving">{{ saving?'جاري…':'تسجيل' }}</button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fDay, fMoney } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const route  = useRoute()
const router = useRouter()
const { api } = useApi()

const loading         = ref(false)
const saving          = ref(false)
const sub             = ref(null)
const payments        = ref([])
const charges         = ref([])
const wallet          = ref({ opening: 0, credit_limit: 0, total_in: 0, total_out: 0, balance: 0 })
const networkDevices  = ref([])
const payAccounts     = ref([])
const tab             = ref('info')
const showEdit        = ref(false)
const showCreditModal = ref(false)
const showDebitModal  = ref(false)
const showRouterPw    = ref(false)
const showWifiPw      = ref(false)
const editForm        = ref({})
const today           = new Date().toISOString().slice(0, 10)
const creditForm      = ref({ amount: 0, day: today, note: '', pay_account_id: null })
const debitForm       = ref({ amount: 0, day: today, note: 'اشتراك' })

const subId = computed(() => Number(route.params.id) || null)

// Merged, sorted ledger with running balance
const ledger = computed(() => {
  const credits = payments.value.map(p => ({ ...p, _key: 'c' + p.id, type: 'credit' }))
  const debits  = charges.value.map(c  => ({ ...c, _key: 'd' + c.id, type: 'debit'  }))
  const all = [...credits, ...debits].sort((a, b) => {
    if (a.day !== b.day) return a.day < b.day ? -1 : 1
    return a.created_at - b.created_at
  })
  let running = wallet.value.opening
  for (const e of all) {
    if (e.type === 'credit') running += e.amount
    else                     running -= e.amount
    e.runBalance = running
  }
  return all.reverse() // newest first for display
})

const balanceClass = computed(() => {
  const b = wallet.value.balance
  if (b >= 0) return 'txt-ok'
  if (b >= -wallet.value.credit_limit) return 'txt-warn'
  return 'txt-danger'
})

async function load() {
  if (!subId.value) return
  loading.value = true
  tab.value = 'info'
  showRouterPw.value = false
  showWifiPw.value   = false
  try {
    const r = await api(`/admin/subscribers/${subId.value}`)
    sub.value      = r.subscriber
    payments.value = r.payments || []
    charges.value  = r.charges  || []
    wallet.value   = r.wallet   || { opening: 0, credit_limit: 0, total_in: 0, total_out: 0, balance: 0 }
  } catch (e) { fail(e) } finally { loading.value = false }
}

async function loadNetworkDevices() {
  try {
    const r = await api('/admin/network-devices')
    networkDevices.value = r.rows || r.devices || r || []
  } catch {}
}

async function loadPayAccounts() {
  if (payAccounts.value.length) return
  try {
    const r = await api('/admin/pay-accounts')
    payAccounts.value = r.rows || []
  } catch {}
}

function copy(text) {
  if (!text) return
  navigator.clipboard.writeText(text).then(() => toast('تم النسخ'))
}

function openEdit() {
  editForm.value = {
    ...sub.value,
    wallet_opening: sub.value.wallet_opening ?? 0,
    credit_limit:   sub.value.credit_limit   ?? 0,
  }
  showEdit.value = true
  if (!networkDevices.value.length) loadNetworkDevices()
}

function openCredit() {
  creditForm.value = { amount: 0, day: today, note: '', pay_account_id: null }
  showCreditModal.value = true
  loadPayAccounts()
}

function openDebit() {
  debitForm.value = { amount: 0, day: today, note: 'اشتراك' }
  showDebitModal.value = true
}

async function saveEdit() {
  saving.value = true
  try {
    await api(`/admin/subscribers/${subId.value}`, { method:'PUT', data: editForm.value })
    toast('تم التعديل')
    showEdit.value = false
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

async function toggleActive() {
  try {
    await api(`/admin/subscribers/${subId.value}`, { method:'PUT', data: { active: !sub.value.active } })
    load()
  } catch (e) { fail(e) }
}

async function del() {
  if (!confirm(`حذف مشترك "${sub.value.name}"؟ لا يمكن التراجع.`)) return
  try {
    await api(`/admin/subscribers/${subId.value}`, { method:'DELETE' })
    toast('تم الحذف')
    router.push({ name: 'asubs' })
  } catch (e) { fail(e) }
}

async function addCredit() {
  if (!creditForm.value.amount) return
  saving.value = true
  try {
    await api(`/admin/subscribers/${subId.value}/payments`, { method:'POST', data: creditForm.value })
    toast('تم تسجيل الدفعة')
    showCreditModal.value = false
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

async function addDebit() {
  if (!debitForm.value.amount) return
  saving.value = true
  try {
    await api(`/admin/subscribers/${subId.value}/charges`, { method:'POST', data: debitForm.value })
    toast('تم تسجيل الخصم')
    showDebitModal.value = false
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

async function delEntry(entry) {
  if (!confirm('حذف هذه الحركة؟')) return
  try {
    if (entry.type === 'credit')
      await api(`/admin/subscriber-payments/${entry.id}`, { method:'DELETE' })
    else
      await api(`/admin/subscriber-charges/${entry.id}`, { method:'DELETE' })
    toast('تم الحذف')
    load()
  } catch (e) { fail(e) }
}

watch(subId, (v) => { if (v) load(); else router.push({ name: 'asubs' }) }, { immediate: true })
</script>

<style scoped>
.status-strip    { display: flex; gap: 10px; flex-wrap: wrap; background: var(--surface); border: 1px solid var(--line); border-radius: 12px; padding: 12px 16px; margin-bottom: 14px }
.status-item     { display: flex; flex-direction: column; gap: 3px; min-width: 70px }
.status-lbl      { font-size: 11px; color: var(--muted); font-weight: 600 }
.status-val      { font-size: 15px; font-weight: 700 }
.tab-bar         { display: flex; gap: 2px; border-bottom: 2px solid var(--line); margin-bottom: 14px }
.tab-bar button  { background: none; border: none; padding: 8px 14px; font-size: 14px; color: var(--muted); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px; display: flex; align-items: center; gap: 5px }
.tab-bar button.on { color: var(--primary); border-bottom-color: var(--primary); font-weight: 600 }
.tab-cnt         { background: var(--primary-soft); color: var(--primary); border-radius: 10px; padding: 1px 6px; font-size: 11px; font-weight: 700 }
.info-grid       { display: grid; grid-template-columns: 1fr 1fr; gap: 14px }
@media (max-width: 540px) { .info-grid { grid-template-columns: 1fr } }
.info-sec        { background: var(--surface); border: 1px solid var(--line); border-radius: 12px; overflow: hidden }
.info-sec-title  { font-size: 11px; font-weight: 700; color: var(--muted); padding: 10px 14px 6px; border-bottom: 1px solid var(--line); text-transform: uppercase; letter-spacing: .4px }
.info-row        { display: flex; justify-content: space-between; align-items: center; padding: 8px 14px; border-bottom: 1px solid var(--line); font-size: 13px }
.info-row:last-child { border-bottom: none }
.info-lbl        { color: var(--muted); flex-shrink: 0 }
.info-val        { font-weight: 600; text-align: left; word-break: break-all }
.dir-ltr         { direction: ltr }
.cred-row        { display: flex; align-items: center; gap: 4px }
.icon-btn.xs     { width: 26px; height: 26px; padding: 0; display: grid; place-items: center }

/* Wallet card */
.wallet-card     { background: var(--surface); border: 1px solid var(--line); border-radius: 14px; padding: 16px; margin-bottom: 14px }
.wallet-kpis     { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 12px }
.wallet-kpi      { display: flex; flex-direction: column; gap: 4px }
.wallet-kpi-bal  { border-right: 2px solid var(--line); padding-right: 12px }
.wallet-kpi-lbl  { font-size: 11px; color: var(--muted); font-weight: 700 }
.wallet-kpi-val  { font-size: 20px; font-weight: 800 }
.wallet-limit    { margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--line); font-size: 13px; color: var(--muted); display: flex; align-items: center; gap: 6px; flex-wrap: wrap }
.wallet-limit b  { color: var(--ink) }

/* Ledger */
.ledger-list     { border: 1px solid var(--line); border-radius: 12px; overflow: hidden }
.ledger-head     { display: grid; grid-template-columns: 100px 1fr 110px 110px 36px; gap: 8px; padding: 8px 12px; background: var(--surface-2); font-size: 12px; font-weight: 700; color: var(--muted) }
.ledger-row      { display: grid; grid-template-columns: 100px 1fr 110px 110px 36px; gap: 8px; padding: 10px 12px; border-top: 1px solid var(--line); font-size: 13px; align-items: center }
.ledger-row:hover { background: var(--surface) }
.ledger-day      { color: var(--muted); font-size: 12px }
.ledger-note     { display: flex; align-items: center; gap: 6px; min-width: 0 }
.ledger-amount   { font-weight: 700; text-align: left }
.ledger-bal      { font-weight: 600; text-align: left; font-size: 12px }
.ledger-badge    { flex-shrink: 0; font-size: 10px; padding: 2px 6px; border-radius: 20px; font-weight: 700 }
.badge-credit    { background: #dcfce7; color: #16a34a }
.badge-debit     { background: #fee2e2; color: #dc2626 }
.txt-ok          { color: var(--ok) }
.txt-warn        { color: #f59e0b }
.txt-danger      { color: var(--danger) }

@media (max-width: 600px) {
  .ledger-head, .ledger-row { grid-template-columns: 80px 1fr 90px 32px; }
  .ledger-bal { display: none }
  .ledger-head span:nth-child(4) { display: none }
}
</style>
