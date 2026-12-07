<template>
  <div class="page">
    <div class="page-hd">
      <h2>الموظفون</h2>
      <button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> موظف جديد</button>
    </div>
    <div class="filter-bar">
      <div class="search-wrap">
        <span class="search-icon" v-html="icon('search',15)" />
        <input v-model="q" class="search-input" placeholder="بحث بالاسم أو الجوال أو المسمى…" @input="load" />
        <button v-if="q" class="search-clear" @click="q='';load()" v-html="icon('close',13)" />
      </div>
      <select v-model="filterRole" @change="load" class="filter-select">
        <option value="">جميع الأدوار</option>
        <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
      </select>
      <select v-model="filterDept" @change="load" class="filter-select">
        <option value="">جميع الأقسام</option>
        <option v-for="d in depts" :key="d.id" :value="d.id">{{ d.name }}</option>
      </select>
      <select v-model="filterActive" @change="load" class="filter-select sm">
        <option value="">الكل</option>
        <option value="1">نشط</option>
        <option value="0">موقوف</option>
      </select>
      <button v-if="hasFilters" class="btn sm" @click="clearFilters">مسح الفلاتر</button>
    </div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا يوجد موظفون</div>
    <div v-else class="list">
      <div v-for="e in rows" :key="e.id" class="list-row clickable" @click="openDetail(e)">
        <img v-if="e.avatar" class="av" style="width:36px;height:36px;" :src="e.avatar" :alt="(e.name||'?')[0]" />
        <div v-else class="av av-def" style="width:36px;height:36px;background:var(--primary-soft);color:var(--primary)">{{ (e.name||'?')[0] }}</div>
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
            <label>دورة صرف الراتب
              <select v-model="form.pay_period">
                <option value="weekly">أسبوعي</option>
                <option value="monthly">شهري</option>
              </select>
            </label>
            <label>الراتب الأساسي (₪ / {{ form.pay_period === 'monthly' ? 'شهر' : 'أسبوع' }})<input v-model.number="form.base_salary" type="number" min="0" /></label>
          </div>
        </div>
        <footer><button class="btn primary" @click="add" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button></footer>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const router = useRouter()
const { api } = useApi()
const loading = ref(true); const saving = ref(false)
const rows = ref([]); const roles = ref([]); const depts = ref([])
const q = ref(''); const filterRole = ref(''); const filterDept = ref(''); const filterActive = ref('')
const showAdd = ref(false)
const form = ref({ name:'', phone:'', password:'', role_id:'', base_salary:0, pay_period:'weekly' })

const hasFilters = computed(() => q.value || filterRole.value || filterDept.value || filterActive.value)
function clearFilters() { q.value = ''; filterRole.value = ''; filterDept.value = ''; filterActive.value = ''; load() }

function openDetail(e) {
  router.push({ name: 'emp', params: { id: e.id } })
}

async function load() {
  loading.value = true
  const params = {}
  if (q.value)           params.q       = q.value
  if (filterRole.value)  params.role_id = filterRole.value
  if (filterDept.value)  params.dept_id = filterDept.value
  if (filterActive.value !== '') params.active = filterActive.value
  try { rows.value = (await api('/admin/employees', { params })).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/employees', { method:'POST', data: form.value }); toast('تمت الإضافة'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(async () => {
  try {
    const [r, d] = await Promise.all([api('/admin/roles'), api('/admin/departments')])
    roles.value = r.rows || []
    depts.value = d.rows || []
  } catch {}
  load()
})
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
@media (max-width:600px) { .search-wrap { flex:1 1 100% } .filter-select { flex:1 1 calc(50% - 4px) } }
</style>
