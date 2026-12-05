<template>
  <div class="page">

    <!-- ===== Header ===== -->
    <div class="page-hd">
      <h2>بطاقات المزود (ISP)</h2>
      <div class="page-hd-actions">
        <button class="btn sm" @click="doExport" :disabled="exporting">
          <span v-html="icon('download', 15)" /> {{ exporting ? '…' : 'تصدير' }}
        </button>
        <button class="btn sm" @click="showBatchesModal = true">
          <span v-html="icon('inbox', 15)" /> الدفعات ({{ batches.length }})
        </button>
        <button class="btn primary sm" @click="showImport = true">
          <span v-html="icon('upload', 15)" /> استيراد Excel
        </button>
        <button class="btn primary sm" @click="openAdd">
          <span v-html="icon('plus', 15)" /> إضافة
        </button>
      </div>
    </div>

    <!-- ===== Filter bar ===== -->
    <div class="filter-bar">
      <div class="tabs">
        <button :class="{ on: status === 'available' }" @click="setStatus('available')">متاحة ({{ stats.available }})</button>
        <button :class="{ on: status === 'used' }"      @click="setStatus('used')">مستخدمة ({{ stats.used }})</button>
        <button :class="{ on: status === 'blocked' }"   @click="setStatus('blocked')">محظورة ({{ stats.blocked }})</button>
        <button :class="{ on: status === '' }"          @click="setStatus('')">الكل ({{ stats.total }})</button>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <select v-model="catFilter" @change="batchFilter='';page=1;load()" class="filter-sel">
          <option value="">كل الأنواع</option>
          <option v-for="c in cats" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <select v-model="batchFilter" @change="catFilter='';page=1;load()" class="filter-sel">
          <option value="">كل الدفعات</option>
          <option v-for="b in batches" :key="b.id" :value="b.id">{{ b.file_name }}</option>
        </select>
        <select v-model="destFilter" @change="page=1;load()" class="filter-sel">
          <option value="">كل الوجهات</option>
          <option value="store">متجر</option>
          <option value="distributors">موزعين</option>
        </select>
      </div>
    </div>

    <!-- ===== Search ===== -->
    <div class="search-bar">
      <span v-html="icon('search', 18)" />
      <input v-model="q" placeholder="بحث بالمستخدم أو الاسم المختصر…" @input="debouncedLoad" />
      <button v-if="q" class="icon-btn sm" @click="q='';load()" v-html="icon('close', 16)" />
    </div>

    <!-- ===== List ===== -->
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد بطاقات</div>
    <div v-else class="list">
      <div v-for="c in rows" :key="c.id" class="list-row">
        <div class="list-info">
          <b>{{ c.alias || c.username }}</b>
          <small>
            {{ c.alias_password || c.password }}
            <template v-if="c.category_name"> · {{ c.category_name }}</template>
          </small>
        </div>
        <span class="badge" :class="statusClass(c.status)">{{ statusLabel(c.status) }}</span>
        <div class="row-actions">
          <button class="icon-btn sm" @click.stop="startEdit(c)" v-html="icon('edit', 15)" />
          <button class="icon-btn sm danger" @click.stop="toDelete = c" v-html="icon('trash', 15)" />
        </div>
      </div>
    </div>

    <!-- ===== Pagination ===== -->
    <div v-if="lastPage > 1 || total > perPage" class="pag-bar">
      <span class="pag-info">{{ total }} بطاقة</span>
      <div class="pag-pages">
        <button class="pag-btn" :disabled="page <= 1" @click="goPage(page - 1)" v-html="icon('arrow-right', 14)" />
        <template v-for="p in pageNumbers" :key="p">
          <span v-if="p === '…'" class="pag-ellipsis">…</span>
          <button v-else class="pag-btn" :class="{ active: p === page }" @click="goPage(p)">{{ p }}</button>
        </template>
        <button class="pag-btn" :disabled="page >= lastPage" @click="goPage(page + 1)" v-html="icon('arrow-left', 14)" />
      </div>
      <div class="pag-size">
        عرض
        <select v-model.number="perPage" @change="changePerPage">
          <option :value="25">25</option>
          <option :value="50">50</option>
          <option :value="100">100</option>
          <option :value="200">200</option>
        </select>
      </div>
    </div>

    <!-- ===== Import Modal ===== -->
    <Teleport to="body">
      <div v-if="showImport" class="modal-wrap in" @click.self="closeImport">
        <div class="modal wide">
          <header>
            <h3>استيراد البطاقات من Excel / CSV</h3>
            <button class="icon-btn" @click="closeImport" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body">
            <div class="import-hint">
              <span v-html="icon('info', 16)" />
              <div>
                العمود الأول = اسم المستخدم، العمود الثاني = كلمة المرور.
                صف أول بعنوان <code>username</code> يُتخطى تلقائياً.
                الصيغ المدعومة: <b>xlsx, xls, csv</b>
              </div>
            </div>
            <div class="form">
              <label>
                اختر الملف
                <input type="file" ref="fileInput" accept=".xlsx,.xls,.csv" @change="onFileSelect" style="padding:10px 0" />
              </label>
              <label>
                اسم الدفعة (اختياري)
                <input v-model="importForm.batch_name" placeholder="يُستخدم اسم الملف تلقائياً" />
              </label>
              <div class="cols">
                <label>
                  النوع
                  <select v-model="importForm.category_id">
                    <option value="">— اختياري —</option>
                    <option v-for="c in cats" :key="c.id" :value="c.id">{{ c.name }}</option>
                  </select>
                </label>
                <label>
                  قالب الاختصار
                  <select v-model="importForm.template_id">
                    <option value="">— بدون قالب —</option>
                    <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }}</option>
                  </select>
                </label>
              </div>
              <label>
                وجهة الدفعة
                <select v-model="importForm.destination">
                  <option value="">— غير محدد —</option>
                  <option value="jawwal_store">متجر جوال باي</option>
                  <option value="palpay_store">متجر بال باي</option>
                  <option value="distributors">الموزعون</option>
                </select>
              </label>
            </div>
            <div v-if="importFile" class="file-ready">
              <span v-html="icon('check', 16)" />
              <b>{{ importFile.name }}</b>
              <span class="muted" style="margin-right:auto">{{ fFileSize(importFile.size) }}</span>
            </div>
            <div v-if="importResult" class="import-result" :class="importResult.error ? 'error' : 'success'">
              <span v-html="icon(importResult.error ? 'info' : 'check', 16)" />
              <span v-if="importResult.error">{{ importResult.error }}</span>
              <span v-else>
                تم استيراد <b>{{ importResult.imported }}</b> بطاقة في دفعة «{{ importResult.batch_name }}»
                <template v-if="importResult.skipped > 0"> · تخطي <b>{{ importResult.skipped }}</b> مكرر</template>
              </span>
            </div>
          </div>
          <footer>
            <button class="btn" @click="closeImport">إغلاق</button>
            <button class="btn primary" @click="doImport" :disabled="!importFile || importing">
              <span v-if="importing"><span v-html="icon('refresh', 15)" /> جاري الاستيراد…</span>
              <span v-else><span v-html="icon('upload', 15)" /> استيراد الآن</span>
            </button>
          </footer>
        </div>
      </div>
    </Teleport>

    <!-- ===== Batches Modal ===== -->
    <Teleport to="body">
      <div v-if="showBatchesModal" class="modal-wrap in" @click.self="showBatchesModal = false">
        <div class="modal wide">
          <header>
            <h3>الدفعات المستوردة</h3>
            <button class="icon-btn" @click="showBatchesModal = false" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body">
            <div v-if="!batches.length" class="empty-state">لا توجد دفعات</div>
            <div v-else class="list">
              <div v-for="b in batches" :key="b.id" class="list-row">
                <div class="list-info">
                  <b>{{ b.file_name }}</b>
                  <small>
                    {{ b.card_count }} بطاقة
                    <template v-if="b.category_name"> · {{ b.category_name }}</template>
                    <template v-if="b.importer_name"> · {{ b.importer_name }}</template>
                  </small>
                </div>
                <span v-if="b.destination" class="badge" :class="destClass(b.destination)">
                  {{ destLabel(b.destination) }}
                </span>
                <div style="display:flex;gap:6px;align-items:center">
                  <select
                    class="filter-sel"
                    style="min-width:130px"
                    @change="applyTplToBatch(b.id, $event.target.value); $event.target.value=''"
                    title="تطبيق قالب على الدفعة"
                  >
                    <option value="">تطبيق قالب…</option>
                    <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }}</option>
                  </select>
                  <button class="icon-btn" @click="filterByBatch(b)" title="عرض بطاقات الدفعة" v-html="icon('search', 16)" />
                  <button class="icon-btn danger" @click="deleteBatch(b)" v-html="icon('trash', 16)" />
                </div>
              </div>
            </div>
          </div>
          <footer>
            <button class="btn" @click="showBatchesModal = false">إغلاق</button>
          </footer>
        </div>
      </div>
    </Teleport>

    <!-- ===== Add / Edit Modal ===== -->
    <Teleport to="body">
      <div v-if="showAdd || editing" class="modal-wrap in" @click.self="cancelEdit">
        <div class="modal">
          <header>
            <h3>{{ editing ? 'تعديل بطاقة' : 'إضافة بطاقة' }}</h3>
            <button class="icon-btn" @click="cancelEdit" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body">
            <div class="form">
              <label>النوع
                <select v-model="form.category_id">
                  <option value="">— اختر —</option>
                  <option v-for="c in cats" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </label>
              <div class="cols">
                <label>اسم المستخدم
                  <input v-model="form.username" :readonly="!!editing" :style="editing?'opacity:.6':''" placeholder="مطلوب" />
                </label>
                <label>كلمة المرور
                  <input v-model="form.password" placeholder="اختياري" />
                </label>
              </div>
              <div class="cols">
                <label>الاسم المختصر
                  <input v-model="form.alias" placeholder="اختياري" />
                </label>
                <label>كلمة مرور مختصرة
                  <input v-model="form.alias_password" placeholder="اختياري" />
                </label>
              </div>
              <label v-if="editing">الحالة
                <select v-model="form.status">
                  <option value="available">متاحة</option>
                  <option value="used">مستخدمة</option>
                  <option value="blocked">محظورة</option>
                </select>
              </label>
              <label>ملاحظة
                <input v-model="form.note" placeholder="اختياري" />
              </label>
            </div>
          </div>
          <footer>
            <button class="btn" @click="cancelEdit">إلغاء</button>
            <button class="btn primary" @click="saveCard" :disabled="saving">{{ saving ? 'جاري…' : 'حفظ' }}</button>
          </footer>
        </div>
      </div>
    </Teleport>

    <!-- ===== Delete Confirmation ===== -->
    <Teleport to="body">
      <div v-if="toDelete" class="modal-wrap in" @click.self="toDelete = null">
        <div class="modal" style="max-width:380px">
          <header>
            <h3>تأكيد الحذف</h3>
            <button class="icon-btn" @click="toDelete = null" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body">
            <p style="margin:8px 0">هل تريد حذف البطاقة <b>{{ toDelete.alias || toDelete.username }}</b>؟</p>
          </div>
          <footer>
            <button class="btn" @click="toDelete = null">إلغاء</button>
            <button class="btn danger" @click="doDelete" :disabled="deleting">{{ deleting ? 'جاري…' : 'حذف' }}</button>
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

