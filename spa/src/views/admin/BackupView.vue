<template>
  <div class="page">
    <div class="page-hd"><h2>النسخ الاحتياطي</h2></div>

    <!-- Export -->
    <div class="bk-card">
      <div class="bk-card-title">
        <span v-html="icon('inbox', 20)" />
        تصدير النسخة الاحتياطية
      </div>
      <p class="bk-desc">تنزيل جميع بيانات التطبيق كملف JSON — يمكن استخدامه للاستيراد في أي نسخة من النظام بغض النظر عن نوع قاعدة البيانات (MySQL أو PostgreSQL).</p>
      <button class="btn primary" :disabled="exporting" @click="doExport">
        <span v-html="icon('inbox', 15)" />
        {{ exporting ? 'جاري التصدير…' : 'تصدير الكل' }}
      </button>
    </div>

    <!-- Import -->
    <div class="bk-card">
      <div class="bk-card-title">
        <span v-html="icon('upload', 20)" />
        استيراد نسخة احتياطية
      </div>
      <p class="bk-desc">
        استيراد ملف JSON من نسخة سابقة. <strong>تحذير:</strong> سيتم حذف جميع البيانات الحالية واستبدالها بمحتوى الملف. تأكد من أخذ نسخة احتياطية أولاً.
      </p>

      <div class="bk-upload-wrap" @dragover.prevent @drop.prevent="onDrop">
        <input ref="fileInput" type="file" accept=".json" style="display:none" @change="onFileChange" />
        <div class="bk-dropzone" :class="{ 'has-file': selectedFile }" @click="fileInput.click()">
          <span v-html="icon(selectedFile ? 'check' : 'upload', 22)" />
          <span>{{ selectedFile ? selectedFile.name : 'اضغط لاختيار ملف أو اسحبه هنا' }}</span>
          <small v-if="selectedFile">{{ (selectedFile.size / 1024).toFixed(0) }} KB</small>
        </div>
      </div>

      <div v-if="selectedFile" style="display:flex;gap:8px;margin-top:12px">
        <button class="btn danger" :disabled="importing" @click="doImport">
          {{ importing ? 'جاري الاستيراد…' : 'استيراد وتطبيق' }}
        </button>
        <button class="btn" @click="clearFile">إلغاء</button>
      </div>

      <!-- Results -->
      <div v-if="importResult" class="bk-result" :class="importResult.ok ? 'ok' : 'err'">
        <div class="bk-result-title">
          <span v-html="icon(importResult.ok ? 'check' : 'close', 16)" />
          {{ importResult.ok ? 'تم الاستيراد بنجاح' : 'اكتمل الاستيراد مع أخطاء' }}
        </div>
        <div class="bk-result-body">
          <div v-for="(count, table) in importResult.counts" :key="table" class="bk-row">
            <span class="bk-table">{{ table }}</span>
            <span class="bk-count">{{ count }} صف</span>
          </div>
          <template v-if="Object.keys(importResult.errors || {}).length">
            <div class="bk-err-title">الجداول التي فشل استيرادها:</div>
            <div v-for="(msg, table) in importResult.errors" :key="table" class="bk-row bk-err-row">
              <span class="bk-table">{{ table }}</span>
              <span class="bk-err-msg">{{ msg }}</span>
            </div>
          </template>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import http from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const exporting     = ref(false)
const importing     = ref(false)
const selectedFile  = ref(null)
const importResult  = ref(null)
const fileInput     = ref(null)

async function doExport() {
  exporting.value = true
  try {
    const res = await http.get('/api/admin/backup/export', { responseType: 'blob' })
    const url  = URL.createObjectURL(res.data)
    const a    = document.createElement('a')
    a.href     = url
    a.download = `backup-${new Date().toISOString().slice(0,19).replace(/[T:]/g,'-')}.json`
    a.click()
    URL.revokeObjectURL(url)
    toast('تم تصدير النسخة الاحتياطية')
  } catch (e) {
    fail(e)
  } finally {
    exporting.value = false
  }
}

function onFileChange(e) {
  selectedFile.value = e.target.files[0] || null
  importResult.value = null
}

function onDrop(e) {
  const f = e.dataTransfer.files[0]
  if (f && f.name.endsWith('.json')) {
    selectedFile.value = f
    importResult.value = null
  }
}

function clearFile() {
  selectedFile.value = null
  importResult.value = null
  if (fileInput.value) fileInput.value.value = ''
}

async function doImport() {
  if (!selectedFile.value) return
  if (!confirm('سيتم حذف جميع البيانات الحالية واستبدالها. هل أنت متأكد؟')) return

  importing.value = true
  importResult.value = null
  try {
    const fd = new FormData()
    fd.append('file', selectedFile.value)
    const res = await http.post('/api/admin/backup/import', fd)
    importResult.value = res.data
    if (res.data.ok) toast('تم الاستيراد بنجاح')
  } catch (e) {
    fail(e)
  } finally {
    importing.value = false
  }
}
</script>

<style scoped>
.bk-card {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 12px;
  padding: 20px 24px;
  max-width: 600px;
  margin-bottom: 20px;
}
.bk-card-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 16px;
  font-weight: 700;
  margin-bottom: 10px;
  color: var(--ink);
}
.bk-desc {
  font-size: 13px;
  color: var(--muted);
  margin: 0 0 16px;
  line-height: 1.6;
}
.bk-upload-wrap { margin-top: 4px }
.bk-dropzone {
  border: 2px dashed var(--line);
  border-radius: 10px;
  padding: 24px 16px;
  text-align: center;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--muted);
  transition: border-color .15s, background .15s;
}
.bk-dropzone:hover { border-color: var(--primary); background: var(--primary-soft) }
.bk-dropzone.has-file { border-color: var(--ok, #16a34a); background: color-mix(in srgb, var(--ok,#16a34a) 8%, transparent) }
.bk-dropzone.has-file { color: var(--ok, #16a34a) }
.bk-result {
  margin-top: 16px;
  border-radius: 10px;
  padding: 14px 16px;
  font-size: 13px;
}
.bk-result.ok  { background: color-mix(in srgb, var(--ok,#16a34a) 10%, transparent); border: 1px solid var(--ok,#16a34a) }
.bk-result.err { background: color-mix(in srgb, var(--danger,#dc2626) 10%, transparent); border: 1px solid var(--danger,#dc2626) }
.bk-result-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 700;
  margin-bottom: 10px;
}
.bk-result.ok  .bk-result-title { color: var(--ok,#16a34a) }
.bk-result.err .bk-result-title { color: var(--danger,#dc2626) }
.bk-result-body { max-height: 300px; overflow-y: auto }
.bk-row { display: flex; justify-content: space-between; padding: 3px 0; border-bottom: 1px solid var(--line) }
.bk-table { font-family: monospace; font-size: 12px }
.bk-count { color: var(--muted); font-size: 12px }
.bk-err-title { font-weight: 600; margin: 10px 0 4px; color: var(--danger, #dc2626) }
.bk-err-row .bk-err-msg { color: var(--danger, #dc2626); font-size: 11px; max-width: 60%; text-align: left }
</style>
