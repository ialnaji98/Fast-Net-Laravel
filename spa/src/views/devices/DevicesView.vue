<template>
  <div class="page">
    <div class="page-hd">
      <h2>الأجهزة والراوترات</h2>
      <div style="display:flex;align-items:center;gap:6px">
        <div class="view-toggle">
          <button :class="{on:viewMode==='cards'}" @click="viewMode='cards'" :title="'بطاقات'">
            <span v-html="icon('cards',14)" />
          </button>
          <button :class="{on:viewMode==='tree'}" @click="viewMode='tree'" :title="'شجرة'">
            <span v-html="icon('network',14)" />
          </button>
        </div>
        <button class="btn primary sm" @click="openAdd"><span v-html="icon('plus',16)" /> جهاز</button>
      </div>
    </div>

    <div v-if="viewMode==='cards'" class="tabs">
      <button :class="{on:tab==='router'}" @click="tab='router'">راوترات</button>
      <button :class="{on:tab==='switch'}" @click="tab='switch'">سويتشات</button>
      <button :class="{on:tab==='ap'}"     @click="tab='ap'">نقاط وصول</button>
      <button :class="{on:tab===''}"        @click="tab=''">الكل</button>
    </div>
    <div class="filter-bar">
      <div class="search-wrap">
        <span class="search-icon" v-html="icon('search',15)" />
        <input v-model="q" class="search-input" placeholder="بحث بالاسم أو IP أو الموقع…" />
        <button v-if="q" class="search-clear" @click="q=''" v-html="icon('close',13)" />
      </div>
      <select v-model="filterLine" class="filter-select">
        <option value="">كل الخطوط</option>
        <option :value="NO_LINE">بدون خط</option>
        <option v-for="l in lineOptions" :key="l" :value="l">{{ l }}</option>
      </select>
      <select v-model="filterBrand" class="filter-select">
        <option value="">كل الماركات</option>
        <option v-for="b in brandOptions" :key="b" :value="b">{{ b }}</option>
      </select>
      <select v-model="filterStatus" class="filter-select sm">
        <option value="">الكل</option>
        <option value="active">نشط</option>
        <option value="inactive">معطّل</option>
      </select>
      <button v-if="hasFilters" class="btn sm" @click="clearFilters">مسح الفلاتر</button>
    </div>

    <!-- Results count -->
    <div v-if="!loading && rows.length && hasFilters" class="results-count">
      {{ filteredRows.length }} من {{ rows.length }} جهاز
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد أجهزة</div>
    <div v-else-if="viewMode==='tree' && !orgTree.length" class="empty-state">لا توجد نتائج مطابقة</div>
    <div v-else-if="viewMode==='tree'" class="levels-view">
      <div v-for="(col, ci) in visibleColumns" :key="ci" class="level-col">
        <div class="level-col-hd">{{ ci === 0 ? 'الجذر' : 'المستوى ' + ci }}</div>
        <div
          v-for="node in col" :key="node.id"
          class="level-node"
          :class="{ selected: colSelected[ci] === node.id }"
          @click="colSelect(ci, node)"
        >
          <div class="level-node-icon" :class="typeClass(node.type)">
            <span v-html="icon(typeIcon(node.type), 13)" />
          </div>
          <div class="level-node-info">
            <div class="level-node-name">
              {{ node.name }}
              <span v-if="node.line" class="line-badge" style="font-size:10px">{{ node.line }}</span>
            </div>
            <div class="level-node-sub">
              <span v-if="node.ip_address" class="level-node-ip">{{ node.ip_address }}</span>
              <span class="badge" :class="node.status==='active'?'green':'red'" style="font-size:10px;padding:1px 5px">{{ node.status==='active'?'نشط':'معطّل' }}</span>
            </div>
          </div>
          <div class="level-node-end">
            <button v-if="node.ip_address" class="icon-btn ping-btn lvl-action" :class="pingState(node.id)"
              @click.stop="doPing(node)" :disabled="pinging[node.id]" :title="pingTitle(node.id)"
              v-html="icon(pinging[node.id]?'loader':'wifi',12)" />
            <button class="icon-btn edit-btn lvl-action" @click.stop="openEdit(node)" v-html="icon('edit',12)" title="تعديل" />
            <span v-if="node._ch.length" class="level-chev" v-html="icon('arrow-left',13)" />
          </div>
        </div>
      </div>
    </div>
    <div v-else-if="!filteredRows.length" class="empty-state">لا توجد نتائج مطابقة</div>
    <div v-else class="cards-grid">
      <div v-for="d in filteredRows" :key="d.id" class="dev-card">

        <!-- Card header -->
        <div class="card-hd">
          <div class="card-hd-left">
            <div class="dev-icon" :class="typeClass(d.type)">
              <span v-html="icon(typeIcon(d.type), 20)" />
            </div>
            <div>
              <div class="card-name">
                {{ d.name || '—' }}
                <span v-if="d.line" class="line-badge">{{ d.line }}</span>
              </div>
              <div class="card-badges">
                <span class="badge" :class="typeLabel(d.type).cls">{{ typeLabel(d.type).text }}</span>
                <span class="badge" :class="d.status==='active'?'green':'red'">{{ d.status==='active'?'نشط':'معطّل' }}</span>
              </div>
            </div>
          </div>
          <div style="display:flex;align-items:center;gap:4px">
            <button v-if="d.ip_address"
              class="icon-btn ping-btn"
              :class="pingState(d.id)"
              @click="doPing(d)"
              :disabled="pinging[d.id]"
              :title="pingTitle(d.id)"
              v-html="icon(pinging[d.id]?'loader':'wifi',15)"
            />
            <button class="icon-btn edit-btn" @click="openEdit(d)" v-html="icon('edit',16)" title="تعديل" />
          </div>
        </div>

        <!-- Card body -->
        <div class="card-body">

          <!-- Brand / Model / Firmware -->
          <div v-if="d.brand || d.model || d.firmware" class="info-row">
            <span class="info-icon">🏷</span>
            <span>
              <span v-if="d.brand || d.model" class="info-val">{{ [d.brand, d.model].filter(Boolean).join(' · ') }}</span>
              <span v-if="(d.brand || d.model) && d.firmware" class="info-sep"> / </span>
              <span v-if="d.firmware" class="info-muted">{{ d.firmware }}</span>
            </span>
          </div>

          <!-- IP / MAC -->
          <div v-if="d.ip_address || d.mac_address" class="info-row">
            <span class="info-icon">🌐</span>
            <span>
              <span v-if="d.ip_address" class="info-mono">{{ d.ip_address }}</span>
              <span v-if="d.ip_address && d.mac_address" class="info-sep">  ·  </span>
              <span v-if="d.mac_address" class="info-mono info-muted">{{ d.mac_address }}</span>
            </span>
          </div>

          <!-- Location -->
          <div v-if="d.location" class="info-row">
            <span class="info-icon">📍</span>
            <span class="info-val">{{ d.location }}</span>
          </div>

          <!-- Login credentials -->
          <div v-if="d.username || d.password" class="info-row">
            <span class="info-icon">🔑</span>
            <span class="cred-row">
              <span v-if="d.username" class="info-mono">{{ d.username }}</span>
              <span v-if="d.username && d.password" class="info-sep"> / </span>
              <span v-if="d.password" class="pwd-wrap">
                <span class="info-mono">{{ visiblePwd(d.id, 'main') ? d.password : '••••••••' }}</span>
                <button class="pwd-eye-sm" @click="togglePwd(d.id, 'main')" v-html="icon(visiblePwd(d.id,'main')?'eye-off':'eye',13)" />
              </span>
            </span>
          </div>

          <!-- Notes -->
          <div v-if="d.notes" class="info-row">
            <span class="info-icon">📝</span>
            <span class="info-muted info-notes">{{ d.notes }}</span>
          </div>

          <!-- WiFi networks -->
          <template v-if="parsedWifi(d).length">
            <div class="wifi-section-title">
              <span v-html="icon('wifi',13)" /> شبكات WiFi
            </div>
            <div v-for="(w, i) in parsedWifi(d)" :key="i" class="wifi-entry">
              <span class="wifi-band-pill">{{ w.band }}</span>
              <span class="info-mono wifi-ssid-val">{{ w.ssid || '—' }}</span>
              <span v-if="w.password" class="pwd-wrap">
                <span class="info-mono info-muted">{{ visiblePwd(d.id, 'wifi'+i) ? w.password : '••••••' }}</span>
                <button class="pwd-eye-sm" @click="togglePwd(d.id,'wifi'+i)" v-html="icon(visiblePwd(d.id,'wifi'+i)?'eye-off':'eye',12)" />
              </span>
            </div>
          </template>

        </div>
      </div>
    </div>

    <!-- Add / Edit Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="modal-wrap in" @click.self="showModal=false">
        <div class="modal" style="max-width:520px">
          <header>
            <h3>{{ editId ? 'تعديل الجهاز' : 'جهاز جديد' }}</h3>
            <button class="icon-btn" @click="showModal=false" v-html="icon('close',22)" />
          </header>
          <div class="modal-body">
            <div class="form">

              <div class="edit-sec">معلومات أساسية</div>
              <div class="cols">
                <label>الاسم<input v-model="form.name" /></label>
                <label>الخط
                  <input v-model="form.line" list="line-options" placeholder="H / R / W …" autocomplete="off" />
                  <datalist id="line-options">
                    <option v-for="l in lineOptions" :key="l" :value="l" />
                  </datalist>
                </label>
              </div>
              <label>النوع
                <select v-model="form.type">
                  <option value="router">راوتر</option>
                  <option value="switch">سويتش</option>
                  <option value="ap">نقطة وصول</option>
                  <option value="other">أخرى</option>
                </select>
              </label>
              <div class="cols">
                <label>الماركة (Brand)
                  <input v-model="form.brand" list="brand-options" placeholder="partner / vtech …" autocomplete="off" />
                  <datalist id="brand-options">
                    <option v-for="b in brandOptions" :key="b" :value="b" />
                  </datalist>
                </label>
                <label>الموديل<input v-model="form.model" /></label>
              </div>
              <label>نوع السوفت (Firmware)<input v-model="form.firmware" placeholder="OpenWrt / DD-WRT …" dir="ltr" /></label>

              <div class="edit-sec">الشبكة</div>
              <div class="cols">
                <label>IP<input v-model="form.ip_address" placeholder="192.168.x.x" dir="ltr" /></label>
                <label>MAC<input v-model="form.mac_address" placeholder="AA:BB:CC:DD:EE:FF" dir="ltr" /></label>
              </div>
              <label>الموقع<input v-model="form.location" /></label>

              <template v-if="form.type !== 'switch'">
                <div class="edit-sec">بيانات الدخول</div>
                <div class="cols">
                  <label>اسم المستخدم<input v-model="form.username" dir="ltr" autocomplete="off" /></label>
                  <label>كلمة المرور
                    <div style="position:relative">
                      <input v-model="form.password" :type="showPwd?'text':'password'" dir="ltr" autocomplete="new-password" style="padding-left:34px" />
                      <button type="button" class="pwd-eye" @click="showPwd=!showPwd" v-html="icon(showPwd?'eye-off':'eye',15)" />
                    </div>
                  </label>
                </div>
              </template>

              <div class="edit-sec" style="display:flex;align-items:center;justify-content:space-between">
                <span>شبكات WiFi</span>
                <button type="button" class="btn sm" @click="addWifi" style="padding:2px 10px;font-size:12px">+ إضافة</button>
              </div>
              <div v-if="!form.wifi_networks.length" class="wifi-empty">لا توجد شبكات WiFi مضافة</div>
              <div v-for="(w, i) in form.wifi_networks" :key="i" class="wifi-row">
                <select v-model="w.band" class="wifi-band">
                  <option value="2.4G">2.4G</option>
                  <option value="5G">5G</option>
                  <option value="6G">6G</option>
                  <option value="guest">Guest</option>
                </select>
                <input v-model="w.ssid" placeholder="SSID" class="wifi-ssid" dir="ltr" />
                <div style="position:relative;flex:1">
                  <input v-model="w.password" :type="w.showPwd?'text':'password'" placeholder="كلمة المرور" dir="ltr" autocomplete="new-password" style="width:100%;padding-left:34px;box-sizing:border-box" />
                  <button type="button" class="pwd-eye" @click="w.showPwd=!w.showPwd" v-html="icon(w.showPwd?'eye-off':'eye',13)" />
                </div>
                <button type="button" class="icon-btn" @click="form.wifi_networks.splice(i,1)" v-html="icon('close',16)" style="color:var(--danger)" />
              </div>

              <div class="edit-sec">أخرى</div>
              <label>ملاحظات<textarea v-model="form.notes" rows="2" /></label>
              <label>الحالة
                <select v-model="form.status">
                  <option value="active">نشط</option>
                  <option value="inactive">معطّل</option>
                </select>
              </label>
            </div>
          </div>
          <footer>
            <button v-if="editId" class="btn danger-soft" @click="del" :disabled="saving">حذف</button>
            <div style="display:flex;gap:8px;margin-right:auto">
              <button class="btn" @click="showModal=false">إلغاء</button>
              <button class="btn primary" @click="save" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button>
            </div>
          </footer>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const loading  = ref(true)