const { api, http } = useApi()

const loading  = ref(true)
const rows     = ref([])
const cats     = ref([])
const batches  = ref([])
const templates = ref([])
const stats    = ref({ total: 0, available: 0, used: 0, blocked: 0 })

const status      = ref('available')
const catFilter   = ref('')
const batchFilter = ref('')
const destFilter  = ref('')
const q           = ref('')

const page     = ref(1)
const perPage  = ref(50)
const total    = ref(0)
const lastPage = ref(1)

const pageNumbers = computed(() => {
  const lp = lastPage.value, cp = page.value
  if (lp <= 7) return Array.from({ length: lp }, (_, i) => i + 1)
  const set = new Set([1, lp])
  for (let i = Math.max(2, cp - 2); i <= Math.min(lp - 1, cp + 2); i++) set.add(i)
  const sorted = [...set].sort((a, b) => a - b)
  const result = []
  for (let i = 0; i < sorted.length; i++) {
    if (i > 0 && sorted[i] - sorted[i - 1] > 1) result.push('…')
    result.push(sorted[i])
  }
  return result
})

const showImport   = ref(false)
const importFile   = ref(null)
const fileInput    = ref(null)
const importing    = ref(false)
const importResult = ref(null)
const importForm   = ref({ batch_name: '', category_id: '', template_id: '', destination: '' })

