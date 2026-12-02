<template>
  <div class="page">
    <div class="page-hd">
      <h2>المهام</h2>
      <button class="btn primary sm" @click="openAdd">
        <span v-html="icon('plus',16)" /> مهمة جديدة
      </button>
    </div>

    <!-- Tabs -->
    <div class="tabs">
      <button :class="{ on: tab === 'open' }"      @click="tab='open'">
        مفتوحة
        <span v-if="count('open')" class="tab-cnt">{{ count('open') }}</span>
      </button>
      <button :class="{ on: tab === 'submitted' }" @click="tab='submitted'">
        تم التسليم
        <span v-if="count('submitted')" class="tab-cnt">{{ count('submitted') }}</span>
      </button>
      <button :class="{ on: tab === 'closed' }"    @click="tab='closed'">مغلقة</button>
    </div>

    <!-- Search + Filters -->
    <div class="filter-bar">
      <div class="search-wrap">
        <span class="search-icon" v-html="icon('search',15)" />
        <input v-model="searchQ" class="search-input" placeholder="بحث في العنوان أو التفاصيل…" />
        <button v-if="searchQ" class="search-clear" @click="searchQ=''" v-html="icon('close',13)" />
      </div>
      <select v-model="filterUser" class="filter-select">
        <option value="">جميع الموظفين</option>
        <option v-for="e in emps" :key="e.id" :value="e.id">{{ e.name }}</option>
      </select>
      <select v-model="filterPriority" class="filter-select sm">
        <option value="">جميع الأولويات</option>
        <option value="high">عالية</option>
        <option value="normal">عادية</option>
        <option value="low">منخفضة</option>
      </select>
      <select v-model="filterDue" class="filter-select sm">
        <option value="">جميع المواعيد</option>
        <option value="overdue">متأخرة</option>
        <option value="today">اليوم</option>
        <option value="week">هذا الأسبوع</option>
        <option value="none">بدون موعد</option>
      </select>
      <button v-if="hasFilters" class="btn sm" style="flex-shrink:0" @click="clearFilters">مسح الفلاتر</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div v-if="!filtered.length" class="empty-state">لا توجد مهام</div>
      <div v-else class="list">
        <div v-for="t in filtered" :key="t.id" class="list-row clickable" @click="viewTask(t)">
          <div class="list-info">
            <b>{{ t.title }}</b>
            <small>{{ t.assigned_names || t.name || '—' }} · {{ t.due_day ? fDay(t.due_day) : '—' }}<span v-if="t.bb_sub_name||t.device_name" class="task-link"><span v-html="icon(t.bb_sub_name?'wifi':'network',11)" /> {{ t.bb_sub_name||t.device_name }}</span></small>
            <p v-if="t.details" class="task-body">{{ t.details }}</p>
          </div>
          <div style="display:flex;gap:6px;align-items:center;flex-shrink:0" @click.stop>
            <span class="badge" :class="priorityClass(t.priority)">{{ priorityLabel(t.priority) }}</span>
            <button v-if="t.status!=='closed'" class="btn primary sm" @click="close(t)" title="إغلاق">
              <span v-html="icon('check',15)" />
            </button>
            <button v-if="t.status==='closed'" class="btn sm" @click="reopen(t)" title="إعادة فتح">
              <span v-html="icon('refresh',15)" />
            </button>
            <button class="icon-btn danger" @click="del(t)" v-html="icon('trash',16)" />
          </div>
        </div>
      </div>
    </template>

    <!-- Close All (submitted tab only) -->
    <div v-if="tab==='submitted' && filtered.length" style="margin-top:14px">
      <button class="btn primary sm" @click="closeAll">
        <span v-html="icon('check',15)" /> إغلاق الكل
      </button>
    </div>

    <!-- Detail modal -->
    <div v-if="detail" class="modal-wrap in" @click.self="detail=null">
      <div class="modal" style="max-width:480px">
        <header>
          <h3>تفاصيل المهمة</h3>
          <button class="icon-btn" @click="detail=null" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="task-detail-title">{{ detail.title }}</div>

          <div class="task-detail-meta">
            <span class="badge" :class="statusClass(detail.status)">{{ statusLabel(detail.status) }}</span>
            <span class="badge" :class="priorityClass(detail.priority)">{{ priorityLabel(detail.priority) }}</span>
          </div>

          <div class="task-detail-rows">
            <div class="tdr"><span>الموظفون</span><span>{{ detail.assigned_names || detail.name || '—' }}</span></div>
            <div class="tdr"><span>الموعد</span><span>{{ detail.due_day ? fDay(detail.due_day) : '—' }}</span></div>
            <div v-if="detail.bb_sub_name" class="tdr"><span>مشترك برودباند</span><span>{{ detail.bb_sub_name }}{{ detail.bb_sub_phone ? ' — ' + detail.bb_sub_phone : '' }}</span></div>
            <div v-if="detail.device_name" class="tdr"><span>الجهاز</span><span>{{ detail.device_name }}<span v-if="detail.device_type" style="color:var(--muted);font-weight:400"> · {{ detail.device_type }}</span></span></div>
            <div v-if="detail.created_at" class="tdr"><span>تاريخ الإنشاء</span><span>{{ fDT(detail.created_at) }}</span></div>
            <div v-if="detail.submitted_at" class="tdr"><span>تاريخ التسليم</span><span>{{ fDT(detail.submitted_at) }}</span></div>
            <div v-if="detail.closed_at" class="tdr"><span>تاريخ الإغلاق</span><span>{{ fDT(detail.closed_at) }}</span></div>
          </div>

          <div v-if="detail.details" class="task-detail-section">
            <div class="task-detail-sec-title">التفاصيل</div>
            <p class="task-detail-body">{{ detail.details }}</p>
          </div>

          <div v-if="detail.submit_note" class="task-detail-section">
            <div class="task-detail-sec-title">ملاحظة التسليم</div>
            <p class="task-detail-body note-submit">{{ detail.submit_note }}</p>
          </div>

          <div v-if="detail.admin_note" class="task-detail-section">
            <div class="task-detail-sec-title">ملاحظة الإدارة</div>
            <p class="task-detail-body note-admin">{{ detail.admin_note }}</p>
          </div>

          <!-- Comments -->
          <div class="task-detail-section">
            <div class="task-detail-sec-title">التعليقات</div>
            <div v-if="commentsLoading" class="comments-loading">جاري التحميل…</div>
            <div v-else>
              <div v-if="!detailComments.length" class="comments-empty">لا توجد تعليقات</div>
              <div v-for="c in detailComments" :key="c.id" class="comment-item">
                <div class="comment-header">
                  <span class="comment-author">{{ c.user_name }}</span>
                  <span class="comment-time">{{ fDT(c.created_at) }}</span>
                </div>
                <p v-if="c.body" class="comment-body">{{ c.body }}</p>
                <img v-if="c.image" :src="c.image" class="comment-img" @click="lightbox=c.image" />
              </div>
            </div>
            <div class="comment-compose">
              <div class="comment-input-wrap">
                <textarea v-model="newComment" rows="2" placeholder="أضف تعليقاً…" class="comment-input" />
                <div v-if="commentImage" class="comment-img-preview">
                  <img :src="commentImage" />
                  <button class="img-remove" @click="commentImage=null" v-html="icon('close',12)" />
                </div>
              </div>
              <div class="compose-actions">
                <label class="btn sm compose-img-btn" title="إرفاق صورة">
                  <span v-html="icon('image',16)" />
                  <input type="file" accept="image/*" style="display:none" @change="pickImage" />
                </label>
                <button class="btn primary sm" @click="postComment" :disabled="(!newComment.trim()&&!commentImage) || savingComment">
                  {{ savingComment ? '…' : 'إرسال' }}
                </button>
              </div>
            </div>
          </div>

          <!-- Note input for close/reopen -->
          <div v-if="detail.status !== 'closed'" class="task-detail-section">
            <div class="task-detail-sec-title">ملاحظة (عند الإغلاق)</div>
            <textarea v-model="detailNote" rows="2" class="detail-note-input" placeholder="اختياري…" />
          </div>
        </div>
        <footer style="gap:8px">
          <button v-if="detail.status!=='closed'" class="btn primary" @click="closeFromDetail" :disabled="saving">
            <span v-html="icon('check',16)" /> إغلاق المهمة
          </button>
          <button v-if="detail.status==='closed'" class="btn" @click="reopenFromDetail" :disabled="saving">
            <span v-html="icon('refresh',16)" /> إعادة فتح
          </button>
          <button class="btn" @click="openEdit(detail); detail=null" :disabled="saving">
            <span v-html="icon('edit',16)" /> تعديل
          </button>
          <button class="btn danger-t" @click="delFromDetail" :disabled="saving">
            <span v-html="icon('trash',15)" />
          </button>
        </footer>
      </div>
    </div>

    <!-- Image lightbox -->
    <div v-if="lightbox" class="lightbox" @click="lightbox=null">
      <img :src="lightbox" />
    </div>

    <!-- Add / Edit modal -->
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false; editId=null">
      <div class="modal">
        <header>
          <h3>{{ editId ? 'تعديل المهمة' : 'مهمة جديدة' }}</h3>
          <button class="icon-btn" @click="showAdd=false; editId=null" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form">
            <label>العنوان<input v-model="form.title" required /></label>

            <!-- Multi-employee checkboxes (add & edit) -->
            <div class="form-field">
              <div class="form-label">الموظفون</div>
              <div class="emp-selector">
                <label v-if="!editId" class="check-opt">
                  <input type="checkbox" v-model="form.allUsers" @change="form.selectedUsers=[]" />
                  <span>كل الموظفين</span>
                </label>
                <template v-if="!form.allUsers">
                  <label v-for="e in emps" :key="e.id" class="check-opt">
                    <input type="checkbox" :value="e.id" v-model="form.selectedUsers" />
                    <span>{{ e.name }}</span>
                  </label>
                </template>
              </div>
            </div>
            <label>الأولوية
              <select v-model="form.priority">
                <option value="low">منخفضة</option>
                <option value="normal">عادية</option>
                <option value="high">عالية</option>
              </select>
            </label>
            <label>الموعد<input v-model="form.due_day" type="date" /></label>
            <label>التفاصيل<textarea v-model="form.details" rows="3" /></label>
            <label v-if="editId">ملاحظة الإدارة<textarea v-model="form.adminNote" rows="2" /></label>
            <label>ربط بـ
              <select v-model="form.linkType" @change="form.bbSubId=null; form.deviceId=null; linkSearch=''">
                <option value="">بدون ربط</option>
                <option value="bb">مشترك برودباند</option>
                <option value="device">جهاز / راوتر</option>
              </select>
            </label>
            <div v-if="form.linkType" class="link-pick">
              <input v-model="linkSearch" class="link-search-input" :placeholder="form.linkType==='bb' ? 'بحث في المشتركين…' : 'بحث في الأجهزة…'" />
              <div class="link-results">
                <div v-if="linkLoading" class="link-empty">جاري التحميل…</div>
                <div v-else-if="!linkOptions.length" class="link-empty">لا توجد نتائج</div>
                <div v-for="opt in linkOptions" :key="opt.id"
                     :class="['link-opt', (form.linkType==='bb' ? form.bbSubId : form.deviceId) == opt.id ? 'on' : '']"
                     @click="selectLink(opt.id)">
                  <span class="link-opt-name">{{ opt.name }}</span>
                  <small v-if="opt.sub" class="link-opt-sub">{{ opt.sub }}</small>
                </div>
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
import { useRoute } from 'vue-router'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fDay, fDT } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const route    = useRoute()
const { api } = useApi()
const loading        = ref(true)
const saving         = ref(false)
const tab            = ref('open')
const rows           = ref([])
const emps           = ref([])
const bbSubs         = ref([])
const devices        = ref([])
const showAdd        = ref(false)
const filterUser     = ref('')
const filterPriority = ref('')
const filterDue      = ref('')
const searchQ        = ref('')
const detail         = ref(null)
const detailNote     = ref('')
const detailComments = ref([])
const commentsLoading = ref(false)
const newComment     = ref('')
const commentImage   = ref(null)
const savingComment  = ref(false)
const lightbox       = ref(null)
const linkSearch     = ref('')
const linkLoading    = ref(false)
const editId         = ref(null)
const form           = ref({ title: '', selectedUsers: [], allUsers: true, priority: 'normal', due_day: '', details: '', adminNote: '', singleUserId: '', linkType: '', bbSubId: null, deviceId: null })

