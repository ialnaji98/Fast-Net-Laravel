<template>
  <div class="page">
    <div class="page-hd">
      <h2>مشتركو البرودباند</h2>
      <div style="display:flex;gap:8px">
        <button class="btn sm" @click="openReport"><span v-html="icon('money',16)" /> أرصدة الشهر</button>
        <button class="btn primary sm" @click="openAdd"><span v-html="icon('plus',16)" /> مشترك</button>
      </div>
    </div>
    <div class="filter-bar">
      <div class="search-wrap">
        <span class="search-icon" v-html="icon('search',15)" />
        <input v-model="q" class="search-input" placeholder="بحث بالاسم أو الجوال أو IP أو الباقة…" @input="filterChange" />
        <button v-if="q" class="search-clear" @click="q='';load()" v-html="icon('close',13)" />
      </div>
      <select v-model="status" @change="filterChange" class="filter-select">
        <option value="">جميع الحالات</option>
        <option value="active">نشط</option>
        <option value="expiring">ينتهي خلال 7 أيام</option>
        <option value="expired">منتهي الاشتراك</option>
        <option value="inactive">موقوف</option>
      </select>
      <select v-model="kind" @change="filterChange" class="filter-select">
        <option value="">جميع الأنواع</option>
        <option value="broadband">برودباند</option>
        <option value="ap">AP</option>
        <option value="other">أخرى</option>
      </select>
      <select v-if="packages.length" v-model="packageF" @change="filterChange" class="filter-select">
        <option value="">جميع الباقات</option>
        <option v-for="p in packages" :key="p" :value="p">{{ p }}</option>
      </select>
      <select v-if="devices.length" v-model="deviceId" @change="filterChange" class="filter-select">
        <option value="">جميع الأجهزة</option>
        <option v-for="d in devices" :key="d.id" :value="d.id">{{ d.name }}</option>
      </select>
      <button v-if="hasFilters" class="btn sm" @click="clearFilters">مسح الفلاتر</button>
    </div>

    <!-- Summary -->
    <div class="kpi-grid" style="--cols:3;margin-bottom:12px" v-if="meta.total">
      <div class="kpi-card">
        <div class="kpi-label">الكل</div>
        <div class="kpi-val">{{ meta.total }}</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">نشط</div>
        <div class="kpi-val" style="color:var(--success)">{{ meta.active }}</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">منتهي</div>
        <div class="kpi-val" style="color:var(--danger)">{{ meta.expired }}</div>
      </div>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد نتائج</div>
    <div v-else class="list">
      <div v-for="s in rows" :key="s.id" class="list-row clickable" @click="openDetail(s)">
        <div class="list-info">
          <b>{{ s.name }}</b>
          <small>{{ s.phone }}{{ s.ip_address ? ' · ' + s.ip_address : '' }} · {{ fMoney(s.price) }}/شهر</small>
        </div>
        <div style="display:flex;gap:6px;align-items:center;flex-shrink:0">
          <span v-if="s.expires_on" class="badge" :class="expiryClass(s.expires_on)">{{ fExpiry(s.expires_on) }}</span>
          <span class="badge" :class="s.active?'green':'red'">{{ s.active?'نشط':'موقوف' }}</span>
        </div>
      </div>
    </div>

    <!-- Pagination -->
    <div v-if="meta.last_page > 1 || meta.total > 10" class="pag-bar">
      <div class="pag-info">
        {{ (page - 1) * perPage + 1 }}–{{ Math.min(page * perPage, meta.total) }} من {{ meta.total }}
      </div>
      <div class="pag-pages" v-if="meta.last_page > 1">
        <button class="pag-btn" :disabled="page <= 1" @click="goPage(page - 1)">‹</button>
        <template v-for="n in pageNumbers" :key="n">
          <span v-if="n === '…'" class="pag-ellipsis">…</span>
          <button v-else class="pag-btn" :class="{ active: n === page }" @click="goPage(n)">{{ n }}</button>
        </template>
        <button class="pag-btn" :disabled="page >= meta.last_page" @click="goPage(page + 1)">›</button>
      </div>
      <div class="pag-size">
        <label>في الصفحة
          <select v-model.number="perPage" @change="changePerPage">
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
        </label>
      </div>
    </div>

    <!-- Packages datalist -->
    <datalist id="bb-packages-list">
      <option v-for="p in packages" :key="p" :value="p" />
    </datalist>

    <!-- Monthly Report modal -->
    <div v-if="showReport" class="modal-wrap in" @click.self="showReport=false">
      <div class="modal" style="max-width:640px">
        <header>
          <h3>أرصدة الشهر</h3>
          <div style="display:flex;gap:8px;align-items:center">
            <input type="month" v-model="reportMonth" @change="loadReport" class="month-input" />
            <button class="icon-btn" @click="showReport=false" v-html="icon('close',22)" />
          </div>
        </header>
        <div class="modal-body">
          <div v-if="reportLoading" class="empty-state" style="padding:24px">جاري التحميل…</div>
          <template v-else-if="report">
            <!-- KPI strip -->
            <div class="report-kpi">
              <div class="report-kpi-card">
                <div class="report-kpi-label">الاشتراكات المطلوبة</div>
                <div class="report-kpi-val">{{ fMoney(report.total_due) }}</div>
              </div>
              <div class="report-kpi-card ok">
                <div class="report-kpi-label">المحصّل هذا الشهر</div>
                <div class="report-kpi-val">{{ fMoney(report.total_paid) }}</div>
              </div>
              <div class="report-kpi-card danger">
                <div class="report-kpi-label">المتبقي</div>
                <div class="report-kpi-val">{{ fMoney(report.remaining) }}</div>
              </div>
            </div>

            <!-- Filter toggle -->
            <div class="report-filter">
              <button class="rtab" :class="{active:reportFilter==='all'}"     @click="reportFilter='all'">الكل ({{ report.subscribers.length }})</button>
              <button class="rtab" :class="{active:reportFilter==='unpaid'}"  @click="reportFilter='unpaid'">غير المسددين ({{ report.subscribers.filter(s=>!s.is_paid).length }})</button>
              <button class="rtab" :class="{active:reportFilter==='paid'}"    @click="reportFilter='paid'">المسددون ({{ report.subscribers.filter(s=>s.is_paid).length }})</button>
            </div>

            <!-- Subscriber table -->
            <div class="report-table-wrap">
              <table class="report-table" v-if="filteredReport.length">
                <thead>
                  <tr>
                    <th>الاسم</th>
                    <th>الاشتراك</th>
                    <th>مدفوع هذا الشهر</th>
                    <th>الرصيد</th>
                    <th>الحالة</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="s in filteredReport" :key="s.id" class="report-row" @click="goSub(s.id)">
                    <td>{{ s.name }}</td>
                    <td>{{ fMoney(s.price) }}</td>
                    <td>{{ s.paid > 0 ? '₪' + fMoney(s.paid) : '—' }}</td>
                    <td :class="s.balance > 0 ? 'bal-credit' : s.balance < 0 ? 'bal-debt' : ''">
                      {{ s.balance === 0 ? '—' : (s.balance > 0 ? '+' : '') + '₪' + fMoney(Math.abs(s.balance)) }}
                    </td>
                    <td>
                      <span class="badge" :class="s.is_paid ? 'green' : 'red'">{{ s.is_paid ? 'مسدد' : 'غير مسدد' }}</span>
                    </td>
                  </tr>
                </tbody>
              </table>
              <div v-else class="empty-state" style="padding:16px">لا توجد نتائج</div>
            </div>

            <!-- Free subscribers section -->
            <template v-if="report.free_subscribers?.length">
              <div class="report-free-hd">اشتراكات مجانية ({{ report.free_subscribers.length }})</div>
              <div class="report-table-wrap">
                <table class="report-table">
                  <tbody>
                    <tr v-for="s in report.free_subscribers" :key="s.id" class="report-row" @click="goSub(s.id)">
                      <td>{{ s.name }}</td>
                      <td><span class="badge amber">مجاني</span></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </template>
          </template>
        </div>
      </div>
    </div>

    <!-- Add modal -->
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal" style="max-width:520px">
        <header>
          <h3>مشترك برودباند جديد</h3>
          <button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form-section">المعلومات الأساسية</div>
          <div class="form cols">
            <label>الاسم<input v-model="form.name" required /></label>
            <label>رقم الجوال<input v-model="form.phone" inputmode="tel" /></label>
            <label>الباقة
              <input v-model="form.package" list="bb-packages-list" autocomplete="off" />
            </label>
            <label>الرسوم الشهرية (₪)<input v-model.number="form.price" type="number" min="0" /></label>
            <label class="span2" style="display:flex;align-items:center;gap:8px;cursor:pointer">
              <input type="checkbox" v-model="form.is_free" style="width:auto" />
              اشتراك مجاني (لا يُطلب منه تسديد)
            </label>
            <label>تاريخ الانضمام<input v-model="form.start_date" type="date" @change="autoExpiry" /></label>
            <label>بداية الاشتراك<input v-model="form.sub_start" type="date" @change="autoExpiry" /></label>
            <label>نهاية الاشتراك<input v-model="form.expires_on" type="date" /></label>
            <label class="span2">العنوان<input v-model="form.address" /></label>
          </div>

          <div class="form-section">بيانات الاتصال</div>
          <div class="form cols">
            <label>IP Address<input v-model="form.ip_address" inputmode="url" dir="ltr" /></label>
            <label class="span2" style="display:grid"><!-- spacer --></label>
            <label>اسم مستخدم البرودباند<input v-model="form.username" dir="ltr" /></label>
            <label>كلمة مرور البرودباند<input v-model="form.password" dir="ltr" /></label>
          </div>

          <div class="form-section">بيانات الراوتر</div>
          <div class="form cols">
            <label>اسم الراوتر<input v-model="form.router_name" /></label>
            <label class="span2" style="display:grid"><!-- spacer --></label>
            <label>اسم مستخدم الراوتر<input v-model="form.router_username" dir="ltr" /></label>
            <label>كلمة مرور الراوتر<input v-model="form.router_password" dir="ltr" /></label>
          </div>

          <div class="form-section">بيانات الواي فاي</div>
          <div class="form cols">
            <label>اسم الشبكة (SSID)<input v-model="form.wifi_ssid" dir="ltr" /></label>
            <label>كلمة مرور الواي فاي<input v-model="form.wifi_password" dir="ltr" /></label>
          </div>

          <div class="form-section">الجهاز المغذي</div>
          <div class="form cols">
            <label class="span2">الجهاز المغذي
              <select v-model="form.network_device_id">
                <option :value="null">— بدون جهاز —</option>
                <option v-for="d in devices" :key="d.id" :value="d.id">{{ d.name }}{{ d.ip_address ? ' · '+d.ip_address : '' }}</option>
              </select>
            </label>
          </div>

          <div class="form" style="margin-top:4px">
            <label>ملاحظات<textarea v-model="form.notes" rows="2" /></label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="add" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney, fDay, fExpiry } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const router = useRouter()