const saving   = ref(false)
const tab      = ref('router')
const viewMode = ref('cards')
const rows     = ref([])
const showModal = ref(false)
const showPwd   = ref(false)
const editId    = ref(null)

// tracks which password fields are visible per device: { "deviceId_key": true }
const pwdVisible = ref({})
function visiblePwd(id, key) { return !!pwdVisible.value[`${id}_${key}`] }
function togglePwd(id, key)  { pwdVisible.value[`${id}_${key}`] = !visiblePwd(id, key) }

// ping state per device: null | 'pinging' | 'ok' | 'fail'
const pinging   = ref({})  // { deviceId: true } while running
const pingResult = ref({}) // { deviceId: 'ok'|'fail' }

function pingState(id) {
  const r = pingResult.value[id]
  if (!r) return ''
  return r === 'ok' ? 'ping-ok' : 'ping-fail'
}
function pingTitle(id) {
  if (pinging.value[id]) return 'جاري الاتصال…'
  const r = pingResult.value[id]
  if (r === 'ok')   return 'الجهاز يستجيب ✓'
  if (r === 'fail') return 'لا يوجد رد ✗'
  return 'اختبار الاتصال'
}

async function doPing(d) {
  if (!d.ip_address || pinging.value[d.id]) return
  pinging.value = { ...pinging.value, [d.id]: true }
  pingResult.value = { ...pingResult.value, [d.id]: null }
  try {
    const res = await api('/admin/network-devices/ping', {
      method: 'POST',
      data: { ip_address: d.ip_address },
    })
    pingResult.value = { ...pingResult.value, [d.id]: res.reachable ? 'ok' : 'fail' }
  } catch {
    pingResult.value = { ...pingResult.value, [d.id]: 'fail' }
  } finally {
    pinging.value = { ...pinging.value, [d.id]: false }
  }
}

