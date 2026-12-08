<template>
  <div class="page">
    <div class="page-hd">
      <h2>الأدوار والصلاحيات</h2>
      <button class="btn primary sm" @click="openAdd">
        <span v-html="icon('plus', 16)" /> دور جديد
      </button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد أدوار</div>
    <div v-else class="list">
      <div v-for="r in rows" :key="r.id" class="list-row">
        <div class="role-dot" :style="{ background: r.color || '#6366f1' }" />
        <div class="list-info">
          <b>{{ r.name }}</b>
          <small>
            <template v-if="r.is_system">
              <span class="badge amber" style="font-size:10px;padding:1px 6px;margin-left:4px">نظام</span>
            </template>
            {{ permCount(r.permissions) }} صلاحية من {{ ALL_PERMS.length }}
          </small>
        </div>
        <div class="perm-chips">
          <span v-for="mod in activeModules(r.permissions)" :key="mod.key" class="perm-chip" :title="mod.label">
            {{ mod.label }}
          </span>
        </div>
        <div style="display:flex;gap:6px">
          <button class="icon-btn" @click="startEdit(r)" v-html="icon('edit', 18)" />
          <button class="icon-btn danger" @click="del(r)" :disabled="!!r.is_system" v-html="icon('trash', 18)" />
        </div>
      </div>
    </div>

    <!-- ===== Add / Edit Modal ===== -->
    <div v-if="showModal" class="modal-wrap in" @click.self="cancel">
      <div class="modal" style="max-width:680px">
        <header>
          <h3>{{ editing ? 'تعديل الدور' : 'دور جديد' }}</h3>
          <button class="icon-btn" @click="cancel" v-html="icon('close', 22)" />
        </header>
        <div class="modal-body">
          <div class="form" style="margin-bottom:0">

            <!-- Name + color row -->
            <div style="display:flex;gap:12px;align-items:flex-end">
              <label style="flex:1">
                اسم الدور
                <input v-model="form.name" placeholder="مثال: مشرف الشبكة" />
              </label>
              <div>
                <div style="font-size:12px;color:var(--muted);margin-bottom:6px">اللون</div>
                <div class="color-palette">
                  <button
                    v-for="c in COLORS"
                    :key="c"
                    class="color-swatch"
                    :style="{ background: c, outline: form.color === c ? '2px solid var(--text)' : 'none' }"
                    @click="form.color = c"
                  />
                </div>
              </div>
            </div>

            <!-- Permissions -->
            <div style="margin-top:16px">
              <div class="perm-header">
                <span style="font-size:13px;font-weight:600">الصلاحيات</span>
                <div style="display:flex;gap:8px">
                  <button class="btn sm ghost" @click="selectAll">تحديد الكل</button>
                  <button class="btn sm ghost" @click="clearAll">إلغاء الكل</button>
                </div>
              </div>

              <div class="perm-cards">
                <div
                  v-for="mod in MODULES"
                  :key="mod.key"
                  class="perm-card"
                  :class="{ 'card-active': isRowAny(mod.key) }"
                >
                  <div class="perm-card-head">
                    <span class="perm-card-label">{{ mod.label }}</span>
                    <label class="perm-all-label" title="تحديد الكل">
                      <input
                        type="checkbox"
                        :checked="isRowAll(mod.key)"
                        :indeterminate="isRowAny(mod.key) && !isRowAll(mod.key)"
                        @change="toggleRow(mod.key, $event.target.checked)"
                      />
                    </label>
                  </div>
                  <div class="perm-card-perms">
                    <label v-for="p in mod.perms" :key="p.key" class="perm-label">
                      <input
                        type="checkbox"
                        :checked="hasPerm(mod.key, p.key)"
                        @change="togglePerm(mod.key, p.key, $event.target.checked)"
                      />
                      <span>{{ p.label }}</span>
                    </label>
                  </div>
                </div>
              </div>
            </div>

          </div>
        </div>
        <footer>
          <button class="btn" @click="cancel">إلغاء</button>
          <button class="btn primary" @click="save" :disabled="saving">{{ saving ? 'جاري…' : 'حفظ' }}</button>
        </footer>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()

