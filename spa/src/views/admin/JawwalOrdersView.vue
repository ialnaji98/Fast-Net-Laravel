<template>
  <div class="page">
    <div class="page-hd">
      <h2>طلبات جوال</h2>
      <div style="display:flex;gap:8px">
        <button v-if="loggedIn" class="btn sm" @click="load" :disabled="loading">
          <span v-html="icon('refresh', 14)" /> تحديث
        </button>
        <button v-if="loggedIn" class="btn sm danger" @click="doLogout">تسجيل الخروج</button>
      </div>
    </div>

    <!-- ── Auth Modal ─────────────────────────────────────────────────────── -->
    <div v-if="!loggedIn" class="auth-box">
      <div class="auth-card">
        <div class="auth-title">الدخول إلى بوابة جوال</div>

        <!-- Step: idle / starting -->
        <template v-if="authStep === 'idle'">
          <p class="auth-hint">سيتم تسجيل الدخول باستخدام بيانات جوال المحفوظة في الإعدادات.</p>
          <div v-if="authError" class="auth-error">{{ authError }}</div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button class="btn primary" @click="startLogin" :disabled="authBusy">
              {{ authBusy ? 'جاري الاتصال…' : 'تسجيل الدخول' }}
            </button>
            <button class="btn sm" @click="goSettings">الإعدادات ←</button>
          </div>
        </template>

        <!-- Step: OTP — choose method -->
        <template v-if="authStep === 'otp'">
          <p class="auth-hint">{{ authMsg || 'اضغط "إرسال رمز" ليصلك رمز التحقق على هاتفك.' }}</p>
          <div v-if="authError" class="auth-error">{{ authError }}</div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
            <button class="btn primary" @click="sendSms" :disabled="authBusy || smsSent">
              {{ authBusy ? 'جاري الإرسال…' : smsSent ? 'تم الإرسال ✓' : 'إرسال رمز SMS' }}
            </button>
          </div>
          <template v-if="smsSent">
            <input v-model="otpCode" class="otp-input" placeholder="أدخل رمز التحقق" inputmode="numeric"
              maxlength="8" dir="ltr" @keyup.enter="verifyOtp" />
            <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap">
              <button class="btn primary" @click="verifyOtp" :disabled="authBusy || !otpCode">
                {{ authBusy ? 'جاري التحقق…' : 'تأكيد' }}
              </button>
              <button class="btn sm" @click="authStep='idle';authError='';smsSent=false">إلغاء</button>
            </div>
          </template>
        </template>
      </div>
    </div>

    <!-- ── Orders ─────────────────────────────────────────────────────────── -->
    <template v-if="loggedIn">
      <!-- Filters -->
      <div class="filter-bar">
        <div class="filter-row">
          <div class="date-range">
            <input v-model="fromDate" type="date" class="filter-select" @change="load" />
            <span style="color:var(--muted);padding:0 6px">—</span>
            <input v-model="toDate"   type="date" class="filter-select" @change="load" />
          </div>
          <select v-model="statusFilter" @change="load" class="filter-select">
            <option value="">كل الحالات</option>
            <option value="Completed">مكتملة</option>
            <option value="Pending">معلّقة</option>
            <option value="Rejected">مرفوضة</option>
            <option value="Cancelled">ملغاة</option>
          </select>
          <button v-if="statusFilter" class="btn sm" @click="statusFilter='';load()">مسح</button>
        </div>
      </div>

      <!-- Error (needs re-login) -->
      <div v-if="ordersError" class="error-banner">
        <span v-html="icon('close', 14)" />
        {{ ordersError }}
        <button v-if="needsRelogin" class="btn sm" @click="loggedIn=false;authStep='idle';ordersError=''"
          style="margin-right:auto">تسجيل الدخول</button>
      </div>

      <div v-if="loading" class="empty-state">جاري التحميل…</div>
      <div v-else-if="!loading && !ordersError && !rows.length" class="empty-state">لا توجد طلبات في هذه الفترة</div>

      <!-- Table -->
      <div v-else-if="rows.length" class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>رقم الطلب</th>
              <th>التاريخ</th>
              <th>النوع</th>
              <th>العدد</th>
              <th>الحالة</th>
              <th>آخر تحديث</th>
              <th>ملاحظة</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in rows" :key="r.skRequestId || r.TransactionNumber || r.requestId">
              <td dir="ltr">{{ r.skRequestId || r.TransactionNumber || r.requestId || '—' }}</td>
              <td>{{ fDate(r.requestDate || r.creationDate) }}</td>
              <td>{{ r.packageTypeId || r.type || r.packageName || '—' }}</td>
              <td>{{ r.numberOfSks ?? r.count ?? '—' }}</td>
              <td><span class="badge" :class="statusClass(r.status)">{{ statusLabel(r.status) }}</span></td>
              <td>{{ fDate(r.actionDate || r.lastUpdated) }}</td>
              <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                {{ r.rejectionReason || '' }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Raw fallback when field names unknown -->
      <div v-if="rawUnknown && rows.length" style="margin-top:16px">
        <p style="color:var(--muted);font-size:12px">هيكل البيانات غير معروف — عرض خام:</p>
        <div v-for="(r,i) in rows" :key="i" class="raw-card">
          <pre>{{ JSON.stringify(r, null, 2) }}</pre>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fDate } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const router  = useRouter()

