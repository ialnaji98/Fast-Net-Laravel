<template>
  <Teleport to="body">
    <div v-if="task" class="modal-wrap in" @click.self="$emit('close')">
      <div class="modal" style="max-width:480px">
        <header>
          <h3>تفاصيل المهمة</h3>
          <button class="icon-btn" @click="$emit('close')" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="task-detail-title">{{ task.title }}</div>

          <div class="task-detail-meta">
            <span class="badge" :class="statusClass(task.status)">{{ statusLabel(task.status) }}</span>
            <span class="badge" :class="priorityClass(task.priority)">{{ priorityLabel(task.priority) }}</span>
          </div>

          <div class="task-detail-rows">
            <div class="tdr"><span>الموظفون</span><span>{{ task.assigned_names || task.name || '—' }}</span></div>
            <div class="tdr"><span>الموعد</span><span>{{ task.due_day ? fDay(task.due_day) : '—' }}</span></div>
            <div v-if="task.bb_sub_name" class="tdr">
              <span>مشترك برودباند</span>
              <span>{{ task.bb_sub_name }}{{ task.bb_sub_phone ? ' — ' + task.bb_sub_phone : '' }}</span>
            </div>
            <div v-if="task.device_name" class="tdr">
              <span>الجهاز</span>
              <span>{{ task.device_name }}<span v-if="task.device_type" style="color:var(--muted);font-weight:400"> · {{ task.device_type }}</span></span>
            </div>
            <div v-if="task.created_at"   class="tdr"><span>تاريخ الإنشاء</span><span>{{ fDT(task.created_at) }}</span></div>
            <div v-if="task.submitted_at" class="tdr"><span>تاريخ التسليم</span><span>{{ fDT(task.submitted_at) }}</span></div>
            <div v-if="task.closed_at"    class="tdr"><span>تاريخ الإغلاق</span><span>{{ fDT(task.closed_at) }}</span></div>
          </div>

          <div v-if="task.details" class="task-detail-section">
            <div class="task-detail-sec-title">التفاصيل</div>
            <p class="task-detail-body">{{ task.details }}</p>
          </div>

          <div v-if="task.submit_note" class="task-detail-section">
            <div class="task-detail-sec-title">ملاحظة التسليم</div>
            <p class="task-detail-body note-submit">{{ task.submit_note }}</p>
          </div>

          <div v-if="task.admin_note" class="task-detail-section">
            <div class="task-detail-sec-title">ملاحظة الإدارة</div>
            <p class="task-detail-body note-admin">{{ task.admin_note }}</p>
          </div>

          <!-- Inventory section -->
          <div class="task-detail-section">
            <div class="task-detail-sec-title">الأصناف المستخدمة من المخزون</div>
            <div v-if="withdrawalsLoading" class="comments-loading">جاري التحميل…</div>
            <template v-else>
              <div v-if="!withdrawals.length" class="comments-empty">لا توجد أصناف مسحوبة</div>
              <div v-for="w in withdrawals" :key="w.id" class="inv-row">
                <div class="inv-row-info">
                  <span class="inv-item-name">{{ w.item_name }}</span>
                  <span class="inv-item-meta">{{ w.user_name }} · {{ w.qty }} {{ w.unit }}</span>
                </div>
                <button class="icon-btn danger" @click="removeWithdrawal(w)" v-html="icon('trash',14)" title="استرداد الصنف" />
              </div>
            </template>
          </div>

          <!-- Comments -->
          <div class="task-detail-section">
            <div class="task-detail-sec-title">التعليقات</div>
            <div v-if="commentsLoading" class="comments-loading">جاري التحميل…</div>
            <div v-else>
              <div v-if="!comments.length" class="comments-empty">لا توجد تعليقات</div>
              <div v-for="c in comments" :key="c.id" class="comment-item">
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
                <button class="btn primary sm" @click="postComment"
                  :disabled="(!newComment.trim()&&!commentImage)||savingComment">
                  {{ savingComment ? '…' : 'إرسال' }}
                </button>
              </div>
            </div>
          </div>

          <!-- Note input for close/reopen -->
          <div v-if="task.status !== 'closed'" class="task-detail-section">
            <div class="task-detail-sec-title">ملاحظة (عند الإغلاق)</div>
            <textarea v-model="detailNote" rows="2" class="detail-note-input" placeholder="اختياري…" />
          </div>
        </div>

        <footer style="gap:8px">
          <button v-if="task.status!=='closed'" class="btn primary" @click="closeTask" :disabled="saving">
            <span v-html="icon('check',16)" /> إغلاق المهمة
          </button>
          <button v-if="task.status==='closed'" class="btn" @click="reopenTask" :disabled="saving">
            <span v-html="icon('refresh',16)" /> إعادة فتح
          </button>
          <button class="btn" @click="$emit('edit', task)" :disabled="saving">
            <span v-html="icon('edit',16)" /> تعديل
          </button>
          <button class="btn danger-t" @click="deleteTask" :disabled="saving">
            <span v-html="icon('trash',15)" />
          </button>
        </footer>
      </div>
    </div>

    <!-- Lightbox -->
    <div v-if="lightbox" class="lightbox" @click="lightbox=null">
      <img :src="lightbox" />
    </div>
  </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue'
