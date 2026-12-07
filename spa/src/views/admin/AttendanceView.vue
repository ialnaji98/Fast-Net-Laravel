<template>
  <div class="page">
    <div class="page-hd">
      <h2>الحضور والغياب</h2>
      <div class="page-hd-actions">
        <button class="btn sm" @click="shiftDay(-1)" v-html="icon('arrow-right',16)" />
        <span class="date-label">{{ fDay(day) }}</span>
        <button class="btn sm" @click="shiftDay(1)" v-html="icon('arrow-left',16)" />
        <button class="btn sm" @click="load" v-html="icon('refresh',16)" />
        <button class="btn primary sm" @click="openAddAtt">+ حضور</button>
        <button class="btn sm"         @click="openAddLeave">+ إجازة</button>
        <button class="btn sm"         @click="openAddExit">+ خروج مؤقت</button>
      </div>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>

      <!-- KPI -->
      <div class="kpi-grid" style="margin-bottom:16px">
        <div class="kpi"><span>حاضرون</span><strong>{{ present.length }}</strong></div>
        <div class="kpi"><span>غائبون</span><strong>{{ absent.length }}</strong></div>
        <div class="kpi"><span>إجازات</span><strong>{{ onLeave.length }}</strong></div>
        <div class="kpi"><span>خروجات</span><strong>{{ exits.length }}</strong></div>
      </div>

      <!-- Present -->
      <div class="section-hd">حاضرون ({{ present.length }})</div>
      <div v-if="!present.length" class="empty-state sm">لا يوجد حضور اليوم</div>
      <div v-else class="list">
        <div v-for="r in present" :key="r.id" class="list-row">
          <img v-if="r.avatar" class="av" style="width:36px;height:36px;" :src="r.avatar" :alt="(r.name||'?')[0]" />
          <div v-else class="av av-def" style="width:36px;height:36px;background:var(--primary-soft);color:var(--primary)">{{ (r.name||'?')[0] }}</div>
          <div class="list-info">
            <b>{{ r.name }}</b>
            <small>دخول {{ fTime(r.check_in) }}{{ r.check_out ? ' — خروج ' + fTime(r.check_out) : ' — لم يخرج بعد' }}<span class="worked-dur"> · {{ fDur(netWorkedMs(r)) }}</span></small>
            <small v-if="r.note" style="color:var(--muted)">{{ r.note }}</small>
          </div>
          <div style="display:flex;gap:6px;align-items:center;flex-shrink:0">
            <span class="badge" :class="r.check_out ? 'green' : 'amber'">{{ r.check_out ? 'خرج' : 'حاضر' }}</span>
            <button v-if="!r.check_out" class="btn sm" @click="openCheckout(r)" title="تسجيل خروج">خروج</button>
            <button class="icon-btn" @click="openEditAtt(r)" v-html="icon('edit',16)" />
            <button class="icon-btn danger" @click="delAtt(r)" v-html="icon('trash',16)" />
          </div>
        </div>
      </div>

      <!-- Exits -->
      <template v-if="exits.length">
        <div class="section-hd">خروجات مؤقتة ({{ exits.length }})</div>
        <div class="list">
          <div v-for="e in exits" :key="e.id" class="list-row">
            <div class="list-info">
              <b>{{ e.name }}</b>
              <small>{{ EXIT_KIND[e.kind] || e.kind }} · خرج {{ fTime(e.out_at) }}{{ e.back_at ? ' — رجع ' + fTime(e.back_at) + ' · ' + fDur(e.back_at - e.out_at) : '' }}{{ !e.back_at && e.expected_min ? ' · متوقع ' + e.expected_min + ' د' : '' }}</small>
              <small v-if="e.reason" style="color:var(--muted)">{{ e.reason }}</small>
            </div>
            <div style="display:flex;gap:6px;align-items:center;flex-shrink:0">
              <span class="badge" :class="e.back_at ? 'green' : 'amber'">{{ e.back_at ? 'رجع' : 'خارج' }}</span>
              <button class="icon-btn danger" @click="delExit(e)" v-html="icon('trash',16)" />
            </div>
          </div>
        </div>
      </template>

      <!-- On Leave -->
      <template v-if="onLeave.length">
        <div class="section-hd">في إجازة ({{ onLeave.length }})</div>
        <div class="list">
          <div v-for="u in onLeave" :key="u.id" class="list-row">
            <img v-if="u.avatar" class="av" style="width:36px;height:36px;" :src="u.avatar" :alt="(u.name||'?')[0]" />
            <div v-else class="av av-def" style="width:36px;height:36px;background:var(--accent-soft);color:var(--accent)">{{ (u.name||'?')[0] }}</div>
            <div class="list-info"><b>{{ u.name }}</b></div>
            <span class="badge amber">إجازة</span>
          </div>
        </div>
      </template>

      <!-- Absent -->
      <template v-if="absent.length">
        <div class="section-hd">غائبون ({{ absent.length }})</div>
        <div class="list">
          <div v-for="u in absent" :key="u.id" class="list-row">
            <img v-if="u.avatar" class="av" style="width:36px;height:36px;" :src="u.avatar" :alt="(u.name||'?')[0]" />
            <div v-else class="av av-def" style="width:36px;height:36px;background:var(--surface-2);color:var(--muted)">{{ (u.name||'?')[0] }}</div>
            <div class="list-info"><b>{{ u.name }}</b><small v-if="u.job_title">{{ u.job_title }}</small></div>
            <div style="display:flex;gap:6px;align-items:center;flex-shrink:0">
              <span class="badge red">غائب</span>
              <button class="btn sm primary" @click="openAddAttFor(u)">+ حضور</button>
            </div>
          </div>
        </div>
      </template>

    </template>

    <!-- Add/Edit Attendance Modal -->
    <div v-if="attModal.show" class="modal-wrap in" @click.self="attModal.show=false">
      <div class="modal" style="max-width:420px">
        <header>
          <h3>{{ attModal.id ? 'تعديل الحضور' : 'إضافة حضور' }}</h3>
          <button class="icon-btn" @click="attModal.show=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form">
            <label v-if="!attModal.id">الموظف
              <select v-model="attModal.user_id">
                <option value="">— اختر —</option>
                <option v-for="e in emps" :key="e.id" :value="e.id">{{ e.name }}</option>
              </select>
            </label>
            <label v-else>الموظف<input :value="attModal.name" disabled /></label>
            <label>التاريخ<input v-model="attModal.day" type="date" /></label>
            <label>وقت الدخول<input v-model="attModal.check_in" type="time" /></label>
            <label>وقت الخروج<input v-model="attModal.check_out" type="time" placeholder="اختياري" />
              <small class="muted">إذا كان وقت الخروج أقل من الدخول (مثلاً دخول 18:00 وخروج 01:00) يُحتسب في اليوم التالي</small>
            </label>
            <label class="span2">ملاحظة<input v-model="attModal.note" /></label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="saveAtt" :disabled="saving">{{ saving ? 'جاري…' : 'حفظ' }}</button>
        </footer>
      </div>
    </div>

    <!-- Add Leave Modal -->
    <div v-if="leaveModal.show" class="modal-wrap in" @click.self="leaveModal.show=false">
      <div class="modal" style="max-width:420px">
        <header>
          <h3>إضافة إجازة</h3>
          <button class="icon-btn" @click="leaveModal.show=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form">
            <label>الموظف
              <select v-model="leaveModal.user_id">
                <option value="">— اختر —</option>
                <option v-for="e in emps" :key="e.id" :value="e.id">{{ e.name }}</option>
              </select>
            </label>
            <label>من تاريخ<input v-model="leaveModal.from_day" type="date" /></label>
            <label>إلى تاريخ<input v-model="leaveModal.to_day" type="date" /></label>
            <label class="span2">السبب<textarea v-model="leaveModal.reason" rows="2" /></label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="saveLeave" :disabled="saving">{{ saving ? 'جاري…' : 'حفظ' }}</button>
        </footer>
      </div>
    </div>

    <!-- Add Exit Modal -->
    <div v-if="exitModal.show" class="modal-wrap in" @click.self="exitModal.show=false">
      <div class="modal" style="max-width:420px">
        <header>
          <h3>إضافة خروج مؤقت</h3>
          <button class="icon-btn" @click="exitModal.show=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form">
            <label>الموظف
              <select v-model="exitModal.user_id">
                <option value="">— اختر من الحاضرين —</option>
                <option v-for="e in present" :key="e.user_id" :value="e.user_id">{{ e.name }}</option>
              </select>
            </label>
            <label>نوع الخروج
              <select v-model="exitModal.kind">
                <option value="personal">خروج شخصي</option>
                <option value="work">مهمة شغل</option>
              </select>
            </label>
            <label>وقت الخروج<input v-model="exitModal.out_at" type="time" /></label>
            <label>وقت الرجوع<input v-model="exitModal.back_at" type="time" placeholder="اختياري" /></label>
            <label>المدة المتوقعة (دقيقة)<input v-model.number="exitModal.expected_min" type="number" min="0" placeholder="0" /></label>
            <label class="span2">السبب<input v-model="exitModal.reason" required placeholder="أدخل سبب الخروج…" /></label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="saveExit" :disabled="saving">{{ saving ? 'جاري…' : 'حفظ' }}</button>
        </footer>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { fDay, fTime, fDur, shiftDay as sd, EXIT_KIND } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const settings = useSettingsStore()
