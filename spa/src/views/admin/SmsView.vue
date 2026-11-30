<template>
  <div class="page">
    <div class="page-hd">
      <h2>الرسائل SMS</h2>
      <div class="sms-balance" v-if="balance !== null">
        <span v-html="icon('phone', 15)" />
        الرصيد: <strong>{{ balance }}</strong> رسالة
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
      <button :class="{ on: tab === 'send' }" @click="tab='send'">
        <span v-html="icon('upload', 15)" /> إرسال رسالة
      </button>
      <button :class="{ on: tab === 'log' }" @click="tab='log'; loadHistory()">
        <span v-html="icon('inbox', 15)" /> سجل الإرسال
      </button>
    </div>

    <!-- ── Send Tab ── -->
    <div v-if="tab === 'send'" class="sms-wrap">
      <div class="sms-form">

        <!-- Sender -->
        <div class="sms-field">
          <label class="sms-label">المُرسِل (Sender ID)</label>
          <input v-model="form.sender" class="sms-input" placeholder="FASTNET" maxlength="11" />
          <small class="sms-hint">اتركه فارغاً لاستخدام الافتراضي من الإعدادات</small>
        </div>

        <!-- Mode selector -->
        <div class="sms-field">
          <label class="sms-label">المستلمون</label>
          <div class="sms-mode-tabs">
            <button :class="{ on: form.mode==='manual' }" @click="form.mode='manual'">
              <span v-html="icon('edit', 14)" /> أرقام يدوية
            </button>
            <button :class="{ on: form.mode==='group' }" @click="form.mode='group'">
              <span v-html="icon('users', 14)" /> مجموعة من التطبيق
            </button>
          </div>

          <!-- Manual: textarea -->
          <template v-if="form.mode === 'manual'">
            <textarea
              v-model="form.phones"
              class="sms-phones"
              rows="5"
              placeholder="أدخل رقماً في كل سطر&#10;0591234567&#10;0592345678"
              dir="ltr"
            />
            <div class="sms-phone-count">
              <span v-html="icon('user', 13)" />
              {{ validPhones.length }} رقم صالح
            </div>
          </template>

          <!-- Group: select -->
          <template v-else>
            <select v-model="form.group" class="sms-input" @change="fetchGroupCount">
              <optgroup label="مشتركو البرودباند">
                <option value="bb_expired">منتهو الاشتراك</option>
                <option value="bb_expiring">ينتهي خلال 3 أيام</option>
                <option value="bb_all">جميع المشتركين</option>
              </optgroup>
              <optgroup label="مشتركو الشبكة (Hotspot)">
                <option value="sub_expired">منتهو الاشتراك</option>
                <option value="sub_expiring">ينتهي خلال 3 أيام</option>
                <option value="sub_all">جميع المشتركين</option>
              </optgroup>
            </select>
            <div class="sms-phone-count">
              <span v-html="icon('users', 13)" />
              <span v-if="groupCount === null" class="muted">جاري الجلب…</span>
              <template v-else>
                <span>{{ groupCount }} رقم</span>
                <span v-if="validExclude.length" class="sms-exclude-badge">
                  − {{ validExclude.length }} مستثنى = <strong>{{ Math.max(0, groupCount - validExclude.length) }}</strong>
                </span>
              </template>
            </div>

            <!-- Exclude -->
            <div class="sms-exclude-wrap">
              <button class="sms-exclude-toggle" @click="form.showExclude = !form.showExclude">
                <span v-html="icon('close', 12)" />
                {{ form.showExclude ? 'إخفاء الاستثناءات' : 'استثناء أرقام معينة' }}
              </button>
              <div v-if="form.showExclude" class="sms-exclude-body">
                <textarea
                  v-model="form.exclude"
                  class="sms-phones"
                  rows="3"
                  placeholder="أرقام يُستثنى أصحابها من الإرسال (رقم في كل سطر)"
                  dir="ltr"
                />
                <div class="sms-phone-count" v-if="form.exclude.trim()">
                  <span v-html="icon('close', 12)" style="color:var(--danger,#dc2626)" />
                  {{ validExclude.length }} رقم سيُستثنى
                </div>
              </div>
            </div>
          </template>
        </div>

        <!-- Message -->
        <div class="sms-field">
          <label class="sms-label">نص الرسالة</label>
          <textarea
            v-model="form.message"
            class="sms-msg"
            rows="5"
            placeholder="اكتب رسالتك هنا…"
            @input="analyzeMsg"
          />
          <div class="sms-counter">
            <span class="sms-encoding" :class="msgInfo.unicode ? 'uni' : 'gsm'">
              {{ msgInfo.unicode ? 'عربي (يونيكود)' : 'Latin (GSM)' }}
            </span>
            <span>{{ msgInfo.len }} حرف</span>
            <span class="sms-sep">|</span>
            <span>متبقي {{ msgInfo.remaining }}</span>
            <span class="sms-sep">|</span>
            <span :class="{ 'sms-parts-warn': msgInfo.parts > 1 }">{{ msgInfo.parts }} رسالة</span>
          </div>
        </div>

        <!-- Summary -->
        <div class="sms-summary" v-if="recipientCount > 0 && form.message">
          <div class="sms-summary-row">
            <span>عدد المستلمين</span>
            <strong>{{ recipientCount }}</strong>
          </div>
          <div class="sms-summary-row">
            <span>رسائل لكل مستلم</span>
            <strong>{{ msgInfo.parts }}</strong>
          </div>
          <div class="sms-summary-row total">
            <span>إجمالي الرسائل</span>
            <strong>{{ recipientCount * msgInfo.parts }}</strong>
          </div>
          <div v-if="balance !== null" class="sms-summary-row" :class="balance >= recipientCount * msgInfo.parts ? 'ok' : 'warn'">
            <span>الرصيد المتبقي بعد الإرسال</span>
            <strong>{{ balance - recipientCount * msgInfo.parts }}</strong>
          </div>
        </div>

        <!-- Send button -->
        <button
          class="btn primary sms-send-btn"
          :disabled="sending || !canSend"
          @click="doSend"
        >
          <span v-html="icon('upload', 16)" />
          {{ sending ? 'جاري الإرسال…' : 'إرسال الآن' }}
        </button>

      </div>

      <!-- Phone preview (right side, desktop) -->
      <div class="sms-preview">
        <div class="phone-frame">
          <div class="phone-screen">
            <div class="phone-header">
              <span v-html="icon('phone', 14)" />
              {{ form.sender || 'SMS' }}
            </div>
            <div class="phone-bubble" v-if="form.message">
              {{ form.message }}
            </div>
            <div class="phone-bubble empty" v-else>الرسالة ستظهر هنا…</div>
          </div>
        </div>
        <div class="preview-info">
          <div>الترميز: <b>{{ msgInfo.unicode ? 'Unicode' : 'GSM 7-bit' }}</b></div>
          <div>الحد الأقصى/رسالة: <b>{{ msgInfo.unicode ? '70' : '160' }} حرف</b></div>
        </div>
      </div>
    </div>

    <!-- ── Log Tab ── -->
    <div v-if="tab === 'log'">
      <div v-if="historyLoading" class="empty-state">جاري التحميل…</div>
      <div v-else-if="!history.length" class="empty-state">لا توجد رسائل مرسلة</div>
      <div v-else class="table-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>التاريخ</th>
              <th>المُرسِل</th>
              <th>المستلمون</th>
              <th>الرسالة</th>
              <th>الحالة</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in history" :key="row.id">
              <td style="white-space:nowrap;font-size:12px">{{ fDT(row.created_at * 1000) }}</td>
              <td>{{ row.sender || '—' }}</td>
              <td>
                <span v-if="row.group_name" class="badge">{{ groupLabel(row.group_name) }}</span>
                <span v-else>{{ row.recipients_count }} رقم</span>
              </td>
              <td class="sms-log-msg" :title="row.message">{{ row.message }}</td>
              <td>
                <span class="badge" :class="row.status === 'sent' ? 'green' : 'red'">
                  {{ row.status === 'sent' ? 'تم' : 'فشل' }}
                </span>
                <small v-if="row.sms_parts > 1" style="margin-right:4px;color:var(--muted)">
                  ×{{ row.sms_parts }}
                </small>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'
