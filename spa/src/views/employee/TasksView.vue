<template>
  <div class="page">
    <div class="page-hd"><h2>مهامي</h2></div>

    <div class="tabs">
      <button :class="{ on: tab === 'open' }"      @click="tab='open'">
        مفتوحة
        <span v-if="count('open')" class="tab-cnt">{{ count('open') }}</span>
      </button>
      <button :class="{ on: tab === 'submitted' }" @click="tab='submitted'">
        بانتظار المراجعة
        <span v-if="count('submitted')" class="tab-cnt">{{ count('submitted') }}</span>
      </button>
      <button :class="{ on: tab === 'closed' }"    @click="tab='closed'">مغلقة</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!filtered.length" class="empty-state">لا توجد مهام</div>
    <div v-else class="list">
      <div v-for="t in filtered" :key="t.id" class="list-row clickable" @click="viewTask(t)">
        <div class="list-info">
          <b>{{ t.title }}</b>
          <small>{{ t.due_day ? fDay(t.due_day) : 'بدون موعد' }}<span v-if="t.assigned_names" class="task-link"><span v-html="icon('users',11)" /> {{ t.assigned_names }}</span><span v-if="t.bb_sub_name||t.device_name" class="task-link"><span v-html="icon(t.bb_sub_name?'wifi':'network',11)" /> {{ t.bb_sub_name||t.device_name }}</span></small>
          <p v-if="t.details" class="task-body">{{ t.details }}</p>
        </div>
        <div style="display:flex;gap:6px;flex-shrink:0;align-items:center" @click.stop>
          <span class="badge" :class="priorityClass(t.priority)">{{ priorityLabel(t.priority) }}</span>
          <template v-if="t.status==='open'">
            <button class="btn primary sm" @click="openSubmit(t)">تسليم</button>
          </template>
          <template v-else-if="t.status==='submitted'">
            <span class="badge amber">بانتظار المراجعة</span>
          </template>
          <template v-else>
            <span class="badge green">مغلقة</span>
          </template>
        </div>
      </div>
    </div>

    <!-- Detail modal -->
    <div v-if="detail" class="modal-wrap in" @click.self="detail=null">
      <div class="modal" style="max-width:460px">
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
            <div class="tdr"><span>الموعد</span><span>{{ detail.due_day ? fDay(detail.due_day) : '—' }}</span></div>
            <div v-if="detail.created_at" class="tdr"><span>تاريخ الإنشاء</span><span>{{ fDT(detail.created_at) }}</span></div>
            <div v-if="detail.submitted_at" class="tdr"><span>تاريخ التسليم</span><span>{{ fDT(detail.submitted_at) }}</span></div>
            <div v-if="detail.closed_at" class="tdr"><span>تاريخ الإغلاق</span><span>{{ fDT(detail.closed_at) }}</span></div>
          </div>

          <div v-if="detail.details" class="task-detail-section">
            <div class="task-detail-sec-title">التفاصيل</div>
            <p class="task-detail-body">{{ detail.details }}</p>
          </div>

          <div v-if="detail.submit_note" class="task-detail-section">
            <div class="task-detail-sec-title">ملاحظتك عند التسليم</div>
            <p class="task-detail-body note-submit">{{ detail.submit_note }}</p>
          </div>

          <div v-if="detail.admin_note" class="task-detail-section">
            <div class="task-detail-sec-title">ملاحظة المدير</div>
            <p class="task-detail-body note-admin">{{ detail.admin_note }}</p>
          </div>

          <!-- Broadband subscriber data -->
          <div v-if="detail.bb_sub_id" class="task-detail-section">
            <div class="task-detail-sec-title">بيانات المشترك</div>
            <div class="entity-card bb">
              <div class="ec-row"><span>الاسم</span><span>{{ detail.bb_sub_name }}</span></div>
              <div v-if="detail.bb_sub_phone"   class="ec-row"><span>الهاتف</span><span>{{ detail.bb_sub_phone }}</span></div>
              <div v-if="detail.bb_sub_address" class="ec-row"><span>العنوان</span><span>{{ detail.bb_sub_address }}</span></div>
              <div v-if="detail.bb_sub_package" class="ec-row"><span>الباقة</span><span>{{ detail.bb_sub_package }}</span></div>
              <div v-if="detail.bb_sub_ip"      class="ec-row"><span>IP</span><span class="ltr">{{ detail.bb_sub_ip }}</span></div>
              <div v-if="detail.bb_sub_router"  class="ec-row"><span>الراوتر</span><span>{{ detail.bb_sub_router }}</span></div>
              <div v-if="detail.bb_sub_ssid"    class="ec-row"><span>WiFi SSID</span><span class="ltr">{{ detail.bb_sub_ssid }}</span></div>
              <div v-if="detail.bb_sub_wifi_pass" class="ec-row"><span>WiFi Password</span><span class="ltr">{{ detail.bb_sub_wifi_pass }}</span></div>
              <div v-if="detail.bb_sub_expires" class="ec-row"><span>ينتهي في</span><span>{{ fDay(detail.bb_sub_expires) }}</span></div>
              <div v-if="detail.bb_sub_notes"   class="ec-row"><span>ملاحظات</span><span>{{ detail.bb_sub_notes }}</span></div>
            </div>
          </div>

          <!-- Network device data -->
          <div v-if="detail.device_id" class="task-detail-section">
            <div class="task-detail-sec-title">بيانات الجهاز</div>
            <div class="entity-card device">
              <div class="ec-row"><span>الاسم</span><span>{{ detail.device_name }}</span></div>
              <div v-if="detail.device_type"     class="ec-row"><span>النوع</span><span>{{ detail.device_type }}</span></div>
              <div v-if="detail.device_brand||detail.device_model" class="ec-row"><span>الطراز</span><span>{{ [detail.device_brand, detail.device_model].filter(Boolean).join(' ') }}</span></div>
              <div v-if="detail.device_ip"       class="ec-row"><span>IP</span><span class="ltr">{{ detail.device_ip }}</span></div>
              <div v-if="detail.device_location" class="ec-row"><span>الموقع</span><span>{{ detail.device_location }}</span></div>
              <div v-if="detail.device_status"   class="ec-row"><span>الحالة</span><span>{{ detail.device_status }}</span></div>
              <div v-if="detail.device_notes"    class="ec-row"><span>ملاحظات</span><span>{{ detail.device_notes }}</span></div>
            </div>
          </div>

          <!-- Inventory -->
          <div class="task-detail-section">
            <div class="task-detail-sec-title">الأصناف المستخدمة من المخزون</div>
            <div v-if="withdrawalsLoading" class="comments-loading">جاري التحميل…</div>
            <template v-else>
              <div v-if="!withdrawals.length" class="comments-empty">لا توجد أصناف مسحوبة</div>
              <div v-for="w in withdrawals" :key="w.id" class="inv-row">
                <div class="inv-row-info">
                  <span class="inv-item-name">{{ w.item_name }}</span>
                  <span class="inv-item-meta">{{ w.qty }} {{ w.unit }}<span v-if="w.user_id !== auth.user?.id"> · {{ w.user_name }}</span></span>
                </div>
                <button v-if="w.user_id === auth.user?.id && detail.status !== 'closed'"
                  class="icon-btn danger" @click="removeWithdrawal(w)" v-html="icon('trash',14)" title="استرداد الصنف" />
              </div>
              <div v-if="detail.status !== 'closed'" class="inv-add-form">
                <select v-model="pickItem" class="filter-select inv-select">
                  <option :value="null" disabled>اختر صنفاً…</option>
                  <option v-for="it in inventoryItems" :key="it.id" :value="it">{{ it.name }} ({{ it.qty_in_stock }} {{ it.unit }})</option>
                </select>
                <input v-model.number="pickQty" type="number" min="1" class="inv-qty-input" placeholder="الكمية" />
                <button class="btn primary sm" @click="withdrawItem" :disabled="!pickItem || pickQty < 1 || withdrawing">
                  {{ withdrawing ? '…' : 'سحب' }}
                </button>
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
                <button class="btn primary sm" @click="postComment" :disabled="(!newComment.trim()&&!commentImage) || savingComment">
                  {{ savingComment ? '…' : 'إرسال' }}
                </button>
              </div>
            </div>
          </div>
        </div>
        <footer v-if="detail.status==='open' || detail.status==='submitted'" style="gap:8px">
          <button v-if="detail.status==='open'" class="btn primary" @click="() => { const t = detail; detail = null; openSubmit(t) }">
            تسليم المهمة
          </button>
          <button v-if="detail.status==='submitted' && detail.submitted_by_user_id === auth.user?.id" class="btn" @click="unsubmitFromDetail" :disabled="saving">
            <span v-html="icon('refresh',15)" /> إلغاء التسليم
          </button>
        </footer>
      </div>
    </div>

    <!-- Image lightbox -->
    <div v-if="lightbox" class="lightbox" @click="lightbox=null">
      <img :src="lightbox" />
    </div>

    <!-- Submit note modal -->
    <div v-if="submitTarget" class="modal-wrap in" @click.self="submitTarget=null">
      <div class="modal">
        <header>
          <h3>تسليم المهمة</h3>
          <button class="icon-btn" @click="submitTarget=null" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <p style="margin:0 0 12px;font-weight:600">{{ submitTarget.title }}</p>
          <div class="form">
            <label>ملاحظة (اختياري)<textarea v-model="submitNote" rows="3" placeholder="أضف ملاحظة عند التسليم…" /></label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="submitTask" :disabled="saving">{{ saving ? 'جاري…' : 'تسليم' }}</button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fDay, fDT } from '../../composables/format'