const loading = ref(true)
const saving  = ref(false)
const day     = ref(settings.today || new Date().toISOString().slice(0,10))

const present = ref([])
const absent  = ref([])
const onLeave = ref([])
const exits   = ref([])
const emps    = ref([])

function shiftDay(d) { day.value = sd(day.value, d); load() }

function netWorkedMs(r) {
  const now   = Date.now()
  const end   = r.check_out || now
  const gross = end - r.check_in
  // Only personal exits of this very shift are deducted (same rule as the API).
  const exitMs = exits.value
    .filter(e => e.attendance_id === r.id && e.kind === 'personal')
    .reduce((sum, e) => sum + ((e.back_at || now) - e.out_at), 0)
  return Math.max(0, gross - exitMs)
}

async function load() {
  loading.value = true
  try {
    const [data, empData] = await Promise.all([
      api('/admin/attendance', { params: { day: day.value } }),
      emps.value.length ? Promise.resolve({ rows: emps.value }) : api('/admin/employees'),
    ])
    present.value = data.today   || []
    absent.value  = data.absent  || []
    onLeave.value = data.on_leave|| []
    exits.value   = data.exits   || []
    if (!emps.value.length) emps.value = empData.rows || []
  } catch (e) { fail(e) }
  finally { loading.value = false }
}