const todayStr = new Date().toISOString().slice(0, 10)
const weekEnd  = (() => { const d = new Date(); d.setDate(d.getDate() + 7); return d.toISOString().slice(0, 10) })()

const byTab = computed(() => rows.value.filter(t => t.status === tab.value))
const filtered = computed(() => {
  let list = byTab.value
  if (filterUser.value) {
    const uid = String(filterUser.value)
    list = list.filter(t =>
      String(t.user_id) === uid ||
      (t.assigned_user_ids || '').split(',').includes(uid)
    )
  }
  if (filterPriority.value) list = list.filter(t => t.priority === filterPriority.value)
  if (filterDue.value) {
    list = list.filter(t => {
      if (filterDue.value === 'none')    return !t.due_day
      if (filterDue.value === 'overdue') return t.due_day && t.due_day < todayStr
      if (filterDue.value === 'today')   return t.due_day === todayStr
      if (filterDue.value === 'week')    return t.due_day && t.due_day >= todayStr && t.due_day <= weekEnd
    })
  }
  if (searchQ.value.trim()) {
    const q = searchQ.value.trim().toLowerCase()
    list = list.filter(t =>
      (t.title   || '').toLowerCase().includes(q) ||
      (t.details || '').toLowerCase().includes(q) ||
      (t.name    || '').toLowerCase().includes(q)
    )
  }
  return list
})
const count      = (s) => rows.value.filter(t => t.status === s).length
const hasFilters = computed(() => filterUser.value || filterPriority.value || filterDue.value || searchQ.value)
function clearFilters() { filterUser.value = ''; filterPriority.value = ''; filterDue.value = ''; searchQ.value = '' }