const showBatchesModal = ref(false)

const showAdd  = ref(false)
const editing  = ref(null)
const saving   = ref(false)
const form     = ref(emptyForm())

const toDelete = ref(null)
const deleting = ref(false)

const exporting = ref(false)

function emptyForm() {
  return { category_id: '', username: '', password: '', alias: '', alias_password: '', status: 'available', note: '' }
}

function statusClass(s) {
  return s === 'available' ? 'green' : s === 'used' ? 'red' : s === 'blocked' ? 'yellow' : ''
}
function statusLabel(s) {
  return s === 'available' ? 'متاحة' : s === 'used' ? 'مستخدمة' : s === 'blocked' ? 'محظورة' : s || '—'
}
function fFileSize(b) {
  return b < 1024 ? b + ' B' : b < 1048576 ? (b/1024).toFixed(1) + ' KB' : (b/1048576).toFixed(1) + ' MB'
}

let debTimer = null
function debouncedLoad() { clearTimeout(debTimer); debTimer = setTimeout(() => { page.value = 1; load() }, 350) }
function setStatus(s)    { status.value = s; page.value = 1; load() }
function goPage(p)        { if (typeof p !== 'number') return; page.value = p; load() }
function changePerPage()  { page.value = 1; load() }

async function load() {
  loading.value = true
  try {
    const params = { page: page.value, per_page: perPage.value }
    if (status.value)      params.status = status.value
    if (catFilter.value)   params.cat    = catFilter.value
    if (batchFilter.value) params.batch  = batchFilter.value
    if (destFilter.value)  params.dest   = destFilter.value
    if (q.value)           params.q      = q.value
    const res  = await api('/admin/isp-cards', { params })
    rows.value  = res.rows
    if (res.stats)     stats.value    = res.stats
    if (res.total !== undefined) {
      total.value    = res.total
      lastPage.value = res.last_page || 1
      page.value     = res.page || 1
    }
  } catch (e) { fail(e) }
  finally { loading.value = false }
}