import { useApi } from '../composables/useApi'
import { icon } from '../composables/icons'
import { fDay, fDT } from '../composables/format'
import { toast, fail } from '../composables/toast'

const props = defineProps({ task: Object })
const emit  = defineEmits(['close', 'reload', 'edit'])

const { api } = useApi()

const comments        = ref([])
const commentsLoading  = ref(false)
const newComment      = ref('')
const commentImage    = ref(null)
const savingComment   = ref(false)
const detailNote      = ref('')
const saving          = ref(false)
const lightbox        = ref(null)
const withdrawals     = ref([])
const withdrawalsLoading = ref(false)

watch(() => props.task, async (t) => {
  if (!t) return
  comments.value     = []
  withdrawals.value  = []
  newComment.value   = ''
  commentImage.value = null
  detailNote.value   = ''
  commentsLoading.value  = true
  withdrawalsLoading.value = true
  try {
    const [commentRes, withdrawalRes] = await Promise.all([
      api(`/tasks/${t.id}/comments`),
      api(`/admin/tasks/${t.id}/withdrawals`),
    ])
    comments.value    = commentRes.comments || []
    withdrawals.value = withdrawalRes.rows  || []
  } catch {}
  finally {
    commentsLoading.value  = false
    withdrawalsLoading.value = false
  }
})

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
    await api(`/tasks/${props.task.id}/comments`, {
      method: 'POST',
      data: { body: newComment.value, image: commentImage.value || undefined },
    })
    newComment.value   = ''
    commentImage.value = null
    comments.value = (await api(`/tasks/${props.task.id}/comments`)).comments || []
  } catch (e) { fail(e) }
  finally { savingComment.value = false }
}

async function removeWithdrawal(w) {
  if (!confirm(`استرداد "${w.item_name}" (${w.qty} ${w.unit}) من المخزون؟`)) return
  try {
    await api(`/admin/inventory/withdrawals/${w.id}`, { method: 'DELETE' })
    withdrawals.value = withdrawals.value.filter(x => x.id !== w.id)
    toast('تم الاسترداد')
  } catch (e) { fail(e) }
}