const linkOptions = computed(() => {
  const q = linkSearch.value.toLowerCase().trim()
  if (form.value.linkType === 'bb') {
    return bbSubs.value
      .filter(s => !q || s.name.toLowerCase().includes(q) || (s.phone||'').includes(q))
      .slice(0, 25)
      .map(s => ({ id: s.id, name: s.name, sub: s.phone || '' }))
  }
  if (form.value.linkType === 'device') {
    return devices.value
      .filter(d => !q || d.name.toLowerCase().includes(q) || (d.ip_address||'').includes(q) || (d.type||'').includes(q))
      .slice(0, 25)
      .map(d => ({ id: d.id, name: d.name, sub: d.type || '' }))
  }
  return []
})
function selectLink(id) {
  if (form.value.linkType === 'bb')     form.value.bbSubId  = form.value.bbSubId  == id ? null : id
  if (form.value.linkType === 'device') form.value.deviceId = form.value.deviceId == id ? null : id
}

function priorityClass(p) { return { high: 'red', normal: 'blue', low: 'amber' }[p] || 'blue' }
function priorityLabel(p) { return { high: 'عالية', normal: 'عادية', low: 'منخفضة' }[p] || p }
function statusClass(s)   { return { open: 'blue', submitted: 'amber', closed: 'green' }[s] || '' }
function statusLabel(s)   { return { open: 'مفتوحة', submitted: 'تم التسليم', closed: 'مغلقة' }[s] || s }