// --- Attendance ---
const attModal = ref({ show: false, id: null, user_id: '', name: '', day: '', check_in: '', check_out: '', note: '' })

function openAddAtt() {
  attModal.value = { show: true, id: null, user_id: '', name: '', day: day.value, check_in: '08:00', check_out: '', note: '' }
}
function openAddAttFor(u) {
  attModal.value = { show: true, id: null, user_id: u.id, name: u.name, day: day.value, check_in: '08:00', check_out: '', note: '' }
}
function openEditAtt(r) {
  const toTime = (dt) => dt ? new Date(dt).toLocaleTimeString('en-GB', { timeZone: 'Asia/Gaza', hour: '2-digit', minute: '2-digit' }) : ''
  attModal.value = { show: true, id: r.id, user_id: r.user_id, name: r.name, day: r.day, check_in: toTime(r.check_in), check_out: toTime(r.check_out), note: r.note || '' }
}
function openCheckout(r) {
  const now = new Date().toLocaleTimeString('en-GB', { timeZone: 'Asia/Gaza', hour: '2-digit', minute: '2-digit' })
  attModal.value = { show: true, id: r.id, user_id: r.user_id, name: r.name, day: r.day, check_in: '', check_out: now, note: r.note || '' }
}

async function saveAtt() {
  const m = attModal.value
  if (!m.id && !m.user_id) return fail({ message: 'اختر موظفاً' })
  if (!m.check_in && !m.id) return fail({ message: 'أدخل وقت الدخول' })
  saving.value = true
  try {
    if (m.id) {
      await api(`/admin/attendance/${m.id}`, { method: 'PUT', data: { check_in: m.check_in || undefined, check_out: m.check_out || undefined, note: m.note } })
    } else {
      await api('/admin/attendance', { method: 'POST', data: { user_id: m.user_id, day: m.day, check_in: m.check_in, check_out: m.check_out || undefined, note: m.note } })
    }
    toast('تم الحفظ')
    attModal.value.show = false
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function delAtt(r) {
  if (!confirm(`حذف سجل حضور ${r.name}؟`)) return
  try { await api(`/admin/attendance/${r.id}`, { method: 'DELETE' }); toast('تم الحذف'); load() } catch (e) { fail(e) }
}

// --- Leaves ---
const leaveModal = ref({ show: false, user_id: '', from_day: '', to_day: '', reason: '' })

function openAddLeave() {
  leaveModal.value = { show: true, user_id: '', from_day: day.value, to_day: day.value, reason: '' }
}

async function saveLeave() {
  const m = leaveModal.value
  if (!m.user_id) return fail({ message: 'اختر موظفاً' })
  saving.value = true
  try {
    await api('/admin/leaves', { method: 'POST', data: { user_id: m.user_id, from_day: m.from_day, to_day: m.to_day, reason: m.reason } })
    toast('تمت إضافة الإجازة')
    leaveModal.value.show = false
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

// --- Exits ---
const exitModal = ref({ show: false, user_id: '', kind: 'personal', out_at: '', back_at: '', expected_min: 0, reason: '' })

function openAddExit() {
  const now = new Date().toLocaleTimeString('en-GB', { timeZone: 'Asia/Gaza', hour: '2-digit', minute: '2-digit' })
  exitModal.value = { show: true, user_id: '', kind: 'personal', out_at: now, back_at: '', expected_min: 0, reason: '' }
}

async function saveExit() {
  const m = exitModal.value
  if (!m.user_id) return fail({ message: 'اختر موظفاً' })
  if (!m.out_at)  return fail({ message: 'أدخل وقت الخروج' })
  if (!m.reason?.trim()) return fail({ message: 'سبب الخروج إجباري' })
  saving.value = true
  try {
    await api('/admin/exits', { method: 'POST', data: { user_id: m.user_id, day: day.value, kind: m.kind, out_at: m.out_at, back_at: m.back_at || undefined, expected_min: m.expected_min || undefined, reason: m.reason } })
    toast('تمت إضافة الخروج المؤقت')
    exitModal.value.show = false
    load()
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function delExit(e) {
  if (!confirm('حذف هذا الخروج؟')) return
  try { await api(`/admin/exits/${e.id}`, { method: 'DELETE' }); toast('تم الحذف'); load() } catch (e2) { fail(e2) }
}

onMounted(load)
</script>

<style scoped>
.section-hd { font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; margin: 18px 0 8px; padding-bottom: 6px; border-bottom: 1px solid var(--line) }
.empty-state.sm { padding: 10px 0; font-size: 13px }
.worked-dur { color: var(--ok); font-weight: 600 }
</style>
