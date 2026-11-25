<template>
  <div class="page">
    <div class="page-hd">
      <h2>الأجهزة والراوترات</h2>
      <button class="btn primary sm" @click="openAdd"><span v-html="icon('plus',16)" /> جهاز</button>
    </div>

    <div class="filter-bar">
      <div class="tabs" style="margin:0">
        <button :class="{on:tab==='router'}" @click="tab='router';load()">راوترات</button>
        <button :class="{on:tab==='switch'}" @click="tab='switch';load()">سويتشات</button>
        <button :class="{on:tab==='ap'}"     @click="tab='ap';load()">نقاط وصول</button>
        <button :class="{on:tab===''}"        @click="tab='';load()">الكل</button>
      </div>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد أجهزة</div>
    <div v-else class="dev-list">
      <div v-for="d in rows" :key="d.id" class="dev-row clickable" @click="openEdit(d)">
        <div class="dev-icon" :class="typeClass(d.type)">
          <span v-html="icon(typeIcon(d.type), 18)" />
        </div>
        <div class="dev-info">
          <div class="dev-name">
            {{ d.name || d.ip_address || '—' }}
            <span v-if="d.line" class="line-badge">{{ d.line }}</span>
          </div>
          <div class="dev-sub">
            <template v-if="d.brand || d.model">
              <span>{{ [d.brand, d.model].filter(Boolean).join(' · ') }}</span>
              <span v-if="d.firmware"> / {{ d.firmware }}</span>
              <span v-if="d.ip_address"> · </span>
            </template>
            <span v-if="d.ip_address">{{ d.ip_address }}</span>
            <span v-if="d.ip_address && d.location"> · </span>
            <span v-if="d.location">{{ d.location }}</span>
            <template v-if="parsedWifi(d).length">
              <span> · </span>
              <span class="wifi-hint">📶 {{ parsedWifi(d).map(w=>w.band).join(' / ') }}</span>
            </template>
          </div>
        </div>
        <div class="dev-right">
          <span class="badge" :class="typeLabel(d.type).cls">{{ typeLabel(d.type).text }}</span>
          <span class="badge" :class="d.status==='active'?'green':'red'">{{ d.status==='active'?'نشط':'معطّل' }}</span>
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

              <!-- معلومات أساسية -->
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
                <label>الموديل (Model)<input v-model="form.model" /></label>
              </div>
              <label>نوع السوفت (Firmware)<input v-model="form.firmware" placeholder="OpenWrt / DD-WRT …" dir="ltr" /></label>

              <!-- شبكة -->
              <div class="edit-sec">الشبكة</div>
              <div class="cols">
                <label>IP<input v-model="form.ip_address" placeholder="192.168.x.x" dir="ltr" /></label>
                <label>MAC<input v-model="form.mac_address" placeholder="AA:BB:CC:DD:EE:FF" dir="ltr" /></label>
              </div>
              <label>الموقع<input v-model="form.location" /></label>

              <!-- بيانات الدخول -->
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

              <!-- شبكات WiFi -->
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
                <input v-model="w.ssid" placeholder="اسم الشبكة (SSID)" class="wifi-ssid" dir="ltr" />
                <div style="position:relative;flex:1">
                  <input v-model="w.password" :type="w.showPwd?'text':'password'" placeholder="كلمة المرور" dir="ltr" autocomplete="new-password" style="width:100%;padding-left:34px;box-sizing:border-box" />
                  <button type="button" class="pwd-eye" @click="w.showPwd=!w.showPwd" v-html="icon(w.showPwd?'eye-off':'eye',13)" />
                </div>
                <button type="button" class="icon-btn" @click="form.wifi_networks.splice(i,1)" v-html="icon('close',16)" style="color:var(--danger)" />
              </div>

              <!-- ملاحظات وحالة -->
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
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const loading = ref(true)
const saving  = ref(false)
const tab     = ref('router')
const rows    = ref([])
const showModal = ref(false)
const showPwd   = ref(false)
const editId    = ref(null)

const lineOptions  = computed(() => [...new Set(rows.value.map(d => d.line).filter(Boolean))].sort())
const brandOptions = computed(() => [...new Set(rows.value.map(d => d.brand).filter(Boolean))].sort())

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
    const params = {}
    if (tab.value) params.type = tab.value
    rows.value = (await api('/admin/network-devices', { params })).rows || []
  } catch (e) { fail(e) } finally { loading.value = false }
}

function openAdd() {
  editId.value = null
  form.value   = { ...EMPTY, wifi_networks: [] }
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
.filter-bar { margin-bottom: 12px }
.dev-list   { display: flex; flex-direction: column; gap: 6px }

.dev-row {
  display: flex; align-items: center; gap: 12px;
  background: var(--surface); border: 1px solid var(--line);
  border-radius: 10px; padding: 10px 14px;
  transition: border-color .15s;
}
.dev-row:hover { border-color: var(--primary) }

.dev-icon {
  width: 38px; height: 38px; border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  flex: none;
}
.ic-router { background: #2563eb18; color: #2563eb }
.ic-switch { background: #0d947318; color: #0d9473 }
.ic-ap     { background: #7c3aed18; color: #7c3aed }

.dev-info  { flex: 1; min-width: 0 }
.dev-name  { font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap }
.dev-sub   { font-size: 12px; color: var(--muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis }
.dev-right { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; flex: none }

.line-badge {
  background: var(--primary-soft); color: var(--primary);
  font-size: 11px; font-weight: 700; padding: 1px 7px; border-radius: 20px;
  letter-spacing: .5px;
}
.wifi-hint { color: var(--muted); font-size: 11.5px }

.badge-teal   { background: #0d947318; color: #0d9473 }
.badge-indigo { background: #7c3aed18; color: #7c3aed }
.badge-blue   { background: #2563eb18; color: #2563eb }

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
</style>