import { toast, fail } from '../../composables/toast'
import { useAuthStore } from '../../stores/auth'

const { api } = useApi()
const auth = useAuthStore()
const loading       = ref(true)
const saving        = ref(false)
const tab           = ref('open')
const rows          = ref([])
const submitTarget  = ref(null)
const submitNote    = ref('')
const detail        = ref(null)
const comments      = ref([])
const commentsLoading = ref(false)
const newComment    = ref('')
const commentImage  = ref(null)
const savingComment = ref(false)
const lightbox      = ref(null)
const withdrawals   = ref([])
const withdrawalsLoading = ref(false)
const inventoryItems = ref([])
const pickItem      = ref(null)
const pickQty       = ref(1)
const withdrawing   = ref(false)

const filtered = computed(() => rows.value.filter(t => t.status === tab.value))
const count    = (s) => rows.value.filter(t => t.status === s).length

function priorityClass(p) { return { high: 'red', normal: 'blue', low: 'amber' }[p] || 'blue' }
function priorityLabel(p) { return { high: 'أولوية عالية', normal: 'عادية', low: 'منخفضة' }[p] || p }
function statusClass(s)   { return { open: 'blue', submitted: 'amber', closed: 'green' }[s] || '' }
function statusLabel(s)   { return { open: 'مفتوحة', submitted: 'بانتظار المراجعة', closed: 'مغلقة' }[s] || s }