const { api } = useApi()

const loading  = ref(true)
const saving   = ref(false)
const q        = ref('')
const kind     = ref('')
const status   = ref('')
const packageF = ref('')
const deviceId = ref('')
const rows     = ref([])
const devices  = ref([])
const packages = ref([])
const showAdd  = ref(false)

// Pagination
const page     = ref(1)
const perPage  = ref(25)
const meta     = ref({ total: 0, last_page: 1, active: 0, expired: 0 })

const pageNumbers = computed(() => {
  const lp = meta.value.last_page
  const cp = page.value
  if (lp <= 7) return Array.from({ length: lp }, (_, i) => i + 1)
  const set = new Set([1, lp])
  for (let i = Math.max(2, cp - 2); i <= Math.min(lp - 1, cp + 2); i++) set.add(i)
  const sorted = [...set].sort((a, b) => a - b)
  const result = []
  for (let i = 0; i < sorted.length; i++) {
    if (i > 0 && sorted[i] - sorted[i - 1] > 1) result.push('…')
    result.push(sorted[i])
  }
  return result
})

// Monthly report
const showReport   = ref(false)
const reportLoading = ref(false)
const reportMonth  = ref(new Date().toISOString().slice(0, 7))
const report       = ref(null)
const reportFilter = ref('all')

