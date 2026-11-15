<template>
  <div class="page">
    <div class="page-hd">
      <h2>الأجهزة والراوترات</h2>
      <button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> جهاز</button>
    </div>
    <div class="tabs">
      <button :class="{on:tab==='router'}" @click="tab='router';load()">راوترات</button>
      <button :class="{on:tab==='switch'}" @click="tab='switch';load()">سويتشات</button>
      <button :class="{on:tab===''}" @click="tab='';load()">الكل</button>
    </div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد أجهزة</div>
    <div v-else class="list">
      <div v-for="d in rows" :key="d.id" class="list-row">
        <div class="list-info"><b>{{ d.name || d.ip_address }}</b><small>{{ d.ip_address }} · {{ d.type }}</small></div>
        <span class="badge" :class="d.status==='active'?'green':'red'">{{ d.status==='active'?'نشط':'معطّل' }}</span>
      </div>
    </div>
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>جهاز جديد</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الاسم<input v-model="form.name" /></label>
            <label>IP<input v-model="form.ip_address" placeholder="192.168.x.x" /></label>
            <label>النوع
              <select v-model="form.type">
                <option value="router">راوتر</option>
                <option value="switch">سويتش</option>
                <option value="ap">نقطة وصول</option>
                <option value="other">أخرى</option>
              </select>
            </label>
          </div>
        </div>
        <footer><button class="btn primary" @click="add" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button></footer>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const saving = ref(false)
const tab = ref(''); const rows = ref([]); const showAdd = ref(false)
const form = ref({ name:'', ip_address:'', type:'router' })

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/network-devices', { params: { type: tab.value } })).rows || [] }
  catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/network-devices', { method:'POST', data: form.value }); toast('تمت الإضافة'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