// Filter state
const q            = ref('')
const NO_LINE      = '__none__' // filter value: devices with no line set
const filterLine   = ref('')
const filterBrand  = ref('')
const filterStatus = ref('')

const lineOptions  = computed(() => [...new Set(rows.value.map(d => d.line).filter(Boolean))].sort())
const brandOptions = computed(() => [...new Set(rows.value.map(d => d.brand).filter(Boolean))].sort())

const hasFilters = computed(() => q.value || filterLine.value || filterBrand.value || filterStatus.value)

function clearFilters() {
  q.value = ''; filterLine.value = ''; filterBrand.value = ''; filterStatus.value = ''
}

function applySearchFilters(list) {
  if (q.value) {
    const s = q.value.toLowerCase()
    list = list.filter(d =>
      (d.name       || '').toLowerCase().includes(s) ||
      (d.ip_address || '').toLowerCase().includes(s) ||
      (d.location   || '').toLowerCase().includes(s) ||
      (d.brand      || '').toLowerCase().includes(s) ||
      (d.model      || '').toLowerCase().includes(s) ||
      parsedWifi(d).some(w => (w.ssid || '').toLowerCase().includes(s))
    )
  }
  if (filterLine.value === NO_LINE) list = list.filter(d => !(d.line || '').trim())
  else if (filterLine.value)        list = list.filter(d => d.line === filterLine.value)
  if (filterBrand.value)  list = list.filter(d => d.brand  === filterBrand.value)
  if (filterStatus.value) list = list.filter(d => (d.status || 'active') === filterStatus.value)
  return list
}