const filteredReport = computed(() => {
  if (!report.value) return []
  if (reportFilter.value === 'paid')   return report.value.subscribers.filter(s => s.is_paid)
  if (reportFilter.value === 'unpaid') return report.value.subscribers.filter(s => !s.is_paid)
  return report.value.subscribers
})

async function loadReport() {
  reportLoading.value = true
  try {
    report.value = await api('/admin/broadband/monthly-report', { params: { month: reportMonth.value } })
  } catch(e) { fail(e) } finally { reportLoading.value = false }
}

function openReport() {
  reportFilter.value = 'all'
  showReport.value = true
  loadReport()
}

function goSub(id) {
  showReport.value = false
  router.push({ name: 'bb', params: { id } })
}

const today = new Date().toISOString().slice(0, 10)
const emptyForm = () => ({
  name:'', phone:'', address:'', package:'', price:0, is_free:false,
  start_date: today, sub_start: today, expires_on:'',
  ip_address:'', username:'', password:'',
  router_name:'', router_username:'', router_password:'',
  wifi_ssid:'', wifi_password:'', notes:'',
  network_device_id: null,
})

function autoExpiry() {
  const base = form.value.sub_start || form.value.start_date
  if (!base) return
  if (!form.value.expires_on) {
    const [y, m, d] = base.split('-').map(Number)
    const em = m - 1 + 1
    const ey = y + Math.floor(em / 12)
    const nm = em % 12
    const lastDay = new Date(ey, nm + 1, 0).getDate()
    const td = Math.min(d, lastDay)
    const t = new Date(ey, nm, td)
    t.setDate(t.getDate() - 1)
    const ty = t.getFullYear()
    const tm = String(t.getMonth() + 1).padStart(2, '0')
    const tdd = String(t.getDate()).padStart(2, '0')
    form.value.expires_on = `${ty}-${tm}-${tdd}`
  }
}
const form = ref(emptyForm())