import { fDT } from '../../composables/format'

const { api } = useApi()

const tab      = ref('send')
const sending  = ref(false)
const balance  = ref(null)
const history  = ref([])
const historyLoading = ref(false)
const groupCount = ref(null)

const GROUP_LABELS = {
  bb_expired: 'برودباند — منتهو الاشتراك',
  bb_expiring: 'برودباند — ينتهي خلال 3 أيام',
  bb_all: 'برودباند — الكل',
  sub_expired: 'هوتسبوت — منتهو الاشتراك',
  sub_expiring: 'هوتسبوت — ينتهي خلال 3 أيام',
  sub_all: 'هوتسبوت — الكل',
}
const groupLabel = (g) => GROUP_LABELS[g] || g

const form = ref({
  mode: 'group',
  group: 'bb_expired',
  phones: '',
  exclude: '',
  showExclude: false,
  sender: '',
  message: '',
})

// ── Character analysis ───────────────────────────────────────────────────────

const GSM_CHARS = new Set(
  'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789 \r\n' +
  '@£$¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ!"#¤%&\'()*+,-./:;<=>?¡¿ÄÖÑÜäöñü§à'
)

const msgInfo = ref({ len: 0, parts: 1, remaining: 70, unicode: true })

function analyzeMsg() {
  const text = form.value.message
  let isUnicode = false
  for (const ch of text) {
    if (!GSM_CHARS.has(ch)) { isUnicode = true; break }
  }
  const len    = text.length
  const single = isUnicode ? 70 : 160
  const multi  = isUnicode ? 67 : 153
  const parts  = len === 0 ? 1 : (len <= single ? 1 : Math.ceil(len / multi))
  const remaining = parts === 1 ? single - len : parts * multi - len
  msgInfo.value = { len, parts, remaining, unicode: isUnicode }
}

