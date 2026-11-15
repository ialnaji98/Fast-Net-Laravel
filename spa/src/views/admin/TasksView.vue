<template>
  <div class="page">
    <div class="page-hd">
      <h2>المهام</h2>
      <button class="btn primary sm" @click="showAdd = true">
        <span v-html="icon('plus',16)" /> مهمة جديدة
      </button>
    </div>

    <div class="tabs">
      <button :class="{ on: tab === 'open' }" @click="tab='open'">مفتوحة</button>
      <button :class="{ on: tab === 'done' }" @click="tab='done'">منجزة</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div v-if="!filtered.length" class="empty-state">لا توجد مهام</div>
      <div v-else class="list">
        <div v-for="t in filtered" :key="t.id" class="list-row task-card">
          <div class="list-info">
            <b>{{ t.title }}</b>
            <small>{{ t.name }} · {{ fDate(t.due_at) }}</small>
            <p v-if="t.body" class="task-body">{{ t.body }}</p>
          </div>
          <div style="display:flex;gap:6px">
            <button v-if="t.status==='open'" class="icon-btn" @click="done(t)" v-html="icon('check',18)" title="إنجاز" />
            <button class="icon-btn danger" @click="del(t)" v-html="icon('trash',18)" />
          </div>
        </div>
      </div>
    </template>

    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>مهمة جديدة</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>العنوان<input v-model="form.title" required /></label>
            <label>الموظف
              <select v-model="form.user_id">
                <option value="">— اختر —</option>
                <option v-for="e in emps" :key="e.id" :value="e.id">{{ e.name }}</option>
              </select>
            </label>
            <label>الموعد<input v-model="form.due_date" type="date" /></label>
            <label>التفاصيل<textarea v-model="form.body" rows="3" /></label>
          </div>
        </div>
        <footer><button class="btn primary" @click="add" :disabled="saving">{{ saving ? 'جاري…' : 'حفظ' }}</button></footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fDate } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const loading = ref(true)
const saving = ref(false)
const tab = ref('open')
const rows = ref([])
const emps = ref([])
const showAdd = ref(false)
const form = ref({ title: '', user_id: '', due_date: '', body: '' })

const filtered = computed(() => rows.value.filter(t => t.status === tab.value))

async function load() {
  loading.value = true
  try {
    const [t, e] = await Promise.all([api('/admin/tasks'), api('/admin/employees')])
    rows.value = t.rows || []; emps.value = e.rows || []
  } catch (e) { fail(e) }
  finally { loading.value = false }
}

async function add() {
  saving.value = true
  try {
    await api('/admin/tasks', { method: 'POST', data: { ...form.value, due_at: form.value.due_date ? new Date(form.value.due_date).getTime() : null } })
    toast('تمت إضافة المهمة'); showAdd.value = false; form.value = { title:'',user_id:'',due_date:'',body:'' }; load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function done(t) {
  try { await api(`/admin/tasks/${t.id}/close`, { method: 'POST' }); load() } catch (e) { fail(e) }
}

async function del(t) {
  if (!confirm('حذف المهمة؟')) return
  try { await api(`/admin/tasks/${t.id}`, { method: 'DELETE' }); load() } catch (e) { fail(e) }
}
onMounted(load)
</script>
