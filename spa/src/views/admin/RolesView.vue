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
            <template v-if="r.is_system"><span class="badge amber" style="font-size:10px;padding:1px 6px;margin-left:4px">نظام</span></template>
            {{ permCount(r.permissions) }} صلاحية من {{ ALL_PERMS.length }}
          </small>
        </div>
        <!-- permission chips preview -->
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
      <div class="modal" style="max-width:600px">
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

            <!-- Permissions matrix -->
            <div style="margin-top:16px">
              <div style="font-size:13px;font-weight:600;margin-bottom:10px;display:flex;justify-content:space-between;align-items:center">
                <span>الصلاحيات</span>
                <div style="display:flex;gap:8px">
                  <button class="btn sm ghost" @click="selectAll">تحديد الكل</button>
                  <button class="btn sm ghost" @click="clearAll">إلغاء الكل</button>
                </div>
              </div>

              <div class="perm-table-wrap">
                <table class="perm-table">
                  <thead>
                    <tr>
                      <th class="perm-module-col">الوحدة</th>
                      <th v-for="a in ACTIONS" :key="a.key" class="perm-action-col">
                        <div>{{ a.label }}</div>
                        <input type="checkbox" :checked="isColAll(a.key)" @change="toggleCol(a.key, $event.target.checked)" title="تحديد العمود" />
                      </th>
                      <th class="perm-action-col" style="color:var(--primary)">الكل</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="mod in MODULES" :key="mod.key" :class="{ 'row-active': isRowAny(mod.key) }">
                      <td class="perm-module-col">{{ mod.label }}</td>
                      <td v-for="a in ACTIONS" :key="a.key" class="perm-cell">
                        <input
                          type="checkbox"
                          :checked="hasPerm(mod.key, a.key)"
                          @change="togglePerm(mod.key, a.key, $event.target.checked)"
                        />
                      </td>
                      <td class="perm-cell">
                        <input type="checkbox" :checked="isRowAll(mod.key)" @change="toggleRow(mod.key, $event.target.checked)" />
                      </td>
                    </tr>
                  </tbody>
                </table>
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
  { key: 'attendance',   label: 'الحضور والغياب' },
  { key: 'tasks',        label: 'المهام' },
  { key: 'finance',      label: 'المالية والرواتب' },
  { key: 'subscribers',  label: 'مشتركو الهوتسبوت' },
  { key: 'accounts',     label: 'حسابات الشبكة' },
  { key: 'broadband',    label: 'البرودباند' },
  { key: 'devices',      label: 'الأجهزة والراوترات' },
  { key: 'cards',        label: 'بطاقات المزود' },
  { key: 'distributors', label: 'الموزعون' },
  { key: 'trade',        label: 'المبيعات والمشتريات' },
  { key: 'expenses',     label: 'المصروفات' },
  { key: 'inventory',    label: 'المخزون' },
  { key: 'employees',    label: 'الموظفون' },
  { key: 'leaves',       label: 'الإجازات' },
]

const ACTIONS = [
  { key: 'view',   label: 'عرض' },
  { key: 'add',    label: 'إضافة' },
  { key: 'edit',   label: 'تعديل' },
  { key: 'delete', label: 'حذف' },
]

const ALL_PERMS = MODULES.flatMap(m => ACTIONS.map(a => `${m.key}.${a.key}`))

const COLORS = [
  '#6366f1', '#3b82f6', '#0ea5e9', '#10b981',
  '#f59e0b', '#ef4444', '#ec4899', '#8b5cf6',
  '#64748b', '#1e293b',
]

const loading = ref(true)
const saving  = ref(false)
const rows    = ref([])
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

function hasPerm(mod, action) {
  return form.value.permissions.includes(`${mod}.${action}`)
}
function isRowAll(mod)  { return ACTIONS.every(a => hasPerm(mod, a.key)) }
function isRowAny(mod)  { return ACTIONS.some(a => hasPerm(mod, a.key)) }
function isColAll(action) { return MODULES.every(m => hasPerm(m.key, action)) }

function togglePerm(mod, action, on) {
  const key = `${mod}.${action}`
  if (on) { if (!form.value.permissions.includes(key)) form.value.permissions.push(key) }
  else    { form.value.permissions = form.value.permissions.filter(p => p !== key) }
}

function toggleRow(mod, on) {
  ACTIONS.forEach(a => togglePerm(mod, a.key, on))
}

function toggleCol(action, on) {
  MODULES.forEach(m => togglePerm(m.key, action, on))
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

.perm-table-wrap {
  overflow-x: auto; border-radius: 10px; border: 1px solid var(--border);
}
.perm-table {
  width: 100%; border-collapse: collapse; font-size: 13px;
}
.perm-table thead tr {
  background: var(--surface); border-bottom: 1px solid var(--border);
}
.perm-table th, .perm-table td {
  padding: 8px 10px; text-align: center; white-space: nowrap;
}
.perm-module-col {
  text-align: right !important; font-weight: 500; min-width: 130px;
  background: var(--surface); position: sticky; right: 0; z-index: 1;
}
.perm-action-col { min-width: 60px; font-size: 12px; color: var(--muted); }
.perm-cell input[type=checkbox] { width: 16px; height: 16px; cursor: pointer; accent-color: var(--primary); }
.perm-table thead th input[type=checkbox] { width: 14px; height: 14px; }
.row-active .perm-module-col { color: var(--primary); font-weight: 600; }
.perm-table tbody tr:hover { background: var(--surface); }
</style>