async function closeTask() {
  saving.value = true
  try {
    await api(`/admin/tasks/${props.task.id}/close`, { method: 'POST', data: { note: detailNote.value } })
    toast('تم إغلاق المهمة')
    emit('reload')
    emit('close')
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function reopenTask() {
  saving.value = true
  try {
    await api(`/admin/tasks/${props.task.id}/reopen`, { method: 'POST' })
    toast('تمت إعادة الفتح')
    emit('reload')
    emit('close')
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function deleteTask() {
  if (!confirm('حذف المهمة؟')) return
  saving.value = true
  try {
    await api(`/admin/tasks/${props.task.id}`, { method: 'DELETE' })
    toast('تم الحذف')
    emit('reload')
    emit('close')
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

function statusClass(s)   { return { open: 'blue', submitted: 'amber', closed: 'green' }[s] || '' }
function statusLabel(s)   { return { open: 'مفتوحة', submitted: 'تم التسليم', closed: 'مغلقة' }[s] || s }
function priorityClass(p) { return { high: 'red', normal: 'blue', low: 'amber' }[p] || 'blue' }
function priorityLabel(p) { return { high: 'عالية', normal: 'عادية', low: 'منخفضة' }[p] || p }
</script>

<style scoped>
.task-detail-title    { font-size:17px; font-weight:700; margin-bottom:10px; line-height:1.4 }
.task-detail-meta     { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:14px }
.task-detail-rows     { background:var(--surface-2); border-radius:10px; overflow:hidden; margin-bottom:14px }
.tdr                  { display:flex; justify-content:space-between; align-items:center; padding:8px 12px; border-bottom:1px solid var(--line); font-size:13px }
.tdr:last-child       { border-bottom:none }
.tdr span:first-child { color:var(--muted); flex-shrink:0 }
.tdr span:last-child  { font-weight:600; text-align:left }
.task-detail-section  { margin-bottom:12px }
.task-detail-sec-title{ font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.4px; margin-bottom:6px }
.task-detail-body     { margin:0; font-size:14px; white-space:pre-line; line-height:1.6 }
.note-submit          { color:var(--accent) }
.note-admin           { color:var(--ok) }
.detail-note-input    { width:100%; border:1px solid var(--line); border-radius:8px; padding:8px 10px; background:var(--surface); color:var(--ink); font-size:14px; resize:vertical; font-family:inherit; box-sizing:border-box }

/* Inventory */
.inv-row              { display:flex; justify-content:space-between; align-items:center; background:var(--surface-2); border-radius:8px; padding:7px 10px; margin-bottom:6px }
.inv-row-info         { display:flex; flex-direction:column; gap:2px; min-width:0 }
.inv-item-name        { font-size:13px; font-weight:600; color:var(--ink) }
.inv-item-meta        { font-size:11px; color:var(--muted) }

.comments-loading     { font-size:13px; color:var(--muted); padding:4px 0 }
.comments-empty       { font-size:13px; color:var(--muted); padding:4px 0 }
.comment-item         { background:var(--surface-2); border-radius:8px; padding:8px 10px; margin-bottom:8px }
.comment-header       { display:flex; justify-content:space-between; align-items:center; margin-bottom:4px }
.comment-author       { font-size:12px; font-weight:700; color:var(--primary) }
.comment-time         { font-size:11px; color:var(--muted) }
.comment-body         { margin:0; font-size:13px; white-space:pre-line; line-height:1.5 }
.comment-compose      { display:flex; gap:8px; align-items:flex-end; margin-top:8px }
.comment-input-wrap   { flex:1; display:flex; flex-direction:column; gap:6px }
.comment-input        { width:100%; border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px; resize:vertical; outline:none; font-family:inherit; box-sizing:border-box }
.comment-input:focus  { border-color:var(--primary) }
.comment-img-preview  { position:relative; display:inline-block }
.comment-img-preview img { max-height:80px; border-radius:6px; display:block }
.img-remove           { position:absolute; top:-6px; left:-6px; background:var(--danger); border:none; border-radius:50%; width:18px; height:18px; display:flex; align-items:center; justify-content:center; cursor:pointer; color:#fff; padding:0 }
.compose-actions      { display:flex; flex-direction:column; gap:6px; align-items:center; flex-shrink:0 }
.compose-img-btn      { display:flex; align-items:center; justify-content:center; cursor:pointer; padding:6px 8px }
.comment-img          { max-width:100%; max-height:260px; border-radius:8px; margin-top:6px; cursor:zoom-in; display:block }
.lightbox             { position:fixed; inset:0; background:rgba(0,0,0,.85); display:flex; align-items:center; justify-content:center; z-index:9999; cursor:zoom-out; padding:16px; box-sizing:border-box }
.lightbox img         { max-width:100%; max-height:100%; border-radius:8px; object-fit:contain }
</style>