const MODULES = [
  { key: 'attendance',   label: 'الحضور والغياب',      perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'tasks',        label: 'المهام',               perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'finance',      label: 'المالية',              perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة قيد' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'funds',        label: 'الصناديق',             perms: [
    { key: 'view',   label: 'عرض الصناديق' },
    { key: 'add',    label: 'إضافة قيد' },
    { key: 'delete', label: 'حذف قيد' },
  ]},
  { key: 'salaries',     label: 'الرواتب',              perms: [
    { key: 'view',   label: 'عرض الرواتب' },
    { key: 'pay',    label: 'صرف الراتب' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'subscribers',  label: 'مشتركو الهوتسبوت',    perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'accounts',     label: 'حسابات الشبكة',        perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'broadband',    label: 'البرودباند',           perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'devices',      label: 'الأجهزة والراوترات',   perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'cards',        label: 'بطاقات المزود',        perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'شراء مخزون' },
    { key: 'sell',   label: 'بيع بطاقات' },
    { key: 'edit',   label: 'تعديل التصنيفات' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'distributors', label: 'الموزعون',             perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة / قيود' },
    { key: 'pay',    label: 'صرف مبلغ لموزع' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'expenses',     label: 'المصروفات',            perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'inventory',    label: 'المخزون',              perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة / استلام' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'employees',    label: 'الموظفون',             perms: [
    { key: 'view',   label: 'عرض' },
    { key: 'add',    label: 'إضافة' },
    { key: 'edit',   label: 'تعديل' },
    { key: 'delete', label: 'حذف' },
  ]},
  { key: 'leaves',       label: 'الإجازات',             perms: [
    { key: 'view',    label: 'عرض' },
    { key: 'add',     label: 'إضافة' },
    { key: 'approve', label: 'اعتماد الإجازة' },
    { key: 'delete',  label: 'حذف' },
  ]},
]

const ALL_PERMS = MODULES.flatMap(m => m.perms.map(p => `${m.key}.${p.key}`))

const COLORS = [
  '#6366f1', '#3b82f6', '#0ea5e9', '#10b981',
  '#f59e0b', '#ef4444', '#ec4899', '#8b5cf6',
  '#64748b', '#1e293b',
]

const loading   = ref(true)
const saving    = ref(false)
const rows      = ref([])
const showModal = ref(false)
const editing   = ref(null)

const emptyForm = () => ({ name: '', color: COLORS[0], permissions: [] })
const form = ref(emptyForm())

// ── Helpers ──────────────────────────────────────────────────────
function permCount(perms) { return Array.isArray(perms) ? perms.length : 0 }

function activeModules(perms) {
  if (!Array.isArray(perms) || !perms.length) return []
  return MODULES.filter(m => perms.some(p => p.startsWith(m.key + '.')))
}

function modPerms(modKey) {
  return MODULES.find(m => m.key === modKey)?.perms ?? []
}

function hasPerm(mod, action) {
  return form.value.permissions.includes(`${mod}.${action}`)
}
function isRowAll(mod)  { return modPerms(mod).every(p => hasPerm(mod, p.key)) }
function isRowAny(mod)  { return modPerms(mod).some(p => hasPerm(mod, p.key)) }

function togglePerm(mod, action, on) {
  const key = `${mod}.${action}`
  if (on) { if (!form.value.permissions.includes(key)) form.value.permissions.push(key) }
  else    { form.value.permissions = form.value.permissions.filter(p => p !== key) }
}

function toggleRow(mod, on) {
  modPerms(mod).forEach(p => togglePerm(mod, p.key, on))
}

function selectAll() { form.value.permissions = [...ALL_PERMS] }
function clearAll()  { form.value.permissions = [] }

// ── CRUD ─────────────────────────────────────────────────────────
function openAdd() {
  editing.value = null
  form.value = emptyForm()
  showModal.value = true
}

function startEdit(r) {
  editing.value = r
  form.value = {
    name:        r.name,
    color:       r.color || COLORS[0],
    permissions: Array.isArray(r.permissions) ? [...r.permissions] : [],
  }
  showModal.value = true
}

function cancel() { showModal.value = false; editing.value = null }

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/roles')).rows || [] }
  catch (e) { fail(e) }
  finally { loading.value = false }
}

async function save() {
  if (!form.value.name.trim()) return
  saving.value = true
  try {
    if (editing.value)
      await api(`/admin/roles/${editing.value.id}`, { method: 'PUT', data: form.value })
    else
      await api('/admin/roles', { method: 'POST', data: form.value })
    toast('تم الحفظ'); cancel(); load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function del(r) {
  if (r.is_system) return
  if (!confirm(`حذف الدور "${r.name}"؟`)) return
  try { await api(`/admin/roles/${r.id}`, { method: 'DELETE' }); toast('تم الحذف'); load() }
  catch (e) { fail(e) }
}

onMounted(load)
</script>

<style scoped>
.role-dot {
  width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; margin-left: 2px;
}
.perm-chips {
  display: flex; flex-wrap: wrap; gap: 4px; flex: 1; justify-content: flex-end; padding: 0 8px;
}
.perm-chip {
  font-size: 10px; padding: 2px 7px; border-radius: 20px;
  background: var(--surface); color: var(--muted); border: 1px solid var(--border);
}
.color-palette {
  display: flex; gap: 6px; flex-wrap: wrap; max-width: 160px;
}
.color-swatch {
  width: 22px; height: 22px; border-radius: 50%; border: none; cursor: pointer;
  outline-offset: 2px; transition: transform .15s;
}
.color-swatch:hover { transform: scale(1.2); }

/* ── Permission cards layout ── */
.perm-header {
  display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;
}

.perm-cards {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 10px;
}

.perm-card {
  border: 1px solid var(--border);
  border-radius: 10px;
  overflow: hidden;
  transition: border-color .15s;
}
.perm-card.card-active {
  border-color: var(--primary);
}

.perm-card-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 7px 10px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
}
.perm-card.card-active .perm-card-head {
  background: color-mix(in srgb, var(--primary) 10%, transparent);
}

.perm-card-label {
  font-size: 12px;
  font-weight: 600;
  color: var(--text);
}
.perm-card.card-active .perm-card-label {
  color: var(--primary);
}

.perm-all-label {
  display: flex;
  align-items: center;
  cursor: pointer;
}
.perm-all-label input[type=checkbox] {
  width: 15px; height: 15px; cursor: pointer; accent-color: var(--primary);
}

.perm-card-perms {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 8px 10px;
}

.perm-label {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 12px;
  color: var(--text);
  cursor: pointer;
  padding: 3px 0;
  border-radius: 5px;
  transition: background .1s;
}
.perm-label:hover {
  background: var(--surface);
}
.perm-label input[type=checkbox] {
  width: 14px; height: 14px; cursor: pointer; accent-color: var(--primary); flex-shrink: 0;
}
</style>