async function viewTask(t) {
  detail.value = t
  comments.value      = []
  withdrawals.value   = []
  pickItem.value      = null
  pickQty.value       = 1
  newComment.value    = ''
  commentImage.value  = null
  commentsLoading.value     = true
  withdrawalsLoading.value  = true
  try {
    const [commentRes, withdrawalRes] = await Promise.all([
      api(`/tasks/${t.id}/comments`),
      api(`/tasks/${t.id}/withdrawals`),
    ])
    comments.value    = commentRes.comments || []
    withdrawals.value = withdrawalRes.rows  || []
    if (t.status !== 'closed' && !inventoryItems.value.length) {
      const invRes = await api('/inventory/items')
      inventoryItems.value = invRes.rows || []
    }
  } catch (e) { /* silent */ }
  finally {
    commentsLoading.value    = false
    withdrawalsLoading.value = false
  }
}

async function withdrawItem() {
  if (!pickItem.value || pickQty.value < 1) return
  withdrawing.value = true
  try {
    await api('/inventory/withdraw', {
      method: 'POST',
      data: { item_id: pickItem.value.id, qty: pickQty.value, task_id: detail.value.id },
    })
    toast(`تم سحب ${pickQty.value} ${pickItem.value.unit} من ${pickItem.value.name}`)
    pickItem.value  = null
    pickQty.value   = 1
    const [withdrawalRes, invRes] = await Promise.all([
      api(`/tasks/${detail.value.id}/withdrawals`),
      api('/inventory/items'),
    ])
    withdrawals.value    = withdrawalRes.rows || []
    inventoryItems.value = invRes.rows || []
  } catch (e) { fail(e) }
  finally { withdrawing.value = false }
}

