<template>
  <div class="page">
    <div class="page-hd">
      <h2>طلبات جوال</h2>
      <button class="btn primary sm" @click="load" :disabled="loading">
        <span v-html="icon('refresh', 14)" /> تحديث
      </button>
    </div>

    <!-- Filters -->
    <div class="filter-bar">
      <div class="filter-row">
        <div class="date-range">
          <input v-model="fromDate" type="date" class="filter-select" @change="load" />
          <span style="color:var(--muted);padding:0 4px">—</span>
          <input v-model="toDate"   type="date" class="filter-select" @change="load" />
        </div>
        <select v-model="statusFilter" @change="load" class="filter-select">
          <option value="">كل الحالات</option>
          <option value="pending">معلّق</option>
          <option value="approved">موافق عليه</option>
          <option value="rejected">مرفوض</option>
          <option value="cancelled">ملغى</option>
        </select>
        <button v-if="statusFilter" class="btn sm" @click="statusFilter='';load()">مسح</button>
      </div>
    </div>

    <!-- Error -->
    <div v-if="error" class="error-banner">
      <span v-html="icon('close', 14)" />
      {{ error }}
      <button class="btn sm" @click="goSettings" style="margin-right:auto">إعداد البيانات</button>
    </div>

    <div v-if="loading && !error" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!loading && !error && !rows.length" class="empty-state">لا توجد طلبات في هذه الفترة</div>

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
            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ r.rejectionReason || '' }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Raw data fallback: if structure unknown show JSON cards -->
    <div v-if="rawUnknown && rows.length" style="margin-top:16px">
      <div v-for="(r,i) in rows" :key="i" class="raw-card">
        <pre>{{ JSON.stringify(r, null, 2) }}</pre>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fDate } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi()
const router  = useRouter()

const loading      = ref(false)
const error        = ref('')
const rows         = ref([])
const rawUnknown   = ref(false)

// Default: current month
const now = new Date()
const pad = n => String(n).padStart(2, '0')
const fromDate = ref(`${now.getFullYear()}-${pad(now.getMonth()+1)}-01`)
const toDate   = ref(`${now.getFullYear()}-${pad(now.getMonth()+1)}-${pad(now.getDate())}`)
const statusFilter = ref('')

async function load() {
  loading.value = true
  error.value   = ''
  rows.value    = []
  rawUnknown.value = false
  try {
    const params = new URLSearchParams({
      from:   fromDate.value,
      to:     toDate.value,
      status: statusFilter.value,
    })
    const data = await api(`/admin/jawwal/orders?${params}`)

    // The Jawwal API may wrap data in different shapes
    if (Array.isArray(data)) {
      rows.value = data
    } else if (Array.isArray(data?.data)) {
      rows.value = data.data
    } else if (Array.isArray(data?.orders)) {
      rows.value = data.orders
    } else if (data && typeof data === 'object') {
      // Unknown structure — show raw
      rows.value     = Object.values(data).find(v => Array.isArray(v)) || [data]
      rawUnknown.value = true
    }
  } catch (e) {
    error.value = e?.response?.data?.error || e?.message || 'تعذّر جلب الطلبات'
  }
  finally { loading.value = false }
}

function statusClass(s) {
  if (!s) return 'badge-default'
  s = String(s).toLowerCase()
  if (s.includes('approv') || s.includes('accept') || s === 'done' || s === 'completed') return 'badge-ok'
  if (s.includes('reject') || s.includes('cancel') || s === 'failed') return 'badge-err'
  if (s.includes('pend') || s === 'new' || s === 'submitted') return 'badge-warn'
  return 'badge-default'
}

function statusLabel(s) {
  if (!s) return '—'
  const map = {
    pending: 'معلّق', new: 'جديد', submitted: 'مرسل',
    approved: 'موافق', accepted: 'موافق', done: 'منجز', completed: 'منجز',
    rejected: 'مرفوض', cancelled: 'ملغى', canceled: 'ملغى', failed: 'فاشل',
  }
  return map[s.toLowerCase()] || s
}

function goSettings() {
  router.push({ name: 'settings' })
}

onMounted(load)
</script>

<style scoped>
.error-banner {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #fff1f1;
  color: var(--danger);
  border: 1px solid #fcc;
  border-radius: 8px;
  padding: 10px 14px;
  margin-bottom: 12px;
  font-size: 13px;
}
.table-wrap {
  overflow-x: auto;
  border: 1px solid var(--line);
  border-radius: 10px;
}
.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}
.data-table th {
  background: var(--surface);
  padding: 8px 12px;
  text-align: right;
  font-weight: 600;
  border-bottom: 1px solid var(--line);
  color: var(--muted);
  white-space: nowrap;
}
.data-table td {
  padding: 8px 12px;
  border-bottom: 1px solid var(--line);
  vertical-align: middle;
}
.data-table tr:last-child td { border-bottom: none }
.data-table tr:hover td { background: var(--surface) }
.badge { display:inline-block; padding:2px 8px; border-radius:20px; font-size:12px; font-weight:600 }
.badge-ok   { background:#e6f9ec; color:#1a7a3b }
.badge-err  { background:#fff0f0; color:#c0392b }
.badge-warn { background:#fff8e6; color:#b7760a }
.badge-default { background:var(--surface); color:var(--muted); border:1px solid var(--line) }
.date-range { display:flex; align-items:center }
.raw-card { background:var(--surface); border:1px solid var(--line); border-radius:8px; padding:12px; margin-bottom:8px; overflow-x:auto }
.raw-card pre { margin:0; font-size:12px; white-space:pre-wrap; word-break:break-all }
.filter-bar  { display:flex; flex-direction:column; gap:8px; margin-bottom:12px }
.filter-row  { display:flex; gap:8px; align-items:center; flex-wrap:wrap }
.filter-select { border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px }
</style>
