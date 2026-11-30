<template>
  <div class="page">
    <div class="page-hd">
      <h2>حسابات الحوالات</h2>
      <button class="btn primary sm" @click="openAdd">
        <span v-html="icon('plus', 16)" /> حساب جديد
      </button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد حسابات بعد</div>
    <div v-else class="pay-list">
      <div v-for="a in rows" :key="a.id" class="pay-card">
        <div class="pay-card-top">
          <div class="pay-card-title">
            <span class="pay-name">{{ a.name }}</span>
            <span v-if="a.holder_name" class="pay-holder">{{ a.holder_name }}</span>
          </div>
          <div class="pay-card-badges">
            <span v-if="a.account_type" class="badge blue">{{ a.account_type }}</span>
            <span class="badge" :class="a.active ? 'green' : 'red'">{{ a.active ? 'نشط' : 'موقوف' }}</span>
          </div>
        </div>
        <div class="pay-card-info">
          <div v-if="a.bank" class="pay-info-row">
            <span class="pay-info-label">البنك</span>
            <span class="pay-info-val">{{ a.bank }}</span>
          </div>
          <div v-if="a.account_number" class="pay-info-row">
            <span class="pay-info-label">رقم الحساب</span>
            <span class="pay-info-val" dir="ltr">{{ a.account_number }}</span>
          </div>
          <div v-if="a.type" class="pay-info-row">
            <span class="pay-info-label">وسيلة الدفع</span>
            <span class="pay-info-val">{{ TYPE_LABELS[a.type] || a.type }}</span>
          </div>
          <div v-if="a.notes" class="pay-info-row">
            <span class="pay-info-label">ملاحظات</span>
            <span class="pay-info-val">{{ a.notes }}</span>
          </div>
        </div>
        <div class="pay-card-actions">
          <button class="btn sm" @click="openEdit(a)">
            <span v-html="icon('edit', 13)" /> تعديل
          </button>
          <button class="btn sm danger" @click="del(a)">
            <span v-html="icon('trash', 13)" /> حذف
          </button>
        </div>
      </div>
    </div>

    <!-- Add / Edit Modal -->
    <Teleport to="body">
      <div v-if="showForm" class="modal-wrap in" @click.self="showForm = false">
        <div class="modal">
          <header>
            <h3>{{ editId ? 'تعديل الحساب' : 'حساب جديد' }}</h3>
            <button class="icon-btn" @click="showForm = false" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body">
            <div class="form">
              <label>الاسم <span class="req">*</span>
                <input v-model="form.name" required placeholder="اسم الحساب" />
              </label>
              <label>وسيلة الدفع
                <select v-model="form.type">
                  <option value="jawwal">جوال باي</option>
                  <option value="paltel">بالتيل</option>
                  <option value="bank">بنك</option>
                  <option value="cash">نقداً</option>
                  <option value="other">أخرى</option>
                </select>
              </label>
              <label>البنك
                <input v-model="form.bank" placeholder="مثال: البنك الإسلامي الفلسطيني" />
              </label>
              <label>نوع الحساب
                <select v-model="form.account_type">
                  <option value="">— اختر —</option>
                  <option value="جاري">جاري</option>
                  <option value="توفير">توفير</option>
                  <option value="تاجر">تاجر</option>
                </select>
              </label>
              <label>رقم الحساب
                <input v-model="form.account_number" inputmode="tel" dir="ltr" placeholder="IBAN أو رقم الحساب" />
              </label>
              <label>اسم صاحب الحساب
                <input v-model="form.holder_name" placeholder="الاسم كما في البنك" />
              </label>
              <label>ملاحظات
                <textarea v-model="form.notes" rows="2" placeholder="أي ملاحظات إضافية" />
              </label>
            </div>
          </div>
          <footer>
            <button class="btn" @click="showForm = false">إلغاء</button>
            <button class="btn primary" @click="save" :disabled="saving || !form.name">
              {{ saving ? 'جاري…' : 'حفظ' }}
            </button>
          </footer>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const loading = ref(true)
const saving  = ref(false)
const rows    = ref([])
const showForm = ref(false)
const editId   = ref(null)

const TYPE_LABELS = { jawwal: 'جوال باي', paltel: 'بالتيل', bank: 'بنك', cash: 'نقداً', other: 'أخرى' }

const emptyForm = () => ({ name: '', type: 'jawwal', account_number: '', holder_name: '', bank: '', account_type: '', notes: '' })
const form = ref(emptyForm())

function openAdd() {
  form.value = emptyForm()
  editId.value = null
  showForm.value = true
}

function openEdit(a) {
  form.value = {
    name:           a.name           || '',
    type:           a.type           || 'jawwal',
    account_number: a.account_number || '',
    holder_name:    a.holder_name    || '',
    bank:           a.bank           || '',
    account_type:   a.account_type   || '',
    notes:          a.notes          || '',
  }
  editId.value  = a.id
  showForm.value = true
}

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/pay-accounts')).rows || [] }
  catch (e) { fail(e) }
  finally { loading.value = false }
}

async function save() {
  if (!form.value.name) return
  saving.value = true
  try {
    if (editId.value) {
      await api(`/admin/pay-accounts/${editId.value}`, { method: 'PUT', data: form.value })
      toast('تم التعديل')
    } else {
      await api('/admin/pay-accounts', { method: 'POST', data: form.value })
      toast('تمت الإضافة')
    }
    showForm.value = false
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function del(a) {
  if (!confirm(`حذف الحساب "${a.name}"؟`)) return
  try {
    await api(`/admin/pay-accounts/${a.id}`, { method: 'DELETE' })
    toast('تم الحذف')
    load()
  } catch (e) { fail(e) }
}

onMounted(load)
</script>

<style scoped>
.pay-list { display:flex; flex-direction:column; gap:12px; max-width:640px }

.pay-card {
  background:var(--surface); border:1px solid var(--line); border-radius:12px;
  padding:14px 16px; display:flex; flex-direction:column; gap:10px;
}
.pay-card-top { display:flex; align-items:flex-start; justify-content:space-between; gap:8px }
.pay-card-title { display:flex; flex-direction:column; gap:3px }
.pay-name { font-weight:700; font-size:15px; color:var(--ink) }
.pay-holder { font-size:12px; color:var(--muted) }
.pay-card-badges { display:flex; gap:5px; flex-wrap:wrap; justify-content:flex-end }

.pay-card-info { display:flex; flex-direction:column; gap:5px }
.pay-info-row { display:flex; gap:8px; align-items:baseline; font-size:13px }
.pay-info-label { color:var(--muted); flex-shrink:0; min-width:90px; font-size:12px }
.pay-info-val { color:var(--ink) }

.pay-card-actions { display:flex; gap:8px; padding-top:4px; border-top:1px solid var(--line) }

.btn.danger { color:var(--danger,#dc2626); border-color:var(--danger,#dc2626) }
.btn.danger:hover { background:color-mix(in srgb,var(--danger,#dc2626) 8%,transparent) }

.req { color:var(--danger,#dc2626) }

/* form */
.form { display:flex; flex-direction:column; gap:12px }
.form label { display:flex; flex-direction:column; gap:5px; font-size:13px; font-weight:600; color:var(--muted) }
.form input, .form select, .form textarea {
  border:1px solid var(--line); border-radius:8px; padding:8px 10px;
  background:var(--bg,#fff); color:var(--ink); font-size:14px;
  outline:none; transition:border-color .15s; font-family:inherit;
}
.form input:focus, .form select:focus, .form textarea:focus { border-color:var(--primary) }
.form textarea { resize:vertical; min-height:60px }
</style>