async function removeWithdrawal(w) {
  if (!confirm(`استرداد "${w.item_name}" (${w.qty} ${w.unit}) للمخزون؟`)) return
  try {
    await api(`/tasks/${detail.value.id}/withdrawals/${w.id}`, { method: 'DELETE' })
    withdrawals.value = withdrawals.value.filter(x => x.id !== w.id)
    toast('تم الاسترداد')
    const invRes = await api('/inventory/items')
    inventoryItems.value = invRes.rows || []
  } catch (e) { fail(e) }
}

function openSubmit(t) {
  submitTarget.value = t
  submitNote.value = ''
}

async function load() {
  loading.value = true
  try { rows.value = (await api('/me/tasks')).rows || [] }
  catch (e) { fail(e) }
  finally { loading.value = false }
}

async function submitTask() {
  saving.value = true
  try {
    await api(`/tasks/${submitTarget.value.id}/submit`, { method: 'POST', data: { note: submitNote.value } })
    toast('أحسنت! تم تسليم المهمة')
    submitTarget.value = null
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function unsubmit(t) {
  try {
    await api(`/tasks/${t.id}/unsubmit`, { method: 'POST' })
    toast('تم إلغاء التسليم')
    load()
  } catch (e) { fail(e) }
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
    comments.value = (await api(`/tasks/${detail.value.id}/comments`)).comments || []
  } catch (e) { fail(e) }
  finally { savingComment.value = false }
}

async function unsubmitFromDetail() {
  saving.value = true
  try {
    await api(`/tasks/${detail.value.id}/unsubmit`, { method: 'POST' })
    toast('تم إلغاء التسليم')
    detail.value = null
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.task-body            { margin: 4px 0 0; font-size: 13px; color: var(--muted); white-space: pre-line; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical }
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
.task-link   { margin-right: 8px; color: var(--primary); font-size: 11px; display: inline-flex; align-items: center; gap: 2px }
.entity-card { border-radius: 10px; overflow: hidden; border: 1px solid var(--line); margin-top: 4px }
.entity-card.bb     { border-color: color-mix(in srgb, var(--primary) 35%, transparent) }
.entity-card.device { border-color: color-mix(in srgb, var(--ok) 35%, transparent) }
.ec-row      { display: flex; justify-content: space-between; align-items: flex-start; padding: 7px 12px; border-bottom: 1px solid var(--line); font-size: 13px; gap: 12px }
.ec-row:last-child { border-bottom: none }
.ec-row span:first-child { color: var(--muted); flex-shrink: 0; min-width: 90px }
.ec-row span:last-child  { font-weight: 600; text-align: left; word-break: break-all }
.ltr { direction: ltr; display: inline-block }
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
/* Inventory */
.inv-row            { display:flex; justify-content:space-between; align-items:center; background:var(--surface-2); border-radius:8px; padding:7px 10px; margin-bottom:6px }
.inv-row-info       { display:flex; flex-direction:column; gap:2px; min-width:0 }
.inv-item-name      { font-size:13px; font-weight:600; color:var(--ink) }
.inv-item-meta      { font-size:11px; color:var(--muted) }
.inv-add-form       { display:flex; gap:6px; align-items:center; margin-top:8px; flex-wrap:wrap }
.inv-select         { flex:1 1 160px; min-width:0 }
.inv-qty-input      { width:70px; border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px; outline:none; flex-shrink:0 }
.inv-qty-input:focus { border-color:var(--primary) }
</style>