// ── Auth state ─────────────────────────────────────────────────────────────
const loggedIn  = ref(false)
const authStep  = ref('idle')   // idle | otp
const authBusy  = ref(false)
const authError = ref('')
const authMsg   = ref('')
const smsSent   = ref(false)
const otpCode   = ref('')

// ── Orders state ───────────────────────────────────────────────────────────
const loading     = ref(false)
const ordersError = ref('')
const needsRelogin = ref(false)
const rows        = ref([])
const rawUnknown  = ref(false)

// Default: current month
const now = new Date()
const pad = n => String(n).padStart(2, '0')
const fromDate     = ref(`${now.getFullYear()}-${pad(now.getMonth()+1)}-01`)
const toDate       = ref(`${now.getFullYear()}-${pad(now.getMonth()+1)}-${pad(now.getDate())}`)
const statusFilter = ref('')

// ── Auth steps ─────────────────────────────────────────────────────────────
async function checkStatus() {
  try {
    const r = await api('/admin/jawwal/status')
    if (r.logged_in) { loggedIn.value = true; load() }
  } catch {}
}

async function startLogin() {
  authBusy.value = true; authError.value = ''
  try {
    const r = await api('/admin/jawwal/auth/start', { method: 'POST' })
    if (r.step === 'done') {
      loggedIn.value = true; load()
    } else if (r.step === 'otp') {
      authStep.value = 'otp'; authMsg.value = r.message || ''
    } else if (r.step === 'credentials_missing') {
      authError.value = r.error
    } else {
      authError.value = r.error || 'خطأ غير متوقع'
    }
  } catch (e) {
    authError.value = e?.response?.data?.error || 'تعذّر الاتصال بجوال'
  }
  finally { authBusy.value = false }
}

async function sendSms() {
  authBusy.value = true; authError.value = ''
  try {
    const r = await api('/admin/jawwal/auth/send-sms', { method: 'POST' })
    if (r.ok) { smsSent.value = true }
    else authError.value = r.error || 'فشل إرسال SMS'
  } catch (e) {
    authError.value = e?.response?.data?.error || 'تعذّر الإرسال'
  }
  finally { authBusy.value = false }
}

async function verifyOtp() {
  if (!otpCode.value) return
  authBusy.value = true; authError.value = ''
  try {
    const r = await api('/admin/jawwal/auth/verify', { method: 'POST', data: { code: otpCode.value } })
    if (r.ok) {
      loggedIn.value = true; authStep.value = 'idle'; otpCode.value = ''; smsSent.value = false
      load()
    } else {
      authError.value = r.error || 'رمز التحقق غير صحيح'
    }
  } catch (e) {
    authError.value = e?.response?.data?.error || 'تعذّر التحقق'
  }
  finally { authBusy.value = false }
}

async function doLogout() {
  try { await api('/admin/jawwal/auth/logout', { method: 'POST' }) } catch {}
  loggedIn.value = false; rows.value = []; authStep.value = 'idle'
  authError.value = ''; smsSent.value = false; otpCode.value = ''
}