async function viewTask(t) {
  detail.value = t
  detailNote.value = ''
  detailComments.value = []
  newComment.value = ''
  commentImage.value = null
  commentsLoading.value = true
  try { detailComments.value = (await api(`/tasks/${t.id}/comments`)).comments || [] }
  catch (e) { /* silent */ }
  finally { commentsLoading.value = false }
}

async function openAdd() {
  editId.value = null
  form.value = { title: '', selectedUsers: [], allUsers: true, priority: 'normal', due_day: new Date().toISOString().slice(0,10), details: '', adminNote: '', singleUserId: '', linkType: '', bbSubId: null, deviceId: null }
  linkSearch.value = ''
  showAdd.value = true
  await loadLinkData()
}

async function openEdit(t) {
  editId.value = t.id
  const assignedIds = t.assigned_user_ids
    ? t.assigned_user_ids.split(',').map(Number).filter(Boolean)
    : (t.user_id ? [t.user_id] : [])
  form.value = {
    title:         t.title || '',
    details:       t.details || '',
    due_day:       t.due_day || new Date().toISOString().slice(0,10),
    priority:      t.priority || 'normal',
    adminNote:     t.admin_note || '',
    singleUserId:  '',
    selectedUsers: assignedIds,
    allUsers:      false,
    linkType: t.bb_sub_id ? 'bb' : (t.device_id ? 'device' : ''),
    bbSubId:  t.bb_sub_id  || null,
    deviceId: t.device_id  || null,
  }
  linkSearch.value = ''
  showAdd.value = true
  await loadLinkData()
}