async function loadBatches() {
  try { batches.value = (await api('/admin/card-batches')).rows || [] } catch {}
}

// ── Import ──────────────────────────────────────────────────────
function onFileSelect(e) { importFile.value = e.target.files[0] || null; importResult.value = null }

const DEST_LABELS = { jawwal_store: 'متجر جوال باي', palpay_store: 'متجر بال باي', distributors: 'الموزعون', store: 'متجر' }
const DEST_CLASSES = { jawwal_store: 'amber', palpay_store: 'purple', distributors: 'green', store: 'green' }
const destLabel = (d) => DEST_LABELS[d] || d
const destClass = (d) => DEST_CLASSES[d] || 'gray'

function closeImport() {
  showImport.value = false; importFile.value = null; importResult.value = null
  importForm.value = { batch_name: '', category_id: '', template_id: '', destination: '' }
  if (fileInput.value) fileInput.value.value = ''
}

async function doImport() {
  if (!importFile.value) return
  importing.value = true; importResult.value = null
  try {
    const fd = new FormData()
    fd.append('file', importFile.value)
    if (importForm.value.batch_name)  fd.append('batch_name',  importForm.value.batch_name)
    if (importForm.value.category_id) fd.append('category_id', importForm.value.category_id)
    if (importForm.value.template_id) fd.append('template_id', importForm.value.template_id)
    if (importForm.value.destination) fd.append('destination', importForm.value.destination)
    const res = await http.post('/api/admin/isp-cards/import', fd)
    importResult.value = { imported: res.data.imported, skipped: res.data.skipped || 0, batch_name: res.data.batch_name }
    toast(`تم استيراد ${res.data.imported} بطاقة`)
    loadBatches(); load()
  } catch (e) {
    importResult.value = { error: e.response?.data?.error || 'حدث خطأ أثناء الاستيراد.' }
  }
  finally { importing.value = false }
}