analyzeMsg()

// ── Recipients ───────────────────────────────────────────────────────────────

const parsePhones = (text) => [...new Set(
  text.split(/[\n,;\s]+/).map(p => p.trim()).filter(p => /^\d{7,15}$/.test(p))
)]

const validPhones  = computed(() => parsePhones(form.value.phones))
const validExclude = computed(() => parsePhones(form.value.exclude))

const recipientCount = computed(() => {
  if (form.value.mode === 'manual') return validPhones.value.length
  return Math.max(0, (groupCount.value ?? 0) - validExclude.value.length)
})

const canSend = computed(() =>
  !!form.value.message && recipientCount.value > 0
)

async function fetchGroupCount() {
  groupCount.value = null
  try {
    const r = await api('/sms/group-count?group=' + form.value.group)
    groupCount.value = r.count
  } catch { groupCount.value = 0 }
}

// ── Balance ──────────────────────────────────────────────────────────────────

async function loadBalance() {
  try {
    const r = await api('/sms/balance')
    if (r.balance !== null && r.balance !== undefined) balance.value = r.balance
  } catch {}
}

// ── Send ─────────────────────────────────────────────────────────────────────

async function doSend() {
  if (!canSend.value || sending.value) return
  const total = recipientCount.value * msgInfo.value.parts
  if (!confirm(`سيتم إرسال ${total} رسالة إلى ${recipientCount.value} مستلم. هل أنت متأكد؟`)) return

  sending.value = true
  try {
    const payload = {
      mode:    form.value.mode,
      sender:  form.value.sender,
      message: form.value.message,
    }
    if (form.value.mode === 'group') {
      payload.group = form.value.group
      if (validExclude.value.length) payload.exclude = validExclude.value.join('\n')
    } else {
      payload.phones = validPhones.value.join('\n')
    }

    const r = await api('/sms/send', { method: 'POST', data: payload })
    toast(`تم الإرسال بنجاح إلى ${r.sent} مستلم`)
    form.value.message = ''
    analyzeMsg()
    loadBalance()
  } catch (e) { fail(e) }
  finally { sending.value = false }
}

// ── History ──────────────────────────────────────────────────────────────────

async function loadHistory() {
  if (history.value.length) return
  historyLoading.value = true
  try { history.value = (await api('/sms/history')).rows }
  catch (e) { fail(e) }
  finally { historyLoading.value = false }
}

// ── Init ─────────────────────────────────────────────────────────────────────

onMounted(() => {
  loadBalance()
  fetchGroupCount()
})
</script>