const hasFilters = computed(() => !!(q.value || kind.value || status.value || packageF.value || deviceId.value))

function expiryClass(exp) {
  if (!exp) return ''
  const diff = (new Date(exp.slice(0, 10) + 'T12:00:00Z') - new Date(today + 'T12:00:00Z')) / 86400000
  if (diff < 0) return 'red'
  if (diff <= 7) return 'amber'
  return 'green'
}

async function load() {
  loading.value = true
  try {
    const params = { page: page.value, per_page: perPage.value }
    if (q.value)        params.q         = q.value
    if (kind.value)     params.kind      = kind.value
    if (status.value)   params.status    = status.value
    if (packageF.value) params.package   = packageF.value
    if (deviceId.value) params.device_id = deviceId.value
    const res = await api('/admin/broadband', { params })
    rows.value = res.rows || []
    meta.value = { total: res.total || 0, last_page: res.last_page || 1, active: res.active || 0, expired: res.expired || 0 }
  }
  catch(e) { fail(e) } finally { loading.value = false }
}

function goPage(p) {
  if (typeof p !== 'number') return
  page.value = p
  load()
}

function changePerPage() {
  page.value = 1
  load()
}

function filterChange() {
  page.value = 1
  load()
}

function clearFilters() {
  q.value = ''; kind.value = ''; status.value = ''; packageF.value = ''; deviceId.value = ''
  page.value = 1
  load()
}

async function loadDevices() {
  try { devices.value = (await api('/admin/network-devices')).rows || [] }
  catch(e) { /* silent */ }
}

async function loadPackages() {
  try { packages.value = (await api('/admin/broadband/packages')).packages || [] }
  catch(e) { /* silent */ }
}

function openAdd() {
  form.value = emptyForm()
  showAdd.value = true
}

function openDetail(s) {
  router.push({ name: 'bb', params: { id: s.id } })
}

async function add() {
  saving.value = true
  try {
    await api('/admin/broadband', { method:'POST', data: form.value })
    toast('تمت الإضافة')
    showAdd.value = false
    load()
  } catch(e) { fail(e) } finally { saving.value = false }
}

onMounted(() => { load(); loadDevices(); loadPackages() })
</script>

