<template>
  <div class="page">
    <div class="page-hd">
      <h2>قوالب الاختصار</h2>
      <button class="btn primary sm" @click="openAdd"><span v-html="icon('plus',16)" /> قالب جديد</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد قوالب</div>
    <div v-else class="list">
      <div v-for="t in rows" :key="t.id" class="list-row">
        <div class="list-info">
          <b>{{ t.name }}</b>
          <small>
            اسم المستخدم:
            <span v-if="t.u_prefix">«{{ t.u_prefix }}»+</span>
            <span>{{ charsLabel(t.u_chars) }}</span>
            <span v-if="t.u_length > 0"> ({{ t.u_length }} حرف)</span>
            <span v-if="t.u_suffix">+«{{ t.u_suffix }}»</span>
            &nbsp;·&nbsp; كلمة المرور:
            <span v-if="t.p_prefix">«{{ t.p_prefix }}»+</span>
            <span>{{ charsLabel(t.p_chars) }}</span>
            <span v-if="t.p_length > 0"> ({{ t.p_length }} حرف)</span>
            <span v-if="t.p_suffix">+«{{ t.p_suffix }}»</span>
          </small>
        </div>
        <div style="display:flex;gap:6px">
          <button class="icon-btn" @click="startEdit(t)" v-html="icon('edit',18)" />
          <button class="icon-btn danger" @click="del(t)" v-html="icon('trash',18)" />
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="modal-wrap in" @click.self="cancel">
      <div class="modal" style="max-width:480px">
        <header>
          <h3>{{ editing ? 'تعديل القالب' : 'قالب جديد' }}</h3>
          <button class="icon-btn" @click="cancel" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form">
            <label>اسم القالب
              <input v-model="form.name" placeholder="مثال: قالب Jawwal" />
            </label>

            <!-- Username rules -->
            <div class="tpl-section">
              <div class="tpl-section-title">اسم المستخدم</div>
              <div class="tpl-row">
                <label class="tpl-field">البادئة
                  <input v-model="form.u_prefix" placeholder="مثال: U-" />
                </label>
                <label class="tpl-field">النهاية
                  <input v-model="form.u_suffix" placeholder="مثال: @net" />
                </label>
              </div>
              <div class="tpl-row">
                <label class="tpl-field">نوع الأحرف
                  <select v-model="form.u_chars">
                    <option v-for="o in charOpts" :key="o.v" :value="o.v">{{ o.l }}</option>
                  </select>
                </label>
                <label class="tpl-field">الطول (0 = كامل)
                  <input v-model.number="form.u_length" type="number" min="0" max="100" />
                </label>
              </div>
            </div>

            <!-- Password rules -->
            <div class="tpl-section">
              <div class="tpl-section-title">كلمة المرور</div>
              <div class="tpl-row">
                <label class="tpl-field">البادئة
                  <input v-model="form.p_prefix" placeholder="" />
                </label>
                <label class="tpl-field">النهاية
                  <input v-model="form.p_suffix" placeholder="" />
                </label>
              </div>
              <div class="tpl-row">
                <label class="tpl-field">نوع الأحرف
                  <select v-model="form.p_chars">
                    <option v-for="o in charOpts" :key="o.v" :value="o.v">{{ o.l }}</option>
                  </select>
                </label>
                <label class="tpl-field">الطول (0 = كامل)
                  <input v-model.number="form.p_length" type="number" min="0" max="100" />
                </label>
              </div>
            </div>

            <!-- Preview -->
            <div class="tpl-preview">
              <div class="tpl-preview-title">معاينة</div>
              <div class="tpl-preview-row">
                <span class="tpl-lbl">اسم المستخدم:</span>
                <code>{{ previewUser }}</code>
              </div>
              <div class="tpl-preview-row">
                <span class="tpl-lbl">كلمة المرور:</span>
                <code>{{ previewPass }}</code>
              </div>
            </div>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="save" :disabled="saving">{{ saving ? 'جاري…' : 'حفظ' }}</button>
        </footer>
      </div>
    </div>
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
const rows    = ref([])
const showModal = ref(false)
const editing   = ref(null)