// ── Orders ─────────────────────────────────────────────────────────────────
async function load() {
  loading.value = true; ordersError.value = ''; needsRelogin.value = false
  rows.value = []; rawUnknown.value = false
  try {
    const params = new URLSearchParams({
      from: fromDate.value, to: toDate.value, status: statusFilter.value,
    })
    const data = await api(`/admin/jawwal/orders?${params}`)

    if (Array.isArray(data)) rows.value = data
    else if (Array.isArray(data?.data)) rows.value = data.data
    else if (Array.isArray(data?.orders)) rows.value = data.orders
    else if (data && typeof data === 'object') {
      rows.value = Object.values(data).find(v => Array.isArray(v)) || [data]
      rawUnknown.value = true
    }
  } catch (e) {
    const data = e?.response?.data
    ordersError.value = data?.error || e?.message || 'تعذّر جلب الطلبات'
    if (e?.response?.status === 401 || data?.needs_login) {
      needsRelogin.value = true; loggedIn.value = false
    }
  }
  finally { loading.value = false }
}

function statusClass(s) {
  if (!s) return 'badge-default'
  const l = String(s).toLowerCase()
  if (l.includes('complet') || l.includes('approv') || l.includes('accept') || l === 'done') return 'badge-ok'
  if (l.includes('reject') || l.includes('cancel') || l === 'failed') return 'badge-err'
  if (l.includes('pend') || l === 'new' || l === 'submitted' || l === 'inprogress') return 'badge-warn'
  return 'badge-default'
}

function statusLabel(s) {
  if (!s) return '—'
  const map = {
    completed: 'مكتملة', done: 'منجزة',
    pending: 'معلّقة', new: 'جديد', submitted: 'مرسل', inprogress: 'جاري',
    approved: 'موافق', accepted: 'موافق',
    rejected: 'مرفوضة', cancelled: 'ملغاة', canceled: 'ملغاة', failed: 'فاشل',
  }
  return map[s.toLowerCase()] || s
}

function goSettings() { router.push({ name: 'settings' }) }

onMounted(checkStatus)
</script>

<style scoped>
.auth-box { display:flex; justify-content:center; padding:40px 16px }
.auth-card {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 14px;
  padding: 28px 32px;
  width: 100%;
  max-width: 420px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.auth-title { font-size: 16px; font-weight: 700; color: var(--ink) }
.auth-hint  { font-size: 13px; color: var(--muted); margin: 0 }
.auth-error { font-size: 13px; color: var(--danger); background:#fff1f1; border:1px solid #fcc; border-radius:8px; padding:8px 12px }
.otp-input  {
  width: 100%; padding: 10px 14px; border: 1px solid var(--line); border-radius: 8px;
  background: var(--surface); color: var(--ink); font-size: 20px; letter-spacing: 6px;
  text-align: center; outline: none; box-sizing: border-box;
}
.otp-input:focus { border-color: var(--primary) }
.error-banner {
  display:flex; align-items:center; gap:8px;
  background:#fff1f1; color:var(--danger); border:1px solid #fcc;
  border-radius:8px; padding:10px 14px; margin-bottom:12px; font-size:13px;
}
.table-wrap { overflow-x:auto; border:1px solid var(--line); border-radius:10px }
.data-table { width:100%; border-collapse:collapse; font-size:13px }
.data-table th {
  background:var(--surface); padding:8px 12px; text-align:right;
  font-weight:600; border-bottom:1px solid var(--line); color:var(--muted); white-space:nowrap
}
.data-table td { padding:8px 12px; border-bottom:1px solid var(--line); vertical-align:middle }
.data-table tr:last-child td { border-bottom:none }
.data-table tr:hover td { background:var(--surface) }
.badge { display:inline-block; padding:2px 8px; border-radius:20px; font-size:12px; font-weight:600 }
.badge-ok   { background:#e6f9ec; color:#1a7a3b }
.badge-err  { background:#fff0f0; color:#c0392b }
.badge-warn { background:#fff8e6; color:#b7760a }
.badge-default { background:var(--surface); color:var(--muted); border:1px solid var(--line) }
.date-range { display:flex; align-items:center }
.raw-card { background:var(--surface); border:1px solid var(--line); border-radius:8px; padding:12px; margin-bottom:8px; overflow-x:auto }
.raw-card pre { margin:0; font-size:12px; white-space:pre-wrap; word-break:break-all }
.filter-bar { display:flex; flex-direction:column; gap:8px; margin-bottom:12px }
.filter-row { display:flex; gap:8px; align-items:center; flex-wrap:wrap }
.filter-select { border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px }
.btn.danger { background:#fff0f0; color:var(--danger); border:1px solid #fcc }
</style>