const filteredRows = computed(() => {
  let list = rows.value
  if (tab.value) list = list.filter(d => d.type === tab.value)
  return applySearchFilters(list)
})

// Nested tree (shared by both views)
const orgTree = computed(() => {
  const all = applySearchFilters([...rows.value])
  const map = {}
  all.forEach(d => { map[d.id] = { ...d, _ch: [] } })
  const roots = []
  all.forEach(d => {
    if (d.parent_device_id && map[d.parent_device_id]) {
      map[d.parent_device_id]._ch.push(map[d.id])
    } else {
      roots.push(map[d.id])
    }
  })
  return roots
})

// Column browser state
const colSelected = ref([])
watch(orgTree, () => { colSelected.value = [] })

function findInTree(nodes, id) {
  for (const n of nodes) {
    if (n.id === id) return n
    const r = findInTree(n._ch, id)
    if (r) return r
  }
  return null
}

const visibleColumns = computed(() => {
  const cols = [orgTree.value]
  for (const selId of colSelected.value) {
    const node = findInTree(orgTree.value, selId)
    if (node && node._ch.length) cols.push(node._ch)
    else break
  }
  return cols
})

function colSelect(level, node) {
  colSelected.value = [...colSelected.value.slice(0, level)]
  if (node._ch.length) colSelected.value[level] = node.id
  else openEdit(node)
}