async function loadLinkData() {
  if (bbSubs.value.length || devices.value.length) return
  linkLoading.value = true
  try {
    const [br, nd] = await Promise.all([api('/admin/broadband'), api('/admin/network-devices')])
    bbSubs.value  = (br.rows || []).filter(s => s.active)
    devices.value = nd.rows || []
  } catch {} finally { linkLoading.value = false }
}

async function load() {
  loading.value = true
  try {
    const [t, e] = await Promise.all([api('/admin/tasks'), api('/admin/employees')])
    rows.value = t.rows || []
    emps.value = e.rows || []
  } catch (e) { fail(e) }
  finally { loading.value = false }
}

async function save() {
  if (!form.value.title.trim()) return
  saving.value = true
  try {
    if (editId.value) {
      if (!form.value.selectedUsers.length) { toast('يرجى اختيار موظف واحد على الأقل'); saving.value = false; return }
      const payload = {
        title:      form.value.title,
        details:    form.value.details,
        due_day:    form.value.due_day,
        priority:   form.value.priority,
        admin_note: form.value.adminNote,
        user_ids:   form.value.selectedUsers,
        bb_sub_id:  form.value.linkType === 'bb'     ? (form.value.bbSubId  || null) : null,
        device_id:  form.value.linkType === 'device' ? (form.value.deviceId || null) : null,
      }
      await api(`/admin/tasks/${editId.value}`, { method: 'PUT', data: payload })
      toast('تم التعديل')
    } else {
      if (!form.value.allUsers && !form.value.selectedUsers.length) { toast('يرجى اختيار موظف واحد على الأقل'); saving.value = false; return }
      const payload = {
        title:     form.value.title,
        details:   form.value.details,
        due_day:   form.value.due_day,
        priority:  form.value.priority,
        user_ids:  form.value.allUsers ? undefined : form.value.selectedUsers,
        all_users: form.value.allUsers || undefined,
        bb_sub_id: form.value.linkType === 'bb'     && form.value.bbSubId   ? form.value.bbSubId   : undefined,
        device_id: form.value.linkType === 'device' && form.value.deviceId  ? form.value.deviceId  : undefined,
      }
      await api('/admin/tasks', { method: 'POST', data: payload })
      toast('تمت إضافة المهمة')
    }
    showAdd.value = false
    editId.value = null
    if (detail.value) detail.value = null
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

function pickImage(e) {
  const file = e.target.files?.[0]
  if (!file) return
  const reader = new FileReader()
  reader.onload = ev => { commentImage.value = ev.target.result }
  reader.readAsDataURL(file)
  e.target.value = ''
}

async function postComment() {
  if (!newComment.value.trim() && !commentImage.value) return
  savingComment.value = true
  try {
    await api(`/tasks/${detail.value.id}/comments`, {
      method: 'POST',
      data: { body: newComment.value, image: commentImage.value || undefined }
    })
    newComment.value = ''
    commentImage.value = null
    detailComments.value = (await api(`/tasks/${detail.value.id}/comments`)).comments || []
  } catch (e) { fail(e) }
  finally { savingComment.value = false }
}

async function close(t) {
  try { await api(`/admin/tasks/${t.id}/close`, { method: 'POST' }); load() } catch (e) { fail(e) }
}

async function reopen(t) {
  try { await api(`/admin/tasks/${t.id}/reopen`, { method: 'POST' }); load() } catch (e) { fail(e) }
}

async function closeFromDetail() {
  saving.value = true
  try {
    await api(`/admin/tasks/${detail.value.id}/close`, { method: 'POST', data: { note: detailNote.value } })
    detail.value = null
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function reopenFromDetail() {
  saving.value = true
  try {
    await api(`/admin/tasks/${detail.value.id}/reopen`, { method: 'POST', data: { note: detailNote.value } })
    detail.value = null
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function delFromDetail() {
  if (!confirm('حذف المهمة؟')) return
  saving.value = true
  try {
    await api(`/admin/tasks/${detail.value.id}`, { method: 'DELETE' })
    detail.value = null
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function closeAll() {
  if (!confirm('إغلاق جميع المهام المسلَّمة؟')) return
  try { await api('/admin/tasks/close-all', { method: 'POST' }); toast('تم إغلاق الكل'); load() } catch (e) { fail(e) }
}

async function del(t) {
  if (!confirm('حذف المهمة؟')) return
  try { await api(`/admin/tasks/${t.id}`, { method: 'DELETE' }); load() } catch (e) { fail(e) }
}

onMounted(async () => {
  await load()
  const taskId = Number(route.query.task)
  if (taskId) {
    const found = rows.value.find(t => t.id === taskId)
    if (found) viewTask(found)
    else {
      // Task might be on a different tab or page — fetch it directly
      try {
        const r = await api(`/admin/tasks/${taskId}`)
        if (r?.task) viewTask(r.task)
      } catch {}
    }
  }
})
</script>

<style scoped>
.filter-bar          { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 12px }
.search-wrap         { position: relative; flex: 1 1 0; min-width: 160px; display: flex; align-items: center }
.search-icon         { position: absolute; right: 9px; color: var(--muted); pointer-events: none; display: flex }
.search-input        { width: 100%; border: 1px solid var(--line); border-radius: 8px; padding: 7px 32px 7px 30px; background: var(--surface); color: var(--ink); font-size: 13px; outline: none; transition: border-color .15s; box-sizing: border-box }
.search-input:focus  { border-color: var(--primary) }
.search-clear        { position: absolute; left: 8px; background: none; border: none; cursor: pointer; color: var(--muted); display: flex; padding: 0 }
.filter-select       { border: 1px solid var(--line); border-radius: 8px; padding: 7px 10px; background: var(--surface); color: var(--ink); font-size: 13px; flex: 0 0 auto; width: auto }
.filter-select.sm    { min-width: 100px }
@media (max-width: 600px) {
  .search-wrap       { flex: 1 1 100% }
  .filter-select     { flex: 1 1 calc(50% - 4px) }
}
.task-body { margin: 4px 0 0; font-size: 13px; color: var(--muted); white-space: pre-line; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical }
.task-detail-title    { font-size: 17px; font-weight: 700; margin-bottom: 10px; line-height: 1.4 }
.task-detail-meta     { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 14px }
.task-detail-rows     { background: var(--surface-2); border-radius: 10px; overflow: hidden; margin-bottom: 14px }
.tdr                  { display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; border-bottom: 1px solid var(--line); font-size: 13px }
.tdr:last-child       { border-bottom: none }
.tdr span:first-child { color: var(--muted); flex-shrink: 0 }
.tdr span:last-child  { font-weight: 600; text-align: left }
.task-detail-section  { margin-bottom: 12px }
.task-detail-sec-title{ font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; margin-bottom: 6px }
.task-detail-body     { margin: 0; font-size: 14px; white-space: pre-line; line-height: 1.6 }
.note-submit          { color: var(--accent) }
.note-admin           { color: var(--ok) }
.detail-note-input    { width: 100%; border: 1px solid var(--line); border-radius: 8px; padding: 8px 10px; background: var(--surface); color: var(--ink); font-size: 14px; resize: vertical; font-family: inherit }
.form-field      { display: flex; flex-direction: column; gap: 4px }
.form-label      { font-size: 13px; font-weight: 500; color: var(--ink) }
.emp-selector    { border: 1px solid var(--line); border-radius: 8px; padding: 8px 10px; max-height: 180px; overflow-y: auto; display: flex; flex-direction: column; gap: 2px }
.check-opt       { display: flex; align-items: center; gap: 8px; padding: 3px 0; cursor: pointer; font-size: 14px; user-select: none }
.check-opt input { margin: 0; cursor: pointer; width: 15px; height: 15px; accent-color: var(--primary) }
.link-pick        { border: 1px solid var(--line); border-radius: 8px; overflow: hidden }
.link-search-input{ width: 100%; padding: 7px 10px; border: none; border-bottom: 1px solid var(--line); background: var(--surface); color: var(--ink); font-size: 13px; outline: none; box-sizing: border-box }
.link-results     { max-height: 160px; overflow-y: auto }
.link-opt         { display: flex; justify-content: space-between; align-items: center; padding: 7px 10px; cursor: pointer; border-bottom: 1px solid var(--line); font-size: 13px; transition: background .1s }
.link-opt:last-child { border-bottom: none }
.link-opt:hover   { background: var(--surface-2) }
.link-opt.on      { background: color-mix(in srgb, var(--primary) 10%, transparent); font-weight: 600 }
.link-opt-name    { flex: 1 }
.link-opt-sub     { color: var(--muted); font-size: 11px; margin-right: 8px }
.link-empty       { padding: 10px; color: var(--muted); font-size: 13px; text-align: center }
.task-link        { margin-right: 8px; color: var(--primary); font-size: 11px; display: inline-flex; align-items: center; gap: 2px }
.comments-loading   { font-size:13px; color:var(--muted); padding:4px 0 }
.comments-empty     { font-size:13px; color:var(--muted); padding:4px 0 }
.comment-item       { background:var(--surface-2); border-radius:8px; padding:8px 10px; margin-bottom:8px }
.comment-header     { display:flex; justify-content:space-between; align-items:center; margin-bottom:4px }
.comment-author     { font-size:12px; font-weight:700; color:var(--primary) }
.comment-time       { font-size:11px; color:var(--muted) }
.comment-body       { margin:0; font-size:13px; white-space:pre-line; line-height:1.5 }
.comment-compose    { display:flex; gap:8px; align-items:flex-end; margin-top:8px }
.comment-input-wrap { flex:1; display:flex; flex-direction:column; gap:6px }
.comment-input      { width:100%; border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px; resize:vertical; outline:none; font-family:inherit; box-sizing:border-box }
.comment-input:focus { border-color:var(--primary) }
.comment-img-preview{ position:relative; display:inline-block }
.comment-img-preview img { max-height:80px; border-radius:6px; display:block }
.img-remove         { position:absolute; top:-6px; left:-6px; background:var(--danger); border:none; border-radius:50%; width:18px; height:18px; display:flex; align-items:center; justify-content:center; cursor:pointer; color:#fff; padding:0 }
.compose-actions    { display:flex; flex-direction:column; gap:6px; align-items:center; flex-shrink:0 }
.compose-img-btn    { display:flex; align-items:center; justify-content:center; cursor:pointer; padding:6px 8px }
.comment-img        { max-width:100%; max-height:260px; border-radius:8px; margin-top:6px; cursor:zoom-in; display:block }
.lightbox           { position:fixed; inset:0; background:rgba(0,0,0,.85); display:flex; align-items:center; justify-content:center; z-index:9999; cursor:zoom-out; padding:16px; box-sizing:border-box }
.lightbox img       { max-width:100%; max-height:100%; border-radius:8px; object-fit:contain }
</style>
