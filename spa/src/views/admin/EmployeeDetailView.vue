<template>
  <div class="page">
    <!-- Header -->
    <div class="page-hd" style="gap:10px;flex-wrap:wrap">
      <button class="btn sm" @click="router.push({name:'emps'})" v-html="icon('arrow-right',16)" />
      <h2 style="flex:1;min-width:0">{{ emp?.name || 'بيانات الموظف' }}</h2>
      <template v-if="emp">
        <button class="btn sm" @click="openEdit" v-html="icon('edit',16)" />
        <button
          class="btn sm"
          :class="emp.active ? 'danger-soft' : 'primary'"
          @click="toggleActive"
        >{{ emp.active ? 'إيقاف' : 'تفعيل' }}</button>
      </template>
    </div>

    <!-- No employee selected -->
    <div v-if="!empId" class="empty" style="padding:60px 0">
      <span>اختر موظفاً من قائمة الموظفين</span>
    </div>

    <!-- Loading -->
    <div v-else-if="loading" class="empty" style="padding:60px 0"><span>جاري التحميل…</span></div>

    <!-- Content -->
    <template v-else-if="emp">
      <!-- Profile card -->
      <div class="emp-profile">
        <div class="emp-av-wrap" @click="triggerAvatar" :title="'تغيير الصورة'">
          <img v-if="emp.avatar" :src="emp.avatar" class="emp-av emp-av-img" :alt="emp.name[0]" />
          <div v-else class="emp-av" :class="avTint">{{ emp.name[0] }}</div>
          <div class="emp-av-overlay" :class="{ uploading: avatarUploading }">
            <span v-if="avatarUploading">…</span>
            <span v-else v-html="icon('camera',15)" />
          </div>
        </div>
        <input ref="avatarInput" type="file" accept="image/jpeg,image/png,image/webp" style="display:none" @change="onAvatarChange" />
        <div class="emp-info">
          <div class="emp-name">{{ emp.name }}</div>
          <div class="emp-sub">{{ emp.job_title || '—' }}</div>
          <div class="emp-badges">
            <span v-if="emp.dept_name" class="badge" :style="`background:${emp.dept_color}22;color:${emp.dept_color}`">{{ emp.dept_name }}</span>
            <span v-if="emp.role_name" class="badge grey">{{ emp.role_name }}</span>
            <span class="badge" :class="emp.active ? 'green' : 'red'">{{ emp.active ? 'نشط' : 'موقوف' }}</span>
          </div>
        </div>
      </div>

      <!-- KPI strip -->
      <div class="kpi-strip">
        <div class="kpi-tile">
          <span class="kpi-lbl">المهام المفتوحة</span>
          <span class="kpi-num" :class="kpis.open_tasks > 0 ? 'warn' : ''">{{ kpis.open_tasks }}</span>
        </div>
        <div class="kpi-tile">
          <span class="kpi-lbl">حضور الشهر</span>
          <span class="kpi-num">{{ kpis.attendance_month }}</span>
        </div>
        <div class="kpi-tile">
          <span class="kpi-lbl">إجازات مقبولة</span>
          <span class="kpi-num">{{ kpis.approved_leaves }}</span>
        </div>
        <div class="kpi-tile">
          <span class="kpi-lbl">راتب الشهر (₪)</span>
          <span class="kpi-num ok">{{ kpis.salary_net > 0 ? fNum(kpis.salary_net) : '—' }}</span>
        </div>
        <div class="kpi-tile">
          <span class="kpi-lbl">مع الشركة</span>
          <span class="kpi-num" style="font-size:15px">{{ tenure }}</span>
        </div>
      </div>

      <!-- Tabs -->
      <nav class="tab-bar">
        <button v-for="t in TABS" :key="t.key" :class="{ on: tab === t.key }" @click="tab = t.key">
          {{ t.label }}
          <span v-if="t.count" class="tab-cnt">{{ t.count }}</span>
        </button>
      </nav>

      <!-- Tab: بيانات شخصية -->
      <div v-if="tab === 'info'" class="info-grid">
        <div class="info-sec">
          <div class="info-sec-title">معلومات الاتصال</div>
          <div class="info-row"><span class="info-lbl">الجوال</span><span class="info-val">{{ emp.phone || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">البريد الإلكتروني</span><span class="info-val">{{ emp.email || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">رقم الهوية</span><span class="info-val">{{ emp.id_number || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">العنوان</span><span class="info-val">{{ emp.address || '—' }}</span></div>
        </div>
        <div class="info-sec">
          <div class="info-sec-title">معلومات الوظيفة</div>
          <div class="info-row"><span class="info-lbl">المسمى الوظيفي</span><span class="info-val">{{ emp.job_title || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">القسم</span><span class="info-val">{{ emp.dept_name || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">الدور</span><span class="info-val">{{ emp.role_name || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">تاريخ التعيين</span><span class="info-val">{{ emp.start_date ? fDay(emp.start_date) : '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">الراتب الأساسي</span><span class="info-val"><b>{{ fMoney(emp.base_salary) }}</b> / شهر</span></div>
          <div class="info-row"><span class="info-lbl">المدير المباشر</span><span class="info-val">{{ emp.manager_name || '—' }}</span></div>
        </div>
        <div class="info-sec">
          <div class="info-sec-title">بيانات الدفع</div>
          <div class="info-row"><span class="info-lbl">طريقة الدفع</span><span class="info-val">{{ PAYOUT[emp.payout_type] || emp.payout_type || '—' }}</span></div>
          <div class="info-row" v-if="emp.bank_name"><span class="info-lbl">البنك</span><span class="info-val">{{ emp.bank_name }}</span></div>
          <div class="info-row" v-if="emp.bank_account"><span class="info-lbl">رقم الحساب</span><span class="info-val dir-ltr">{{ emp.bank_account }}</span></div>
          <div class="info-row" v-if="emp.bank_iban"><span class="info-lbl">IBAN</span><span class="info-val dir-ltr">{{ emp.bank_iban }}</span></div>
          <div class="info-row" v-if="emp.wallet_number"><span class="info-lbl">رقم المحفظة</span><span class="info-val">{{ emp.wallet_number }}</span></div>
        </div>
        <div v-if="emp.notes" class="info-sec" style="grid-column:1/-1">
          <div class="info-sec-title">ملاحظات</div>
          <p style="margin:0;white-space:pre-line;color:var(--muted)">{{ emp.notes }}</p>
        </div>
      </div>

      <!-- Tab: الحضور -->
      <div v-else-if="tab === 'attendance'">
        <div v-if="!attendance.length" class="empty">لا توجد سجلات حضور</div>
        <div v-else class="att-table">
          <div class="att-head">
            <span>اليوم</span><span>الدخول</span><span>الخروج</span><span>المدة</span>
          </div>
          <div v-for="a in attendance" :key="a.id" class="att-row" :class="attClass(a)">
            <span>{{ fDay(a.day) }}</span>
            <span>{{ fTime(a.check_in) }}</span>
            <span>{{ a.check_out ? fTime(a.check_out) : '—' }}</span>
            <span>{{ a.check_out ? fDur(a.check_out - a.check_in) : '—' }}</span>
          </div>
        </div>
      </div>

      <!-- Tab: المهام -->
      <div v-else-if="tab === 'tasks'">
        <div v-if="!tasks.length" class="empty">لا توجد مهام</div>
        <div v-else class="list" style="margin-top:0">
          <div v-for="t in tasks" :key="t.id" class="li clickable" @click="viewTask(t)">
            <div class="li-main">
              <b>{{ t.title }}</b>
              <span>{{ t.due_day ? fDay(t.due_day) : '' }}</span>
            </div>
            <div style="display:flex;gap:6px;align-items:center">
              <span class="badge" :class="priorityCls(t.priority)">{{ priorityLabel(t.priority) }}</span>
              <span class="badge" :class="statusCls(t.status)">{{ statusLabel(t.status) }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab: الرواتب -->
      <div v-else-if="tab === 'salaries'">
        <div v-if="!salaries.length" class="empty">لا توجد سجلات رواتب</div>
        <div v-else class="sal-table">
          <div class="sal-head">
            <span>الشهر</span><span>الأساسي</span><span>الإضافي</span><span>المكافأة</span><span>الخصومات</span><span>الصافي</span><span>الحالة</span>
          </div>
          <div v-for="s in salaries" :key="s.id" class="sal-row">
            <span>{{ fMonth(s.month) }}</span>
            <span>{{ fNum(s.base) }}</span>
            <span>{{ s.overtime_pay > 0 ? '+' + fNum(s.overtime_pay) : '—' }}</span>
            <span>{{ s.bonus > 0 ? '+' + fNum(s.bonus) : '—' }}</span>
            <span style="color:var(--danger)">{{ s.deductions > 0 ? '−' + fNum(s.deductions) : '—' }}</span>
            <span style="font-weight:700">{{ fNum(s.net) }}</span>
            <span class="badge" :class="s.received_at ? 'green' : 'orange'">{{ s.received_at ? 'مستلم' : 'مدفوع' }}</span>
          </div>
        </div>
      </div>

      <!-- Tab: الإجازات -->
      <div v-else-if="tab === 'leaves'">
        <div v-if="!leaves.length" class="empty">لا توجد طلبات إجازة</div>
        <div v-else class="list" style="margin-top:0">
          <div v-for="l in leaves" :key="l.id" class="li">
            <div class="li-main">
              <b>{{ leaveTypeLabel(l.type) }} — {{ l.days }} {{ l.days === 1 ? 'يوم' : 'أيام' }}</b>
              <span>{{ fDay(l.from_day) }} – {{ fDay(l.to_day) }}</span>
            </div>
            <span class="badge" :class="leaveStatusCls(l.status)">{{ leaveStatusLabel(l.status) }}</span>
          </div>
        </div>
      </div>

      <!-- Tab: الوردية -->
      <div v-else-if="tab === 'shifts'" class="shifts-wrap">
        <div v-if="shiftsLoading" class="empty">جاري التحميل…</div>
        <template v-else>
          <div class="shifts-grid">
            <div v-for="d in shiftDays" :key="d.n" class="shift-row" :class="{ 'shift-active': d.on }">
              <label class="shift-day-check">
                <input type="checkbox" v-model="d.on" />
                <span class="shift-day-name">{{ d.label }}</span>
              </label>
              <div v-if="d.on" class="shift-times">
                <div class="shift-time-group">
                  <span class="shift-time-lbl">الحضور</span>
                  <input type="time" v-model="d.start" class="shift-time" />
                </div>
                <span class="shift-sep">→</span>
                <div class="shift-time-group">
                  <span class="shift-time-lbl">الانصراف</span>
                  <input type="time" v-model="d.end" class="shift-time" />
                </div>
              </div>
              <span v-else class="shift-off">عطلة</span>
            </div>
          </div>
          <div style="display:flex;justify-content:flex-end;margin-top:14px">
            <button class="btn primary" @click="saveShifts" :disabled="shiftsSaving">
              {{ shiftsSaving ? 'جاري…' : 'حفظ الوردية' }}
            </button>
          </div>
        </template>
      </div>
    </template>

    <!-- Task detail modal -->
    <Teleport to="body">
      <div v-if="taskDetail" class="modal-wrap in" @click.self="taskDetail=null">
        <div class="modal" style="max-width:480px">
          <header>
            <h3>تفاصيل المهمة</h3>
            <button class="icon-btn" @click="taskDetail=null" v-html="icon('close',22)" />
          </header>
          <div class="modal-body">
            <div class="task-detail-title">{{ taskDetail.title }}</div>
            <div class="task-detail-meta">
              <span class="badge" :class="statusCls(taskDetail.status)">{{ statusLabel(taskDetail.status) }}</span>
              <span class="badge" :class="priorityCls(taskDetail.priority)">{{ priorityLabel(taskDetail.priority) }}</span>
            </div>
            <div class="task-detail-rows">
              <div class="tdr"><span>الموظفون</span><span>{{ taskDetail.assigned_names || taskDetail.name || '—' }}</span></div>
              <div class="tdr"><span>الموعد</span><span>{{ taskDetail.due_day ? fDay(taskDetail.due_day) : '—' }}</span></div>
              <div v-if="taskDetail.bb_sub_name" class="tdr"><span>مشترك برودباند</span><span>{{ taskDetail.bb_sub_name }}</span></div>
              <div v-if="taskDetail.device_name"  class="tdr"><span>الجهاز</span><span>{{ taskDetail.device_name }}</span></div>
              <div v-if="taskDetail.created_at"   class="tdr"><span>تاريخ الإنشاء</span><span>{{ fDT(taskDetail.created_at) }}</span></div>
              <div v-if="taskDetail.submitted_at" class="tdr"><span>تاريخ التسليم</span><span>{{ fDT(taskDetail.submitted_at) }}</span></div>
              <div v-if="taskDetail.closed_at"    class="tdr"><span>تاريخ الإغلاق</span><span>{{ fDT(taskDetail.closed_at) }}</span></div>
            </div>
            <div v-if="taskDetail.details" class="task-detail-section">
              <div class="task-detail-sec-title">التفاصيل</div>
              <p class="task-detail-body">{{ taskDetail.details }}</p>
            </div>
            <div v-if="taskDetail.submit_note" class="task-detail-section">
              <div class="task-detail-sec-title">ملاحظة التسليم</div>
              <p class="task-detail-body note-submit">{{ taskDetail.submit_note }}</p>
            </div>
            <div v-if="taskDetail.admin_note" class="task-detail-section">
              <div class="task-detail-sec-title">ملاحظة الإدارة</div>
              <p class="task-detail-body note-admin">{{ taskDetail.admin_note }}</p>
            </div>
            <!-- Comments -->
            <div class="task-detail-section">
              <div class="task-detail-sec-title">التعليقات</div>
              <div v-if="tdCommentsLoading" style="font-size:13px;color:var(--muted)">جاري التحميل…</div>
              <template v-else>
                <div v-if="!tdComments.length" style="font-size:13px;color:var(--muted);padding:4px 0">لا توجد تعليقات</div>
                <div v-for="c in tdComments" :key="c.id" class="comment-item">
                  <div class="comment-header">
                    <span class="comment-author">{{ c.user_name }}</span>
                    <span class="comment-time">{{ fDT(c.created_at) }}</span>
                  </div>
                  <p v-if="c.body" class="comment-body">{{ c.body }}</p>
                  <img v-if="c.image" :src="c.image" class="comment-img" @click="tdLightbox=c.image" />
                </div>
              </template>
              <div class="comment-compose">
                <div class="comment-input-wrap">
                  <textarea v-model="tdNewComment" rows="2" placeholder="أضف تعليقاً…" class="comment-input" />
                  <div v-if="tdCommentImage" class="comment-img-preview">
                    <img :src="tdCommentImage" />
                    <button class="img-remove" @click="tdCommentImage=null" v-html="icon('close',12)" />
                  </div>
                </div>
                <div class="compose-actions">
                  <label class="btn sm compose-img-btn" title="إرفاق صورة">
                    <span v-html="icon('image',16)" />
                    <input type="file" accept="image/*" style="display:none" @change="pickTdImage" />
                  </label>
                  <button class="btn primary sm" @click="postTdComment"
                    :disabled="(!tdNewComment.trim()&&!tdCommentImage) || tdSavingComment">
                    {{ tdSavingComment ? '…' : 'إرسال' }}
                  </button>
                </div>
              </div>
            </div>
          </div>
          <footer style="gap:8px">
            <button v-if="taskDetail.status!=='closed'" class="btn primary" @click="closeTask" :disabled="tdSaving">
              <span v-html="icon('check',16)" /> إغلاق
            </button>
            <button v-if="taskDetail.status==='closed'" class="btn" @click="reopenTask" :disabled="tdSaving">
              <span v-html="icon('refresh',16)" /> إعادة فتح
            </button>
          </footer>
        </div>
      </div>
    </Teleport>

    <!-- Task image lightbox -->
    <div v-if="tdLightbox" class="lightbox" @click="tdLightbox=null">
      <img :src="tdLightbox" />
    </div>

    <!-- Edit modal -->
    <Teleport to="body">
      <div v-if="showEdit" class="modal-wrap in" @click.self="showEdit=false">
        <div class="modal" style="max-width:520px">
          <header>
            <h3>تعديل بيانات الموظف</h3>
            <button class="icon-btn" @click="showEdit=false" v-html="icon('close',22)" />
          </header>
          <div class="modal-body">
            <div class="form">
              <div class="edit-sec">معلومات أساسية</div>
              <div class="cols">
                <label>الاسم<input v-model="editForm.name" /></label>
                <label>الجوال<input v-model="editForm.phone" inputmode="tel" /></label>
              </div>
              <label>البريد الإلكتروني<input v-model="editForm.email" type="email" inputmode="email" placeholder="اختياري" /></label>
              <div class="cols">
                <label>المسمى الوظيفي<input v-model="editForm.job_title" /></label>
                <label>القسم
                  <select v-model="editForm.department_id">
                    <option value="">— اختر —</option>
                    <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
                  </select>
                </label>
              </div>
              <div class="cols">
                <label>الدور
                  <select v-model="editForm.role_id">
                    <option value="">— بلا دور —</option>
                    <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
                  </select>
                </label>
                <label>المدير المباشر
                  <select v-model="editForm.manager_id">
                    <option value="">— بلا مدير —</option>
                    <option v-for="m in managers" :key="m.id" :value="m.id">{{ m.name }}</option>
                  </select>
                </label>
              </div>

              <div class="edit-sec">الراتب والتعيين</div>
              <div class="cols">
                <label>الراتب الأساسي (₪)<input v-model.number="editForm.base_salary" type="number" min="0" /></label>
                <label>تاريخ التعيين<input v-model="editForm.start_date" type="date" /></label>
              </div>

              <div class="edit-sec">بيانات الدفع</div>
              <label>طريقة الدفع
                <select v-model="editForm.payout_type" @change="onPayoutChange">
                  <option value="cash">نقداً</option>
                  <option value="bank">حساب بنكي</option>
                  <option value="jawwal">محفظة جوال</option>
                  <option value="palpay">محفظة بال باي</option>
                </select>
              </label>
              <template v-if="editForm.payout_type === 'bank'">
                <div class="cols">
                  <label>اسم البنك<input v-model="editForm.bank_name" /></label>
                  <label>رقم الحساب<input v-model="editForm.bank_account" dir="ltr" /></label>
                </div>
                <label>رقم IBAN<input v-model="editForm.bank_iban" dir="ltr" /></label>
              </template>
              <label v-if="editForm.payout_type === 'jawwal' || editForm.payout_type === 'palpay'">
                رقم المحفظة<input v-model="editForm.wallet_number" />
              </label>

              <div class="edit-sec">معلومات شخصية</div>
              <div class="cols">
                <label>رقم الهوية<input v-model="editForm.id_number" /></label>
                <label>العنوان<input v-model="editForm.address" /></label>
              </div>
              <label>ملاحظات<textarea v-model="editForm.notes" rows="2" /></label>

              <div class="edit-sec">تغيير كلمة المرور</div>
              <label>كلمة مرور جديدة (اتركه فارغاً للإبقاء)
                <input v-model="editForm.password" type="password" autocomplete="new-password" />
              </label>
            </div>
          </div>
          <footer>
            <button class="btn" @click="showEdit=false">إلغاء</button>
            <button class="btn primary" @click="saveEdit" :disabled="saving">{{ saving ? 'جاري…' : 'حفظ' }}</button>
          </footer>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fTime, fDay, fDur, fNum, fMoney, fMonth, fDT, PAYOUT } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const route  = useRoute()
const router = useRouter()
const { api } = useApi()
const empId   = computed(() => Number(route.params.id) || null)

const loading        = ref(false)
const saving         = ref(false)
const showEdit       = ref(false)
const avatarInput    = ref(null)
const avatarUploading = ref(false)
const emp        = ref(null)
const kpis       = ref({ open_tasks: 0, attendance_month: 0, approved_leaves: 0, salary_net: 0 })
const attendance = ref([])
const tasks      = ref([])
const salaries   = ref([])
const leaves     = ref([])
const departments= ref([])
const roles      = ref([])
const managers   = ref([])

// Task detail state
const taskDetail       = ref(null)
const tdComments       = ref([])
const tdCommentsLoading = ref(false)
const tdNewComment     = ref('')
const tdCommentImage   = ref(null)
const tdSavingComment  = ref(false)
const tdSaving         = ref(false)
const tdLightbox       = ref(null)

const tab = ref('info')
const TABS = computed(() => [
  { key: 'info',       label: 'بيانات شخصية' },
  { key: 'attendance', label: 'الحضور',  count: attendance.value.length },
  { key: 'tasks',      label: 'المهام',  count: tasks.value.length },
  { key: 'salaries',   label: 'الرواتب', count: salaries.value.length },
  { key: 'leaves',     label: 'الإجازات',count: leaves.value.length },
  { key: 'shifts',     label: 'الوردية' },
])

const AV_TINTS = ['blue','green','teal','indigo','amber']
const avTint = computed(() => {
  const name = emp.value?.name || ''
  let h = 0; for (const c of name) h = (h * 31 + c.charCodeAt(0)) >>> 0
  return AV_TINTS[h % AV_TINTS.length]
})

const tenure = computed(() => {
  if (!emp.value?.start_date) return '—'
  const days = Math.floor((Date.now() - new Date(emp.value.start_date + 'T00:00:00Z')) / 86400000)
  if (days < 30)  return days + ' يوم'
  if (days < 365) return Math.floor(days / 30) + ' شهر'
  const y = Math.floor(days / 365); const m = Math.floor((days % 365) / 30)
  return y + ' سنة' + (m ? ' و' + m + ' شهر' : '')
})

// Shifts state (must be declared before load())
const DAY_NAMES = ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت']
const shiftsLoading = ref(false)
const shiftsSaving  = ref(false)
const shiftsLoaded  = ref(false)
const shiftDays = ref(
  DAY_NAMES.map((label, n) => ({ n, label, on: false, start: '08:00', end: '16:00' }))
)

async function load() {
  if (!empId.value) return
  loading.value = true
  shiftsLoaded.value = false
  shiftDays.value = DAY_NAMES.map((label, n) => ({ n, label, on: false, start: '08:00', end: '16:00' }))
  try {
    const r   = await api(`/admin/employees/${empId.value}`)
    emp.value        = r.user
    kpis.value       = r.kpis       || {}
    attendance.value = r.attendance || []
    tasks.value      = r.tasks      || []
    salaries.value   = r.salaries   || []
    leaves.value     = r.leaves     || []
  } catch (e) { fail(e) }
  finally { loading.value = false }
}

async function loadLists() {
  try {
    const [d, r, e] = await Promise.all([
      api('/admin/departments'),
      api('/admin/roles'),
      api('/admin/employees'),
    ])
    departments.value = d.rows || []
    roles.value       = r.rows || []
    managers.value    = (e.rows || []).filter(x => x.id !== empId.value)
  } catch {}
}

const editForm = ref({})
function openEdit() {
  editForm.value = {
    name:          emp.value.name           || '',
    phone:         emp.value.phone          || '',
    email:         emp.value.email          || '',
    job_title:     emp.value.job_title      || '',
    department_id: emp.value.department_id  || '',
    role_id:       emp.value.role_id        || '',
    manager_id:    emp.value.manager_id     || '',
    base_salary:   emp.value.base_salary    || 0,
    start_date:    emp.value.start_date     || '',
    payout_type:   emp.value.payout_type    || 'cash',
    bank_name:     emp.value.bank_name      || '',
    bank_account:  emp.value.bank_account   || '',
    bank_iban:     emp.value.bank_iban      || '',
    wallet_number: emp.value.wallet_number  || '',
    id_number:     emp.value.id_number      || '',
    address:       emp.value.address        || '',
    notes:         emp.value.notes          || '',
    password:      '',
  }
  loadLists()
  showEdit.value = true
}

function onPayoutChange() {
  if (editForm.value.payout_type !== 'bank') {
    editForm.value.bank_name = editForm.value.bank_account = editForm.value.bank_iban = ''
  }
  if (editForm.value.payout_type !== 'jawwal' && editForm.value.payout_type !== 'palpay') {
    editForm.value.wallet_number = ''
  }
}

async function saveEdit() {
  saving.value = true
  try {
    const data = { ...editForm.value }
    if (!data.password) delete data.password
    await api(`/admin/employees/${empId.value}`, { method: 'PUT', data })
    toast('تم الحفظ')
    showEdit.value = false
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

function triggerAvatar() { avatarInput.value?.click() }

async function onAvatarChange(e) {
  const file = e.target.files?.[0]
  if (!file) return
  avatarUploading.value = true
  try {
    const base64 = await new Promise((res, rej) => {
      const r = new FileReader()
      r.onload  = ev => res(ev.target.result)
      r.onerror = rej
      r.readAsDataURL(file)
    })
    const result = await api(`/admin/employees/${empId.value}/avatar`, { method: 'POST', data: { avatar: base64 } })
    emp.value.avatar = result.avatar
    toast('تم تحديث الصورة')
  } catch (err) { fail(err) }
  finally { avatarUploading.value = false; e.target.value = '' }
}

async function toggleActive() {
  const newState = !emp.value.active
  try {
    await api(`/admin/employees/${empId.value}/active`, { method: 'POST', data: { active: newState } })
    emp.value.active = newState
    toast(newState ? 'تم تفعيل الموظف' : 'تم إيقاف الموظف')
  } catch (e) { fail(e) }
}

async function loadShifts() {
  if (shiftsLoaded.value) return
  shiftsLoading.value = true
  try {
    const r = await api(`/admin/employees/${empId.value}/shifts`)
    const map = {}
    for (const s of r.shifts || []) map[s.day] = s
    shiftDays.value = DAY_NAMES.map((label, n) => ({
      n,
      label,
      on:    !!map[n],
      start: map[n]?.start_time || '08:00',
      end:   map[n]?.end_time   || '16:00',
    }))
    shiftsLoaded.value = true
  } catch (e) { fail(e) }
  finally { shiftsLoading.value = false }
}

async function saveShifts() {
  shiftsSaving.value = true
  try {
    const shifts = shiftDays.value
      .filter(d => d.on)
      .map(d => ({ day: d.n, start_time: d.start, end_time: d.end }))
    await api(`/admin/employees/${empId.value}/shifts`, { method: 'POST', data: { shifts } })
    toast('تم حفظ الوردية')
  } catch (e) { fail(e) }
  finally { shiftsSaving.value = false }
}

async function viewTask(t) {
  taskDetail.value      = t
  tdComments.value      = []
  tdNewComment.value    = ''
  tdCommentImage.value  = null
  tdCommentsLoading.value = true
  try { tdComments.value = (await api(`/tasks/${t.id}/comments`)).comments || [] }
  catch {}
  finally { tdCommentsLoading.value = false }
}

function pickTdImage(e) {
  const file = e.target.files?.[0]
  if (!file) return
  const reader = new FileReader()
  reader.onload = ev => { tdCommentImage.value = ev.target.result }
  reader.readAsDataURL(file)
  e.target.value = ''
}

async function postTdComment() {
  if (!tdNewComment.value.trim() && !tdCommentImage.value) return
  tdSavingComment.value = true
  try {
    await api(`/tasks/${taskDetail.value.id}/comments`, {
      method: 'POST',
      data: { body: tdNewComment.value, image: tdCommentImage.value || undefined },
    })
    tdNewComment.value   = ''
    tdCommentImage.value = null
    tdComments.value = (await api(`/tasks/${taskDetail.value.id}/comments`)).comments || []
  } catch (e) { fail(e) }
  finally { tdSavingComment.value = false }
}

async function closeTask() {
  tdSaving.value = true
  try {
    await api(`/admin/tasks/${taskDetail.value.id}/close`, { method: 'POST' })
    taskDetail.value.status = 'closed'
    tasks.value = tasks.value.map(t => t.id === taskDetail.value.id ? { ...t, status: 'closed' } : t)
    kpis.value.open_tasks = Math.max(0, (kpis.value.open_tasks || 0) - 1)
    toast('تم إغلاق المهمة')
  } catch (e) { fail(e) }
  finally { tdSaving.value = false }
}

async function reopenTask() {
  tdSaving.value = true
  try {
    await api(`/admin/tasks/${taskDetail.value.id}/reopen`, { method: 'POST' })
    taskDetail.value.status = 'open'
    tasks.value = tasks.value.map(t => t.id === taskDetail.value.id ? { ...t, status: 'open' } : t)
    kpis.value.open_tasks = (kpis.value.open_tasks || 0) + 1
    toast('تمت إعادة الفتح')
  } catch (e) { fail(e) }
  finally { tdSaving.value = false }
}

watch(tab, v => { if (v === 'shifts') loadShifts() })

// Attendance helpers
function attClass(a) {
  if (!a.check_out) return 'att-pending'
  const hrs = (a.check_out - a.check_in) / 3600000
  return hrs >= 7.5 ? 'att-ok' : 'att-short'
}

// Task helpers
const statusCls   = s => ({ open:'blue', submitted:'orange', closed:'green' }[s] || 'grey')
const statusLabel = s => ({ open:'مفتوحة', submitted:'مرسلة', closed:'مغلقة' }[s] || s)
const priorityCls = p => ({ high:'red', normal:'grey', low:'muted' }[p] || 'grey')
const priorityLabel = p => ({ high:'عاجل', normal:'عادي', low:'منخفض' }[p] || p)

// Leave helpers
const leaveTypeLabel  = t => ({ annual:'سنوية', sick:'مرضية', emergency:'طارئة', unpaid:'بلا راتب' }[t] || t)
const leaveStatusCls  = s => ({ pending:'orange', approved:'green', rejected:'red' }[s] || 'grey')
const leaveStatusLabel = s => ({ pending:'قيد الانتظار', approved:'مقبولة', rejected:'مرفوضة' }[s] || s)

watch(empId, (v) => { if (v) load(); else router.push({ name: 'emps' }) }, { immediate: true })
</script>

<style scoped>
/* Profile */
.emp-profile { display:flex; align-items:center; gap:16px; padding:18px; background:var(--surface); border:1px solid var(--line); border-radius:16px; margin-bottom:14px; }
.emp-av-wrap { position:relative; width:60px; height:60px; flex:none; cursor:pointer; border-radius:50%; }
.emp-av-wrap:hover .emp-av-overlay { opacity:1; }
.emp-av { width:60px; height:60px; border-radius:50%; display:grid; place-items:center; font-size:24px; font-weight:700; }
.emp-av-img { width:60px; height:60px; border-radius:50%; object-fit:cover; display:block; }
.emp-av-overlay { position:absolute; inset:0; border-radius:50%; background:rgba(0,0,0,.45); display:grid; place-items:center; color:#fff; font-size:11px; opacity:0; transition:opacity .2s; }
.emp-av-overlay.uploading { opacity:1; }
.emp-name { font-size:18px; font-weight:700; }
.emp-sub  { font-size:13px; color:var(--muted); margin:3px 0 8px; }
.emp-badges { display:flex; gap:6px; flex-wrap:wrap; }
.emp-av.blue   { background:#eff6ff; color:#3b82f6; }
.emp-av.green  { background:#f0fdf4; color:#22c55e; }
.emp-av.teal   { background:#f0fdfa; color:#14b8a6; }
.emp-av.indigo { background:#eef2ff; color:#6366f1; }
.emp-av.amber  { background:#fffbeb; color:#f59e0b; }

/* KPI */
.kpi-strip { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:14px; }
.kpi-tile  { flex:1; min-width:90px; background:var(--surface); border:1px solid var(--line); border-radius:14px; padding:12px 14px; }
.kpi-lbl   { display:block; font-size:11px; color:var(--muted); font-weight:600; margin-bottom:4px; }
.kpi-num   { font-size:20px; font-weight:700; }
.kpi-num.ok   { color:var(--ok); }
.kpi-num.warn { color:var(--warning, #f59e0b); }

/* Tabs */
.tab-bar { display:flex; gap:4px; border-bottom:1px solid var(--line); margin-bottom:16px; overflow-x:auto; }
.tab-bar button { background:none; border:none; padding:9px 14px; cursor:pointer; font-size:14px; color:var(--muted); border-bottom:2px solid transparent; margin-bottom:-1px; white-space:nowrap; display:flex; align-items:center; gap:5px; }
.tab-bar button.on { color:var(--primary); border-bottom-color:var(--primary); font-weight:600; }
.tab-cnt { background:var(--surface-2); border-radius:10px; padding:1px 6px; font-size:11px; }

/* Info grid */
.info-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:14px; }
.info-sec { background:var(--surface); border:1px solid var(--line); border-radius:14px; padding:14px 16px; }
.info-sec-title { font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; margin-bottom:10px; }
.info-row { display:flex; justify-content:space-between; align-items:center; padding:5px 0; border-bottom:1px solid var(--line); font-size:14px; }
.info-row:last-child { border-bottom:none; }
.info-lbl { color:var(--muted); }
.info-val { font-weight:500; text-align:left; }
.dir-ltr { direction:ltr; }

/* Attendance table */
.att-table { border:1px solid var(--line); border-radius:12px; overflow:hidden; }
.att-head, .att-row { display:grid; grid-template-columns:2fr 1fr 1fr 1fr; gap:8px; padding:9px 14px; font-size:13px; }
.att-head { background:var(--surface-2); font-weight:700; color:var(--muted); }
.att-row  { border-top:1px solid var(--line); }
.att-row.att-ok     { }
.att-row.att-short  { color:var(--warning, #f59e0b); }
.att-row.att-pending{ color:var(--muted); }

/* Salary table */
.sal-table { border:1px solid var(--line); border-radius:12px; overflow:hidden; overflow-x:auto; }
.sal-head, .sal-row { display:grid; grid-template-columns:2fr 1fr 1fr 1fr 1fr 1fr 1fr; gap:6px; padding:9px 14px; font-size:13px; min-width:600px; }
.sal-head { background:var(--surface-2); font-weight:700; color:var(--muted); }
.sal-row  { border-top:1px solid var(--line); }

/* Edit section headers */
.edit-sec { font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; padding:12px 0 4px; border-top:1px solid var(--line); margin-top:4px; }
.edit-sec:first-child { border-top:none; margin-top:0; padding-top:0; }

/* Badge variants */
.badge.orange { background:#fff7ed; color:#ea580c; }
.badge.muted  { background:var(--surface-2); color:var(--muted); }

/* Shifts */
.shifts-wrap { max-width:480px; }
.shifts-grid { border:1px solid var(--line); border-radius:12px; overflow:hidden; }
.shift-row { display:flex; align-items:center; gap:10px; padding:11px 14px; border-top:1px solid var(--line); font-size:14px; }
.shift-row:first-child { border-top:none; }
.shift-row.shift-active { background:var(--surface); }
.shift-day-check { display:flex; align-items:center; gap:8px; cursor:pointer; min-width:100px; }
.shift-day-check input[type=checkbox] { width:16px; height:16px; cursor:pointer; accent-color:var(--primary); flex:none; }
.shift-day-name { font-weight:600; }
.shift-times { display:flex; align-items:center; gap:6px; flex:1; }
.shift-time-group { display:flex; flex-direction:column; align-items:center; gap:2px; }
.shift-time-lbl { font-size:10px; color:var(--muted); font-weight:700; letter-spacing:.03em; }
.shift-time { border:1px solid var(--line); border-radius:8px; padding:5px 8px; background:var(--surface); color:var(--ink); font-size:13px; outline:none; width:90px; }
.shift-time:focus { border-color:var(--primary); }
.shift-sep { color:var(--muted); font-size:13px; margin-top:14px; }
.shift-off { color:var(--muted); font-size:13px; margin-right:auto; }

/* Task detail modal */
.task-detail-title     { font-size:17px; font-weight:700; margin-bottom:10px; line-height:1.4 }
.task-detail-meta      { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:14px }
.task-detail-rows      { background:var(--surface-2); border-radius:10px; overflow:hidden; margin-bottom:14px }
.tdr                   { display:flex; justify-content:space-between; align-items:center; padding:8px 12px; border-bottom:1px solid var(--line); font-size:13px }
.tdr:last-child        { border-bottom:none }
.tdr span:first-child  { color:var(--muted); flex-shrink:0 }
.tdr span:last-child   { font-weight:600; text-align:left }
.task-detail-section   { margin-bottom:12px }
.task-detail-sec-title { font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.4px; margin-bottom:6px }
.task-detail-body      { margin:0; font-size:14px; white-space:pre-line; line-height:1.6 }
.note-submit           { color:var(--accent) }
.note-admin            { color:var(--ok) }
.comment-item          { background:var(--surface-2); border-radius:8px; padding:8px 10px; margin-bottom:8px }
.comment-header        { display:flex; justify-content:space-between; align-items:center; margin-bottom:4px }
.comment-author        { font-size:12px; font-weight:700; color:var(--primary) }
.comment-time          { font-size:11px; color:var(--muted) }
.comment-body          { margin:0; font-size:13px; white-space:pre-line; line-height:1.5 }
.comment-compose       { display:flex; gap:8px; align-items:flex-end; margin-top:8px }
.comment-input-wrap    { flex:1; display:flex; flex-direction:column; gap:6px }
.comment-input         { width:100%; border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px; resize:vertical; outline:none; font-family:inherit; box-sizing:border-box }
.comment-input:focus   { border-color:var(--primary) }
.comment-img-preview   { position:relative; display:inline-block }
.comment-img-preview img { max-height:80px; border-radius:6px; display:block }
.img-remove            { position:absolute; top:-6px; left:-6px; background:var(--danger); border:none; border-radius:50%; width:18px; height:18px; display:flex; align-items:center; justify-content:center; cursor:pointer; color:#fff; padding:0 }
.compose-actions       { display:flex; flex-direction:column; gap:6px; align-items:center; flex-shrink:0 }
.compose-img-btn       { display:flex; align-items:center; justify-content:center; cursor:pointer; padding:6px 8px }
.comment-img           { max-width:100%; max-height:260px; border-radius:8px; margin-top:6px; cursor:zoom-in; display:block }
.lightbox              { position:fixed; inset:0; background:rgba(0,0,0,.85); display:flex; align-items:center; justify-content:center; z-index:9999; cursor:zoom-out; padding:16px; box-sizing:border-box }
.lightbox img          { max-width:100%; max-height:100%; border-radius:8px; object-fit:contain }
.clickable             { cursor:pointer }
.clickable:hover       { background:var(--surface-2) }
</style>