const EMPTY = {
  name:'', line:'', type:'router', brand:'', model:'', firmware:'',
  ip_address:'', mac_address:'', location:'',
  username:'', password:'', wifi_networks:[], notes:'', status:'active',
}
const form = ref({ ...EMPTY, wifi_networks: [] })

function parsedWifi(d) {
  if (!d.wifi_networks) return []
  try { return JSON.parse(d.wifi_networks) } catch { return [] }
}

function typeIcon(t) {
  if (t === 'switch') return 'server'
  if (t === 'ap')     return 'wifi'
  return 'router'
}
function typeClass(t) {
  if (t === 'switch') return 'ic-switch'
  if (t === 'ap')     return 'ic-ap'
  return 'ic-router'
}
function typeLabel(t) {
  if (t === 'switch') return { text: 'سويتش',      cls: 'badge-teal' }
  if (t === 'ap')     return { text: 'نقطة وصول',  cls: 'badge-indigo' }
  if (t === 'router') return { text: 'راوتر',       cls: 'badge-blue' }
  return                       { text: t,            cls: '' }
}

function addWifi() {
  form.value.wifi_networks.push({ band: '2.4G', ssid: '', password: '', showPwd: false })
}

async function load() {
  loading.value = true
  try {
    rows.value = (await api('/admin/network-devices')).rows || []
    pwdVisible.value = {}
  } catch (e) { fail(e) } finally { loading.value = false }
}

function openAdd() {
  editId.value  = null
  form.value    = { ...EMPTY, wifi_networks: [] }
  showPwd.value = false
  showModal.value = true
}

function openEdit(d) {
  editId.value = d.id
  form.value = {
    name:        d.name        || '',
    line:        d.line        || '',
    type:        d.type        || 'router',
    brand:       d.brand       || '',
    model:       d.model       || '',
    firmware:    d.firmware    || '',
    ip_address:  d.ip_address  || '',
    mac_address: d.mac_address || '',
    location:    d.location    || '',
    username:    d.username    || '',
    password:    d.password    || '',
    wifi_networks: parsedWifi(d).map(w => ({ ...w, showPwd: false })),
    notes:       d.notes       || '',
    status:      d.status      || 'active',
  }
  showPwd.value = false
  showModal.value = true
}