<style scoped>
/* Header balance */
.page-hd { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap }
.sms-balance { display:flex; align-items:center; gap:6px; font-size:13px; color:var(--muted); background:var(--surface); border:1px solid var(--line); border-radius:20px; padding:4px 12px }
.sms-balance strong { color:var(--ok, #16a34a); font-size:15px }

/* Tabs */
.tabs { display:flex; gap:4px; margin-bottom:20px; border-bottom:1px solid var(--line); padding-bottom:0 }
.tabs button {
  display:flex; align-items:center; gap:6px;
  padding:8px 16px; background:none; border:none; border-bottom:2px solid transparent;
  cursor:pointer; color:var(--muted); font-size:13px; font-weight:600;
  margin-bottom:-1px; transition:color .15s, border-color .15s;
}
.tabs button.on { color:var(--primary); border-bottom-color:var(--primary) }
.tabs button:hover:not(.on) { color:var(--ink) }

/* Layout */
.sms-wrap { display:flex; gap:24px; align-items:flex-start }
.sms-form { flex:1; min-width:0; max-width:540px }

/* Fields */
.sms-field { margin-bottom:18px }
.sms-label { display:block; font-size:12px; font-weight:700; color:var(--muted); margin-bottom:6px; letter-spacing:.03em }
.sms-input { width:100%; border:1px solid var(--line); border-radius:8px; padding:9px 12px; background:var(--surface); color:var(--ink); font-size:14px; outline:none; transition:border-color .15s; box-sizing:border-box }
.sms-input:focus { border-color:var(--primary) }
.sms-hint { font-size:11px; color:var(--muted) }

/* Mode tabs */
.sms-mode-tabs { display:flex; gap:4px; margin-bottom:10px }
.sms-mode-tabs button {
  display:flex; align-items:center; gap:5px; padding:6px 14px;
  border:1px solid var(--line); border-radius:20px; background:var(--surface);
  cursor:pointer; font-size:12px; color:var(--muted); transition:.15s;
}
.sms-mode-tabs button.on { background:var(--primary); border-color:var(--primary); color:#fff }

/* Phones textarea */
.sms-phones {
  width:100%; border:1px solid var(--line); border-radius:8px;
  padding:10px 12px; background:var(--surface); color:var(--ink);
  font-size:13px; font-family:monospace; outline:none; resize:vertical;
  transition:border-color .15s; box-sizing:border-box; direction:ltr; text-align:left;
}
.sms-phones:focus { border-color:var(--primary) }
.sms-phone-count { font-size:12px; color:var(--muted); margin-top:5px; display:flex; align-items:center; gap:4px }

/* Message textarea */
.sms-msg {
  width:100%; border:1px solid var(--line); border-radius:8px;
  padding:10px 12px; background:var(--surface); color:var(--ink);
  font-size:14px; outline:none; resize:vertical; min-height:120px;
  transition:border-color .15s; box-sizing:border-box; line-height:1.5;
}
.sms-msg:focus { border-color:var(--primary) }

/* Counter */
.sms-counter { display:flex; align-items:center; gap:6px; font-size:11px; color:var(--muted); margin-top:5px; flex-wrap:wrap }
.sms-sep { color:var(--line) }
.sms-encoding { padding:1px 7px; border-radius:10px; font-weight:700; font-size:10px }
.sms-encoding.uni { background:#ede9fe; color:#6d28d9 }
.sms-encoding.gsm { background:#dcfce7; color:#15803d }
.sms-parts-warn { color:var(--danger, #dc2626); font-weight:700 }

/* Summary */
.sms-summary { background:var(--surface); border:1px solid var(--line); border-radius:10px; padding:12px 16px; margin-bottom:16px }
.sms-summary-row { display:flex; justify-content:space-between; font-size:13px; padding:3px 0; border-bottom:1px solid var(--line) }
.sms-summary-row:last-child { border-bottom:none }
.sms-summary-row.total { font-weight:700; color:var(--ink) }
.sms-summary-row.ok strong { color:var(--ok, #16a34a) }
.sms-summary-row.warn strong { color:var(--danger, #dc2626) }

/* Send btn */
.sms-send-btn { width:100%; display:flex; justify-content:center; align-items:center; gap:8px; padding:12px; font-size:15px }

/* Phone preview */
.sms-preview { width:220px; flex-shrink:0 }
@media (max-width:700px) { .sms-wrap { flex-direction:column } .sms-preview { width:100%; max-width:300px; margin:0 auto } }

.phone-frame {
  background:linear-gradient(135deg,#1e1e2e,#2d2d44);
  border-radius:28px; padding:12px; box-shadow:0 8px 32px #0003;
}
.phone-screen {
  background:#111; border-radius:20px; min-height:300px;
  padding:16px 12px; display:flex; flex-direction:column; gap:12px;
}
.phone-header {
  display:flex; align-items:center; gap:6px;
  color:#aaa; font-size:11px; font-weight:700; letter-spacing:.05em;
}
.phone-bubble {
  background:#2a2a2a; border-radius:12px 12px 12px 2px;
  padding:10px 14px; color:#e5e5e5; font-size:13px; line-height:1.6;
  word-break:break-word; white-space:pre-wrap; direction:rtl;
  max-height:200px; overflow:auto;
}
.phone-bubble.empty { color:#555; font-style:italic }
.preview-info { font-size:11px; color:var(--muted); margin-top:10px; display:flex; flex-direction:column; gap:3px; text-align:center }

/* Exclude */
.sms-exclude-wrap { margin-top:10px }
.sms-exclude-toggle {
  display:inline-flex; align-items:center; gap:5px; padding:4px 10px;
  border:1px dashed var(--line); border-radius:20px; background:none;
  cursor:pointer; font-size:11px; color:var(--muted); transition:.15s;
}
.sms-exclude-toggle:hover { border-color:var(--danger,#dc2626); color:var(--danger,#dc2626) }
.sms-exclude-body { margin-top:8px }
.sms-exclude-badge { font-size:11px; color:var(--danger,#dc2626); margin-right:6px }
.sms-exclude-badge strong { font-size:13px }

/* Log table */
.sms-log-msg { max-width:220px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:12px }
</style>
