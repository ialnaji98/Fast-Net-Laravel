<template>
  <div class="page">
    <div class="page-hd">
      <h2>المشتركون</h2>
      <button class="btn primary sm" @click="openAdd">
        <span v-html="icon('plus',16)" /> مشترك جديد
      </button>
    </div>

    <div class="search-bar">
      <span v-html="icon('search',18)" />
      <input v-model="q" placeholder="بحث بالاسم أو الجوال أو العنوان…" @input="load" />
    </div>

    <div class="tabs">
      <button :class="{on:tab==='active'}"  @click="tab='active';load()">نشطون</button>
      <button :class="{on:tab==='expired'}" @click="tab='expired';load()">موقوفون</button>
      <button :class="{on:tab==='all'}"     @click="tab='all';load()">الكل</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div v-if="!rows.length" class="empty-state">لا توجد نتائج</div>
      <div v-else class="list">
        <div v-for="s in rows" :key="s.id" class="list-row clickable" @click="open(s)">
          <div class="list-info">
            <b>{{ s.name }}</b>
            <small>{{ [s.phone, s.address, s.device_type].filter(Boolean).join(' · ') }}</small>
          </div>
          <span class="badge" :class="s.active?'green':'red'">{{ s.active?'نشط':'موقوف' }}</span>
        </div>
      </div>
    </template>

    <!-- Add modal -->
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal" style="max-width:420px">
        <header>
          <h3>مشترك جديد</h3>
          <button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form cols">
            <label>الاسم<input v-model="form.name" required /></label>
            <label>الجوال<input v-model="form.phone" inputmode="tel" /></label>
            <label class="span2">العنوان<input v-model="form.address" /></label>
            <label>نوع الجهاز (AP)<input v-model="form.device_type" /></label>
            <label>عنوان IP<input v-model="form.ip_address" dir="ltr" /></label>
            <label class="span2">الجهاز المغذي
              <select v-model="form.network_device_id">
                <option :value="null">— بدون —</option>
                <option v-for="d in networkDevices" :key="d.id" :value="d.id">{{ d.name }}</option>
              </select>
            </label>
            <label>اسم مستخدم الراوتر<input v-model="form.router_username" dir="ltr" /></label>
            <label>كلمة مرور الراوتر<input v-model="form.router_password" dir="ltr" /></label>
            <label>اسم شبكة الواي فاي (SSID)<input v-model="form.wifi_ssid" dir="ltr" /></label>
            <label>كلمة مرور الواي فاي<input v-model="form.wifi_password" dir="ltr" /></label>
            <label class="span2">ملاحظات<textarea v-model="form.notes" rows="2" /></label>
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
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useNavStore } from '../../stores/nav'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const emit = defineEmits(['navigate'])
const { api } = useApi()
const nav = useNavStore()
const loading = ref(true); const saving = ref(false)
const tab = ref('active'); const q = ref(''); const rows = ref([])
const showAdd = ref(false)
const networkDevices = ref([])
const emptyForm = () => ({ name:'', phone:'', address:'', device_type:'', ip_address:'', network_device_id:null, router_username:'', router_password:'', wifi_ssid:'', wifi_password:'', notes:'' })
const form = ref(emptyForm())

function open(s) {
  nav.subId = s.id
  emit('navigate', 'asub')
}

async function openAdd() {
  form.value = emptyForm()
  showAdd.value = true
  if (!networkDevices.value.length) {
    try {
      const r = await api('/admin/network-devices')
      networkDevices.value = r.rows || r.devices || r || []
    } catch {}
  }
}

async function load() {
  loading.value = true
  try {
    rows.value = (await api('/admin/subscribers', { params: { status: tab.value === 'all' ? undefined : tab.value, q: q.value || undefined } })).rows || []
  } catch (e) { fail(e) } finally { loading.value = false }
}

async function add() {
  if (!form.value.name.trim()) return
  saving.value = true
  try {
    const r = await api('/admin/subscribers', { method:'POST', data: form.value })
    toast('تم الإضافة')
    showAdd.value = false
    form.value = emptyForm()
    nav.subId = r.id
    emit('navigate', 'asub')
  } catch (e) { fail(e) } finally { saving.value = false }
}

onMounted(load)
</script>