<style scoped>
.filter-bar         { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:12px }
.search-wrap        { position:relative; flex:1 1 0; min-width:160px; display:flex; align-items:center }
.search-icon        { position:absolute; right:9px; color:var(--muted); pointer-events:none; display:flex }
.search-input       { width:100%; border:1px solid var(--line); border-radius:8px; padding:7px 32px 7px 30px; background:var(--surface); color:var(--ink); font-size:13px; outline:none; transition:border-color .15s; box-sizing:border-box }
.search-input:focus { border-color:var(--primary) }
.search-clear       { position:absolute; left:8px; background:none; border:none; cursor:pointer; color:var(--muted); display:flex; padding:0 }
.filter-select      { border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px; flex:0 0 auto; width:auto }
@media (max-width:600px) { .search-wrap { flex:1 1 100% } .filter-select { flex:1 1 calc(50% - 4px) } }
.form-section { font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.5px; padding:14px 0 6px; border-bottom:1px solid var(--border); margin-bottom:4px; }
.form-section:first-child { padding-top:0 }

/* Pagination */
.pag-bar      { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-top:12px; padding-top:10px; border-top:1px solid var(--line) }
.pag-info     { font-size:12px; color:var(--muted) }
.pag-pages    { display:flex; gap:4px; align-items:center }
.pag-btn      { min-width:32px; height:32px; padding:0 6px; border:1px solid var(--line); border-radius:7px; background:var(--surface); color:var(--ink); font-size:13px; cursor:pointer; transition:all .15s }
.pag-btn:hover:not(:disabled):not(.active) { border-color:var(--primary); color:var(--primary) }
.pag-btn.active  { background:var(--primary); border-color:var(--primary); color:#fff; font-weight:600 }
.pag-btn:disabled { opacity:.4; cursor:default }
.pag-ellipsis { font-size:13px; color:var(--muted); padding:0 2px }
.pag-size     { font-size:12px; color:var(--muted); display:flex; align-items:center; gap:6px }
.pag-size select { border:1px solid var(--line); border-radius:7px; padding:4px 8px; background:var(--surface); color:var(--ink); font-size:12px }
@media (max-width:600px) { .pag-bar { flex-direction:column; align-items:flex-start } }

/* Monthly report */
.month-input   { border:1px solid var(--line); border-radius:8px; padding:5px 8px; background:var(--surface); color:var(--ink); font-size:13px; outline:none }
.report-kpi    { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-bottom:14px }
.report-kpi-card { background:var(--surface); border:1px solid var(--line); border-radius:10px; padding:12px 14px; text-align:center }
.report-kpi-card.ok     { border-color:var(--ok,#22c55e);  background:color-mix(in srgb,var(--ok,#22c55e) 8%,transparent) }
.report-kpi-card.danger { border-color:var(--danger,#ef4444); background:color-mix(in srgb,var(--danger,#ef4444) 8%,transparent) }
.report-kpi-label { font-size:11px; color:var(--muted); margin-bottom:4px }
.report-kpi-val   { font-size:17px; font-weight:700 }
.report-filter  { display:flex; gap:4px; margin-bottom:12px; border-bottom:1px solid var(--line); padding-bottom:8px }
.rtab           { background:none; border:none; padding:5px 12px; border-radius:6px; cursor:pointer; font-size:12px; color:var(--muted); transition:all .15s }
.rtab.active    { background:var(--primary); color:#fff }
.rtab:hover:not(.active) { background:var(--surface) }
.report-table-wrap { max-height:380px; overflow-y:auto }
.report-free-hd    { font-size:12px; font-weight:700; color:var(--muted); margin:14px 0 6px; padding-top:10px; border-top:1px solid var(--line) }
.report-table   { width:100%; border-collapse:collapse; font-size:13px }
.report-table th { text-align:right; padding:7px 10px; font-size:11px; color:var(--muted); font-weight:600; background:var(--surface); position:sticky; top:0; z-index:1; border-bottom:1px solid var(--line) }
.report-table td { padding:8px 10px; border-bottom:1px solid var(--line) }
.report-row     { cursor:pointer; transition:background .12s }
.report-row:hover { background:var(--surface) }
.bal-credit     { color:var(--ok,#22c55e); font-weight:600 }
.bal-debt       { color:var(--danger,#ef4444); font-weight:600 }
@media (max-width:600px) {
  .report-kpi { grid-template-columns:1fr 1fr }
  .report-kpi-card:last-child { grid-column:1/-1 }
}
</style>