async function save() {
  if (!form.value.name.trim()) { toast('الاسم مطلوب'); return }
  saving.value = true
  const payload = {
    ...form.value,
    wifi_networks: form.value.wifi_networks.map(({ showPwd: _, ...w }) => w),
  }
  try {
    if (editId.value) {
      await api(`/admin/network-devices/${editId.value}`, { method: 'PUT', data: payload })
    } else {
      await api('/admin/network-devices', { method: 'POST', data: payload })
    }
    toast('تم الحفظ')
    showModal.value = false
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

async function del() {
  if (!confirm('هل تريد حذف هذا الجهاز؟')) return
  saving.value = true
  try {
    await api(`/admin/network-devices/${editId.value}`, { method: 'DELETE' })
    toast('تم الحذف')
    showModal.value = false
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.filter-bar  { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:12px }
.search-wrap { position:relative; flex:1 1 0; min-width:160px; display:flex; align-items:center }
.search-icon { position:absolute; right:9px; color:var(--muted); pointer-events:none; display:flex }
.search-input { width:100%; border:1px solid var(--line); border-radius:8px; padding:7px 32px 7px 30px; background:var(--surface); color:var(--ink); font-size:13px; outline:none; transition:border-color .15s; box-sizing:border-box }
.search-input:focus { border-color:var(--primary) }
.search-clear { position:absolute; left:8px; background:none; border:none; cursor:pointer; color:var(--muted); display:flex; padding:0 }
.filter-select { border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px; flex:0 0 auto; width:auto }
.filter-select.sm { min-width:90px }
.results-count { font-size:12px; color:var(--muted); margin-bottom:8px }
@media (max-width:600px) { .search-wrap { flex:1 1 100% } .filter-select { flex:1 1 calc(50% - 4px) } }

/* Cards grid */
.cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 12px;
}
@media (max-width: 600px) { .cards-grid { grid-template-columns: 1fr } }

.dev-card {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 12px;
  overflow: hidden;
  transition: box-shadow .15s, border-color .15s;
}
.dev-card:hover { border-color: var(--primary); box-shadow: 0 2px 12px #0001 }

/* Card header */
.card-hd {
  display: flex; align-items: flex-start; justify-content: space-between;
  padding: 12px 14px 10px;
  border-bottom: 1px solid var(--line);
  gap: 8px;
}
.card-hd-left { display: flex; align-items: center; gap: 10px; min-width: 0 }

.dev-icon {
  width: 40px; height: 40px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center; flex: none;
}
.ic-router { background: #2563eb18; color: #2563eb }
.ic-switch { background: #0d947318; color: #0d9473 }
.ic-ap     { background: #7c3aed18; color: #7c3aed }

.card-name {
  font-weight: 700; font-size: 14.5px;
  display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
}
.card-badges { display: flex; gap: 5px; margin-top: 4px; flex-wrap: wrap }

.line-badge {
  background: var(--primary-soft); color: var(--primary);
  font-size: 11px; font-weight: 700; padding: 1px 7px; border-radius: 20px;
  letter-spacing: .5px;
}

.edit-btn { color: var(--muted); flex: none }
.edit-btn:hover { color: var(--primary) }

.ping-btn { color: var(--muted); flex: none; transition: color .2s }
.ping-btn:hover:not(:disabled) { color: var(--primary) }
.ping-btn:disabled { opacity: .5; cursor: default }
.ping-btn.ping-ok   { color: var(--ok, #16a34a) }
.ping-btn.ping-fail { color: var(--danger, #dc2626) }
@keyframes spin { to { transform: rotate(360deg) } }
.ping-btn:disabled svg { animation: spin 1s linear infinite }

/* Card body */
.card-body { padding: 10px 14px 12px; display: flex; flex-direction: column; gap: 5px }

.info-row {
  display: flex; align-items: baseline; gap: 7px;
  font-size: 13px;
}
.info-icon { font-size: 13px; flex: none; width: 18px; text-align: center }
.info-val  { color: var(--ink) }
.info-muted { color: var(--muted) }
.info-mono { font-family: monospace; font-size: 12.5px; direction: ltr; display: inline }
.info-sep  { color: var(--line); margin: 0 2px }
.info-notes { white-space: pre-line; line-height: 1.4 }

.cred-row  { display: flex; align-items: center; gap: 4px; flex-wrap: wrap }
.pwd-wrap  { display: inline-flex; align-items: center; gap: 4px }
.pwd-eye-sm {
  background: none; border: none; cursor: pointer;
  color: var(--muted); padding: 0; display: flex; line-height: 1;
}
.pwd-eye-sm:hover { color: var(--primary) }

/* WiFi section */
.wifi-section-title {
  display: flex; align-items: center; gap: 5px;
  font-size: 11.5px; font-weight: 600; color: var(--muted);
  text-transform: uppercase; letter-spacing: .4px;
  border-top: 1px solid var(--line); padding-top: 8px; margin-top: 3px;
}
.wifi-entry {
  display: flex; align-items: center; gap: 7px; flex-wrap: wrap;
  padding-right: 6px; font-size: 13px;
}
.wifi-band-pill {
  background: #7c3aed18; color: #7c3aed;
  font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 20px;
  letter-spacing: .3px; flex: none;
}
.wifi-ssid-val { flex: 1; min-width: 0 }

/* Modal form */
.edit-sec {
  font-size: 12px; font-weight: 600; color: var(--muted);
  text-transform: uppercase; letter-spacing: .5px;
  border-top: 1px solid var(--line); padding-top: 10px; margin-top: 4px;
}
.wifi-empty { font-size: 13px; color: var(--muted); text-align: center; padding: 8px 0 }
.wifi-row {
  display: flex; align-items: center; gap: 6px; margin-top: 6px;
}
.wifi-band {
  flex: 0 0 72px;
  border: 1px solid var(--line); border-radius: 8px; padding: 7px 6px;
  background: var(--surface); color: var(--ink); font-size: 13px;
}
.wifi-ssid { flex: 1.2; min-width: 0 }
.pwd-eye {
  position: absolute; left: 8px; top: 50%; transform: translateY(-50%);
  background: none; border: none; cursor: pointer; color: var(--muted); display: flex; padding: 0;
}
footer { display: flex; align-items: center; padding: 12px 16px; border-top: 1px solid var(--line); gap: 8px }

/* Badge variants */
.badge-teal   { background: #0d947318; color: #0d9473 }
.badge-indigo { background: #7c3aed18; color: #7c3aed }
.badge-blue   { background: #2563eb18; color: #2563eb }

/* View toggle */
.view-toggle { display: flex; border: 1px solid var(--line); border-radius: 8px; overflow: hidden }
.view-toggle button { background: none; border: none; padding: 5px 9px; cursor: pointer; color: var(--muted); display: flex; align-items: center; transition: background .15s, color .15s }
.view-toggle button:hover { background: var(--surface); color: var(--ink) }
.view-toggle button.on { background: var(--primary); color: #fff }

/* Levels / column browser view */
.levels-view {
  display: flex;
  direction: rtl;
  overflow-x: auto;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--surface);
  min-height: 180px;
}
.level-col {
  min-width: 210px;
  flex: 0 0 210px;
  display: flex;
  flex-direction: column;
  border-left: 1px solid var(--line);
}
.level-col:last-child { border-left: none }
.level-col-hd {
  padding: 7px 12px;
  font-size: 11px; font-weight: 700; color: var(--muted);
  text-transform: uppercase; letter-spacing: .5px;
  border-bottom: 1px solid var(--line);
  background: rgba(0,0,0,.015);
  flex: none;
}
.level-node {
  display: flex; align-items: center; gap: 8px;
  padding: 8px 10px;
  cursor: pointer;
  transition: background .1s;
  border-bottom: 1px solid var(--line);
}
.level-node:last-child { border-bottom: none }
.level-node:hover { background: rgba(0,0,0,.03) }
.level-node.selected { background: color-mix(in srgb, var(--primary) 10%, transparent) }
.level-node-icon { width: 26px; height: 26px; border-radius: 7px; display: flex; align-items: center; justify-content: center; flex: none }
.level-node-info { flex: 1; min-width: 0; overflow: hidden }
.level-node-name { font-size: 13px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; align-items: center; gap: 5px }
.level-node-sub { display: flex; align-items: center; gap: 5px; margin-top: 2px }
.level-node-ip { font-family: monospace; font-size: 11px; color: var(--muted); flex: none }
.level-node-end { display: flex; align-items: center; gap: 2px; flex: none }
.lvl-action { opacity: 0; transition: opacity .15s }
.level-node:hover .lvl-action,
.level-node.selected .lvl-action { opacity: 1 }
.level-chev { color: var(--muted); display: flex; flex: none }
.level-node.selected .level-chev { color: var(--primary) }
</style>