// ── Batches ─────────────────────────────────────────────────────
function filterByBatch(b) {
  batchFilter.value = b.id; catFilter.value = ''; showBatchesModal.value = false; load()
}

async function applyTplToBatch(batchId, tplId) {
  if (!tplId) return
  try {
    const res = await api(`/admin/card-batches/${batchId}/apply-template`, { method: 'POST', data: { template_id: tplId } })
    toast(`تم تحديث ${res.updated} بطاقة`)
    load()
  } catch (e) { fail(e) }
}

async function deleteBatch(b) {
  if (!confirm(`حذف الدفعة "${b.file_name}" و${b.card_count} بطاقة؟`)) return
  try {
    await api(`/admin/card-batches/${b.id}`, { method: 'DELETE' })
    toast('تم الحذف'); loadBatches(); load()
  } catch (e) { fail(e) }
}

// ── Export ──────────────────────────────────────────────────────
async function doExport() {
  exporting.value = true
  try {
    const params = new URLSearchParams()
    if (status.value)      params.append('status', status.value)
    if (catFilter.value)   params.append('cat',    catFilter.value)
    if (batchFilter.value) params.append('batch',  batchFilter.value)
    const res = await http.get('/api/admin/isp-cards/export?' + params.toString(), { responseType: 'blob' })
    const url = URL.createObjectURL(res.data)
    const a   = document.createElement('a'); a.href = url; a.download = 'isp-cards.csv'; a.click()
    URL.revokeObjectURL(url)
  } catch (e) { fail(e) }
  finally { exporting.value = false }
}

// ── Add / Edit ──────────────────────────────────────────────────
function openAdd()    { showAdd.value = true;  form.value = emptyForm() }
function startEdit(c) { editing.value = c;     form.value = { ...c, category_id: c.category_id || '' } }
function cancelEdit() { showAdd.value = false; editing.value = null; form.value = emptyForm() }

async function saveCard() {
  if (!form.value.username && !editing.value) return fail({ message: 'اسم المستخدم مطلوب' })
  saving.value = true
  try {
    if (editing.value) await api(`/admin/isp-cards/${editing.value.id}`, { method: 'PUT', data: form.value })
    else               await api('/admin/isp-cards', { method: 'POST', data: form.value })
    toast('تم الحفظ'); cancelEdit(); load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

// ── Delete ──────────────────────────────────────────────────────
async function doDelete() {
  if (!toDelete.value) return
  deleting.value = true
  try {
    await api(`/admin/isp-cards/${toDelete.value.id}`, { method: 'DELETE' })
    toast('تم الحذف'); toDelete.value = null; load()
  } catch (e) { fail(e) }
  finally { deleting.value = false }
}

// ── Init ────────────────────────────────────────────────────────
onMounted(async () => {
  await Promise.all([
    api('/admin/card-categories').then(r => { cats.value = r.rows || [] }).catch(() => {}),
    api('/admin/card-templates').then(r => { templates.value = r.rows || [] }).catch(() => {}),
    loadBatches(),
  ])
  load()
})
</script>

<style scoped>
.pag-bar      { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-top:12px; padding-top:10px; border-top:1px solid var(--line) }
.pag-info     { font-size:12px; color:var(--muted) }
.pag-pages    { display:flex; gap:4px; align-items:center }
.pag-btn      { min-width:32px; height:32px; padding:0 6px; border:1px solid var(--line); border-radius:7px; background:var(--surface); color:var(--ink); font-size:13px; cursor:pointer; transition:all .15s; display:flex; align-items:center; justify-content:center }
.pag-btn:hover:not(:disabled):not(.active) { border-color:var(--primary); color:var(--primary) }
.pag-btn.active  { background:var(--primary); border-color:var(--primary); color:#fff; font-weight:600 }
.pag-btn:disabled { opacity:.4; cursor:default }
.pag-ellipsis { font-size:13px; color:var(--muted); padding:0 2px }
.pag-size     { font-size:12px; color:var(--muted); display:flex; align-items:center; gap:6px }
.pag-size select { border:1px solid var(--line); border-radius:7px; padding:4px 8px; background:var(--surface); color:var(--ink); font-size:12px }
@media (max-width:600px) { .pag-bar { flex-direction:column; align-items:flex-start } }
</style>
