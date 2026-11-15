<template>
  <div class="page">
    <div class="page-hd">
      <h2>الموظفون</h2>
      <button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> موظف جديد</button>
    </div>
    <div class="search-bar">
      <span v-html="icon('search',18)" /><input v-model="q" placeholder="بحث…" @input="load" />
    </div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا يوجد موظفون</div>
    <div v-else class="list">
      <div v-for="e in rows" :key="e.id" class="list-row clickable" @click="openDetail(e)">
        <div class="av av-def" style="background:var(--primary-soft);color:var(--primary)">{{ (e.name||'?')[0] }}</div>
        <div class="list-info">
          <b>{{ e.name }}</b>
          <small>{{ e.phone }} · {{ e.role_name || e.role }}</small>
        </div>
        <span class="badge" :class="e.active?'green':'red'">{{ e.active?'نشط':'موقوف' }}</span>
      </div>
    </div>
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>موظف جديد</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الاسم<input v-model="form.name" required /></label>
            <label>الجوال<input v-model="form.phone" inputmode="tel" required /></label>
            <label>كلمة السر<input v-model="form.password" type="password" minlength="6" required /></label>
            <label>الدور
              <select v-model="form.role_id">
                <option value="">— اختر —</option>
                <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
              </select>
            </label>
            <label>الراتب الأساسي (₪/أسبوع)<input v-model.number="form.base_salary" type="number" min="0" /></label>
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
import { useNavStore } from '../../stores/nav'

const emit = defineEmits(['navigate'])
const nav = useNavStore()
const { api } = useApi(); const loading = ref(true); const saving = ref(false)
const rows = ref([]); const roles = ref([]); const q = ref('')
const showAdd = ref(false); const form = ref({ name:'', phone:'', password:'', role_id:'', base_salary:0 })

function openDetail(e) {
  nav.empId = e.id
  emit('navigate', 'emp')
}

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/employees', { params: { q: q.value } })).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/employees', { method:'POST', data: form.value }); toast('تمت الإضافة'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(async () => {
  try { roles.value = (await api('/admin/roles')).rows || [] } catch {}
  load()
})
</script>
