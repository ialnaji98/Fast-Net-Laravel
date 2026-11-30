<template>
  <div class="page">
    <div class="page-hd">
      <h2>مشتركو البرودباند</h2>
      <button class="btn primary sm" @click="openAdd"><span v-html="icon('plus',16)" /> مشترك</button>
    </div>
    <div class="filter-bar">
      <div class="search-wrap">
        <span class="search-icon" v-html="icon('search',15)" />
        <input v-model="q" class="search-input" placeholder="بحث بالاسم أو الجوال أو IP أو الباقة…" @input="load" />
        <button v-if="q" class="search-clear" @click="q='';load()" v-html="icon('close',13)" />
      </div>
      <div class="filter-row">
        <select v-model="status" @change="load" class="filter-select">
          <option value="">جميع الحالات</option>
          <option value="active">نشط</option>
          <option value="expiring">ينتهي خلال 7 أيام</option>
          <option value="expired">منتهي الاشتراك</option>
          <option value="inactive">موقوف</option>
        </select>
        <select v-model="kind" @change="load" class="filter-select">
          <option value="">جميع الأنواع</option>
          <option value="broadband">برودباند</option>
          <option value="ap">AP</option>
          <option value="other">أخرى</option>
        </select>
        <select v-model="packageF" @change="load" class="filter-select" v-if="packages.length">
          <option value="">جميع الباقات</option>
          <option v-for="p in packages" :key="p" :value="p">{{ p }}</option>
        </select>
        <select v-model="deviceId" @change="load" class="filter-select" v-if="devices.length">
          <option value="">جميع الأجهزة</option>
          <option v-for="d in devices" :key="d.id" :value="d.id">{{ d.name }}</option>
        </select>
        <button v-if="hasFilters" class="btn sm" @click="clearFilters">مسح الفلاتر</button>
      </div>
    </div>

    <!-- Summary -->
    <div class="kpi-grid" style="--cols:3;margin-bottom:12px" v-if="rows.length">
      <div class="kpi-card">
        <div class="kpi-label">الكل</div>
        <div class="kpi-val">{{ rows.length }}</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">نشط</div>
        <div class="kpi-val" style="color:var(--success)">{{ rows.filter(r=>r.active).length }}</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">منتهي</div>
        <div class="kpi-val" style="color:var(--danger)">{{ expiredCount }}</div>
      </div>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد نتائج</div>
    <div v-else class="list">
      <div v-for="s in rows" :key="s.id" class="list-row clickable" @click="openDetail(s)">
        <div class="list-info">
          <b>{{ s.name }}</b>
          <small>{{ s.phone }}{{ s.ip_address ? ' · ' + s.ip_address : '' }} · ₪{{ fMoney(s.price) }}/شهر</small>
        </div>
        <div style="display:flex;gap:6px;align-items:center;flex-shrink:0">
          <span v-if="s.expires_on" class="badge" :class="expiryClass(s.expires_on)">{{ fDay(s.expires_on) }}</span>
          <span class="badge" :class="s.active?'green':'red'">{{ s.active?'نشط':'موقوف' }}</span>
        </div>
      </div>
    </div>

    <!-- Packages datalist -->
    <datalist id="bb-packages-list">
      <option v-for="p in packages" :key="p" :value="p" />
    </datalist>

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
            <label>تاريخ الاشتراك<input v-model="form.start_date" type="date" /></label>
            <label>تاريخ الانتهاء<input v-model="form.expires_on" type="date" /></label>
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
import { useApi } from '../../composables/useApi'
import { useNavStore } from '../../stores/nav'
import { icon } from '../../composables/icons'
import { fMoney, fDay } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const emit = defineEmits(['navigate'])
const { api } = useApi()
const nav = useNavStore()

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

const today = new Date().toISOString().slice(0, 10)
const emptyForm = () => ({
  name:'', phone:'', address:'', package:'', price:0,
  start_date: today, expires_on:'',
  ip_address:'', username:'', password:'',
  router_name:'', router_username:'', router_password:'',
  wifi_ssid:'', wifi_password:'', notes:'',
  network_device_id: null,
})
const form = ref(emptyForm())

const expiredCount = computed(() => rows.value.filter(r => r.active && r.expires_on && r.expires_on < today).length)
const hasFilters   = computed(() => !!(q.value || kind.value || status.value || packageF.value || deviceId.value))

function expiryClass(exp) {
  if (!exp) return ''
  const diff = (new Date(exp) - new Date(today)) / 86400000
  if (diff < 0) return 'red'
  if (diff <= 7) return 'amber'
  return 'green'
}

async function load() {
  loading.value = true
  try {
    const params = {}
    if (q.value)        params.q         = q.value
    if (kind.value)     params.kind      = kind.value
    if (status.value)   params.status    = status.value
    if (packageF.value) params.package   = packageF.value
    if (deviceId.value) params.device_id = deviceId.value
    rows.value = (await api('/admin/broadband', { params })).rows || []
  }
  catch(e) { fail(e) } finally { loading.value = false }
}

function clearFilters() {
  q.value = ''; kind.value = ''; status.value = ''; packageF.value = ''; deviceId.value = ''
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
  nav.bbSubId = s.id
  emit('navigate', 'bb')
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
.filter-bar         { display:flex; flex-direction:column; gap:8px; margin-bottom:12px }
.search-wrap        { position:relative; display:flex; align-items:center; width:100% }
.search-icon        { position:absolute; right:9px; color:var(--muted); pointer-events:none; display:flex }
.search-input       { width:100%; border:1px solid var(--line); border-radius:8px; padding:7px 32px 7px 30px; background:var(--surface); color:var(--ink); font-size:13px; outline:none; transition:border-color .15s; box-sizing:border-box }
.search-input:focus { border-color:var(--primary) }
.search-clear       { position:absolute; left:8px; background:none; border:none; cursor:pointer; color:var(--muted); display:flex; padding:0 }
.filter-row         { display:flex; gap:8px; align-items:center; flex-wrap:wrap }
.filter-select      { border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px; flex:1 1 120px; min-width:0 }
@media (max-width:600px) { .filter-select { flex:1 1 100% } }
.form-section { font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.5px; padding:14px 0 6px; border-bottom:1px solid var(--border); margin-bottom:4px; }
.form-section:first-child { padding-top:0 }
</style>