function sampleFor(chars, alt = false) {
  if (chars === 'digits') return alt ? '9876543210' : '1234567890'
  if (chars === 'lower')  return alt ? 'mnopqrstuv' : 'abcdefghij'
  if (chars === 'upper')  return alt ? 'MNOPQRSTUV' : 'ABCDEFGHIJ'
  if (chars === 'mixed')  return alt ? 'XYZ987uvw0' : 'abc123XYZ4'
  return alt ? 'pass9876XYZq' : 'user1234ABCx'
}

const charOpts = [
  { v: 'any',    l: 'الكل' },
  { v: 'digits', l: 'أرقام فقط' },
  { v: 'lower',  l: 'حروف صغيرة' },
  { v: 'upper',  l: 'حروف كبيرة' },
  { v: 'mixed',  l: 'أرقام وحروف' },
]

const CHARS_LABELS = { any: 'الكل', digits: 'أرقام', lower: 'صغيرة', upper: 'كبيرة', mixed: 'أرقام+حروف' }
function charsLabel(v) { return CHARS_LABELS[v] || v }

const emptyForm = () => ({
  name: '', u_prefix: '', u_suffix: '', u_length: 0, u_chars: 'any',
  p_prefix: '', p_suffix: '', p_length: 0, p_chars: 'any',
})
const form = ref(emptyForm())

function applyTpl(val, chars, length, prefix, suffix) {
  let f = val
  if (chars === 'digits') f = f.replace(/[^0-9]/g, '')
  else if (chars === 'lower') f = f.replace(/[^a-z]/g, '')
  else if (chars === 'upper') f = f.replace(/[^A-Z]/g, '')
  else if (chars === 'mixed') f = f.replace(/[^a-zA-Z0-9]/g, '')
  if (length > 0) f = f.slice(0, length)
  return prefix + f + suffix
}

const previewUser = computed(() =>
  applyTpl(sampleFor(form.value.u_chars, false), form.value.u_chars, form.value.u_length, form.value.u_prefix, form.value.u_suffix)
)
const previewPass = computed(() =>
  applyTpl(sampleFor(form.value.p_chars, true), form.value.p_chars, form.value.p_length, form.value.p_prefix, form.value.p_suffix)
)

function openAdd()    { form.value = emptyForm(); editing.value = null; showModal.value = true }
function startEdit(t) { editing.value = t; form.value = { name: t.name, u_prefix: t.u_prefix, u_suffix: t.u_suffix, u_length: t.u_length, u_chars: t.u_chars, p_prefix: t.p_prefix, p_suffix: t.p_suffix, p_length: t.p_length, p_chars: t.p_chars }; showModal.value = true }
function cancel()     { showModal.value = false; editing.value = null }

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/card-templates')).rows || [] }
  catch (e) { fail(e) }
  finally { loading.value = false }
}

async function save() {
  if (!form.value.name.trim()) return
  saving.value = true
  try {
    if (editing.value) await api(`/admin/card-templates/${editing.value.id}`, { method: 'PUT', data: form.value })
    else               await api('/admin/card-templates', { method: 'POST', data: form.value })
    toast('تم الحفظ'); cancel(); load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function del(t) {
  if (!confirm(`حذف القالب "${t.name}"؟`)) return
  try { await api(`/admin/card-templates/${t.id}`, { method: 'DELETE' }); toast('تم الحذف'); load() }
  catch (e) { fail(e) }
}

onMounted(load)
</script>

<style scoped>
.tpl-section { background: var(--surface); border-radius: 10px; padding: 12px 14px 8px; margin-top: 10px; }
.tpl-section-title { font-size: 12px; font-weight: 600; color: var(--primary); margin-bottom: 8px; }
.tpl-row { display: flex; gap: 10px; }
.tpl-field { flex: 1; }
.tpl-preview { background: var(--surface); border-radius: 10px; padding: 10px 14px; margin-top: 10px; }
.tpl-preview-title { font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 6px; }
.tpl-preview-row { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; }
.tpl-lbl { font-size: 12px; color: var(--muted); min-width: 90px; }
code { font-size: 13px; background: var(--bg); padding: 2px 8px; border-radius: 6px; direction: ltr; }
</style>
