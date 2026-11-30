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
      <button :class="{ on: tab === 'variable' }" @click="tab='variable'">
        <span v-html="icon('table', 15)" /> إرسال لمتغير
      </button>
      <button :class="{ on: tab === 'log' }" @click="tab='log'; loadHistory()">
        <span v-html="icon('inbox', 15)" /> سجل الإرسال
      </button>
      <button :class="{ on: tab === 'scheduled' }" @click="tab='scheduled'; loadScheduled()">
        <span v-html="icon('clock', 15)" /> مجدولة
        <span v-if="scheduledPending > 0" class="tab-badge">{{ scheduledPending }}</span>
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

          <!-- Group: select + exclude picker -->
          <template v-else>
            <select v-model="form.group" class="sms-input" @change="onGroupChange">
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
                <template v-if="excludedSet.size">
                  <span class="sms-minus">−</span>
                  <span class="sms-excluded-count">{{ excludedSet.size }} مستثنى</span>
                  <span class="sms-eq">=</span>
                  <strong>{{ Math.max(0, groupCount - excludedSet.size) }}</strong>
                </template>
              </template>
            </div>

            <button class="sms-picker-btn" @click="openPicker">
              <span v-html="icon('users', 13)" />
              <template v-if="!excludedSet.size">استثناء مشتركين من القائمة</template>
              <template v-else>{{ excludedSet.size }} مستثنى — تعديل القائمة</template>
            </button>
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

        <!-- Send time -->
        <div class="sms-field">
          <label class="sms-label">وقت الإرسال</label>
          <div class="sms-time-tabs">
            <button :class="{ on: sendTime === 'now' }" @click="sendTime = 'now'">
              <span v-html="icon('upload', 13)" /> الآن
            </button>
            <button :class="{ on: sendTime === 'later' }" @click="sendTime = 'later'">
              <span v-html="icon('clock', 13)" /> وقت لاحق
            </button>
          </div>
          <div v-if="sendTime === 'later'" class="sms-time-picker">
            <input v-model="sendAt" type="datetime-local" class="sms-input" :min="minDT" />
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
          :disabled="sending || !canSend || (sendTime === 'later' && !sendAt)"
          @click="doSend"
        >
          <span v-html="icon(sendTime === 'later' ? 'clock' : 'upload', 16)" />
          {{ sending ? (sendTime === 'later' ? 'جاري الجدولة…' : 'جاري الإرسال…') : (sendTime === 'later' ? 'جدولة الإرسال' : 'إرسال الآن') }}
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
            <div class="phone-bubble" v-if="form.message">{{ form.message }}</div>
            <div class="phone-bubble empty" v-else>الرسالة ستظهر هنا…</div>
          </div>
        </div>
        <div class="preview-info">
          <div>الترميز: <b>{{ msgInfo.unicode ? 'Unicode' : 'GSM 7-bit' }}</b></div>
          <div>الحد الأقصى/رسالة: <b>{{ msgInfo.unicode ? '70' : '160' }} حرف</b></div>
        </div>
      </div>
    </div>

    <!-- ── Variable Tab ── -->
    <div v-if="tab === 'variable'" class="sms-wrap">
      <div class="sms-form">

        <!-- Step 1: file upload -->
        <div class="var-upload-section">
          <div class="var-upload-row">
            <label class="var-file-label">
              <span v-html="icon('upload', 14)" />
              {{ vFile ? vFile.name : 'اختر ملف Excel أو CSV' }}
              <input type="file" accept=".xlsx,.xls,.csv" class="var-file-input" @change="onVarFile" />
            </label>
            <button class="btn primary" :disabled="!vFile || vParsing" @click="parseFile">
              <span v-html="icon('upload', 14)" />
              {{ vParsing ? 'جاري القراءة…' : 'تحميل' }}
            </button>
          </div>
          <small class="sms-hint">الصف الأول = عناوين الأعمدة، أحد الأعمدة يحتوي على رقم الجوال</small>

          <!-- loaded file chip -->
          <div v-if="vColumns.length" class="var-file-loaded">
            <span v-html="icon('inbox', 13)" />
            {{ vFile?.name }}
            <button class="var-file-clear" @click="clearVarFile" v-html="icon('close', 12)" />
          </div>

          <!-- instruction banner -->
          <div v-if="vColumns.length" class="var-banner">
            تم رفع الملف، اختر عمود الجوال من القائمة، ثم اضغط على المتغيرات لإضافتها إلى نص الرسالة.
          </div>
        </div>

        <!-- After parse -->
        <template v-if="vColumns.length">

          <!-- ربط الأعمدة -->
          <div class="var-section">
            <div class="var-section-title">ربط الأعمدة</div>
            <label class="sms-label">عمود أرقام الجوال</label>
            <select v-model="vPhoneCol" class="sms-input" style="margin-bottom:6px">
              <option v-for="col in vColumns" :key="col.letter" :value="col.letter">
                {{ col.letter }} - {{ col.header }}
              </option>
            </select>
            <div class="var-row-count">
              <span v-html="icon('users', 12)" />
              عدد السجلات بعد صف العناوين: <strong>{{ vTotalRows }}</strong>
            </div>
          </div>

          <!-- Data preview table -->
          <div class="var-section">
            <div class="var-section-title">معاينة أول السجلات</div>
            <div class="var-table-wrap">
              <table class="var-table">
                <thead>
                  <tr>
                    <th class="var-th-num">#</th>
                    <th
                      v-for="col in vColumns" :key="col.letter"
                      :class="{ 'var-th-phone': col.letter === vPhoneCol }"
                    >
                      {{ col.header }}
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(row, i) in vAllRows.slice(0, 6)" :key="i">
                    <td class="var-td-num">{{ i + 1 }}</td>
                    <td
                      v-for="col in vColumns" :key="col.letter"
                      :class="{ 'var-td-phone': col.letter === vPhoneCol }"
                    >{{ row[col.letter] }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Sender -->
          <div class="sms-field">
            <label class="sms-label">المُرسِل (Sender ID)</label>
            <input v-model="vSender" class="sms-input" placeholder="FASTNET" maxlength="11" />
          </div>

          <!-- Message template -->
          <div class="sms-field">
            <label class="sms-label">نص الرسالة</label>
            <textarea
              ref="vMsgRef"
              v-model="vMessage"
              class="sms-msg"
              rows="5"
              :placeholder="vColumns.map(c=>'{'+c.letter+'}').join('، ') + ' — مثال: مرحباً {A}'"
              @input="analyzeVarMsg"
            />
            <div class="sms-counter">
              <span class="sms-encoding" :class="vMsgInfo.unicode ? 'uni' : 'gsm'">
                {{ vMsgInfo.unicode ? 'عربي (يونيكود)' : 'Latin (GSM)' }}
              </span>
              <span>{{ vMsgInfo.len }} حرف (تقريبي)</span>
              <span class="sms-sep">|</span>
              <span :class="{ 'sms-parts-warn': vMsgInfo.parts > 1 }">{{ vMsgInfo.parts }} رسالة</span>
            </div>

            <!-- Variable chips -->
            <div class="var-chips-section">
              <span class="sms-label" style="margin-bottom:6px;display:block">متغيرات الرسالة</span>
              <div class="var-var-hints">
                <span
                  v-for="col in vColumns"
                  :key="col.letter"
                  class="var-hint-chip"
                  @click="insertVar(col.letter)"
                  :title="'أضف ' + '{' + col.letter + '}'"
                >{{ col.header }}</span>
              </div>
            </div>
          </div>

          <!-- Summary + action buttons -->
          <div class="sms-summary" v-if="vMessage">
            <div class="sms-summary-row">
              <span>إجمالي المستلمين</span>
              <strong>{{ vTotalRows }}</strong>
            </div>
            <div class="sms-summary-row total">
              <span>رسالة مخصصة لكل مستلم</span>
              <strong>{{ vTotalRows }}</strong>
            </div>
            <div v-if="balance !== null" class="sms-summary-row" :class="balance >= vTotalRows * vMsgInfo.parts ? 'ok' : 'warn'">
              <span>الرصيد المتبقي بعد الإرسال (تقريبي)</span>
              <strong>{{ balance - vTotalRows * vMsgInfo.parts }}</strong>
            </div>
          </div>

          <!-- Send time (variable) -->
          <div class="sms-field">
            <label class="sms-label">وقت الإرسال</label>
            <div class="sms-time-tabs">
              <button :class="{ on: vSendTime === 'now' }" @click="vSendTime = 'now'">
                <span v-html="icon('upload', 13)" /> الآن
              </button>
              <button :class="{ on: vSendTime === 'later' }" @click="vSendTime = 'later'">
                <span v-html="icon('clock', 13)" /> وقت لاحق
              </button>
            </div>
            <div v-if="vSendTime === 'later'" class="sms-time-picker">
              <input v-model="vSendAt" type="datetime-local" class="sms-input" :min="minDT" />
            </div>
          </div>

          <div class="var-action-row">
            <button
              class="btn"
              :disabled="!vMessage || !vAllRows.length"
              @click="vPreviewOpen = true"
            >
              <span v-html="icon('eye', 14)" /> معاينة
            </button>
            <button
              class="btn primary"
              style="flex:1"
              :disabled="vSending || !vMessage || !vFile || (vSendTime === 'later' && !vSendAt)"
              @click="doSendVariable"
            >
              <span v-html="icon(vSendTime === 'later' ? 'clock' : 'upload', 15)" />
              {{ vSending ? (vSendTime === 'later' ? 'جاري الجدولة…' : 'جاري الإرسال…') : (vSendTime === 'later' ? 'جدولة الإرسال' : 'إرسال الآن') }}
            </button>
          </div>

          <!-- Result -->
          <div v-if="vResult" class="var-result" :class="vResult.failed > 0 ? 'partial' : 'success'">
            <span v-html="icon('check', 15)" />
            تم الإرسال: <strong>{{ vResult.sent }}</strong> —
            فشل: <strong>{{ vResult.failed }}</strong>
            <div v-if="vResult.errors?.length" class="var-errors">
              <div v-for="e in vResult.errors" :key="e" class="var-error-row">{{ e }}</div>
            </div>
          </div>

        </template>

      </div>

      <!-- Phone preview -->
      <div class="sms-preview">
        <div class="phone-frame">
          <div class="phone-screen">
            <div class="phone-header">
              <span v-html="icon('phone', 14)" />
              {{ vSender || 'SMS' }}
            </div>
            <template v-if="vMessage && vAllRows.length">
              <div class="phone-bubble">{{ substituteRow(vMessage, vAllRows[vPreviewIdx]) }}</div>
              <div class="var-phone-num" dir="ltr">{{ vAllRows[vPreviewIdx]?.[vPhoneCol] }}</div>
            </template>
            <div class="phone-bubble empty" v-else>الرسالة ستظهر هنا بعد التحميل…</div>
          </div>
        </div>
        <!-- Navigation -->
        <div class="var-nav" v-if="vAllRows.length > 1">
          <button class="var-nav-btn" :disabled="vPreviewIdx === 0" @click="vPreviewIdx--">
            <span v-html="icon('chevron', 13)" style="transform:rotate(90deg);display:inline-flex" />
            السابق
          </button>
          <span class="var-nav-info">رقم {{ vPreviewIdx + 1 }} من {{ vTotalRows }}</span>
          <button class="var-nav-btn" :disabled="vPreviewIdx >= vAllRows.length - 1" @click="vPreviewIdx++">
            التالي
            <span v-html="icon('chevron', 13)" style="transform:rotate(-90deg);display:inline-flex" />
          </button>
        </div>
        <div class="var-nav-hint" v-if="vAllRows.length">
          المعاينة الأولى: {{ vAllRows[0]?.[vPhoneCol] }}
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

  <!-- ── Scheduled Tab ── -->
  <div v-if="tab === 'scheduled'">
    <div v-if="scheduledLoading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!scheduled.length" class="empty-state">لا توجد رسائل مجدولة</div>
    <div v-else class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>#</th>
            <th>النوع</th>
            <th>الرسالة</th>
            <th>وقت الإرسال</th>
            <th>الحالة</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in scheduled" :key="row.id">
            <td style="color:var(--muted);font-size:12px">{{ row.id }}</td>
            <td>
              <span class="badge">{{ schedTypeLabel(row.type) }}</span>
            </td>
            <td class="sms-log-msg" :title="row.message">{{ row.message }}</td>
            <td style="white-space:nowrap;font-size:12px">{{ fDT(row.scheduled_at * 1000) }}</td>
            <td>
              <span class="badge" :class="schedStatusClass(row.status)">{{ schedStatusLabel(row.status) }}</span>
              <div v-if="row.result" style="font-size:11px;color:var(--muted);margin-top:3px">{{ row.result }}</div>
            </td>
            <td>
              <button
                v-if="row.status === 'pending'"
                class="btn sm danger"
                @click="doCancelScheduled(row.id)"
              >إلغاء</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ── Variable Preview Modal ── -->
  <Teleport to="body">
    <div v-if="vPreviewOpen" class="picker-overlay" @click.self="vPreviewOpen=false">
      <div class="picker-modal vpreview-modal">
        <div class="picker-hd">
          <span><span v-html="icon('eye', 15)" style="margin-left:6px" /> معاينة أول السجلات</span>
          <button class="picker-close" @click="vPreviewOpen=false" v-html="icon('close', 16)" />
        </div>
        <div class="picker-list" style="padding:0">
          <div v-for="(row, i) in vAllRows" :key="i" class="vpreview-row">
            <div class="vpreview-row-hd">
              <span class="vpreview-num">{{ i + 1 }}</span>
              <span class="vpreview-phone" dir="ltr">
                <span v-html="icon('phone', 12)" /> {{ row[vPhoneCol] }}
              </span>
              <span class="vpreview-parts">العدد: {{ previewParts(substituteRow(vMessage, row)) }}</span>
            </div>
            <div class="vpreview-msg" v-html="highlightVars(substituteRow(vMessage, row), row)" />
          </div>
          <div v-if="!vAllRows.length" class="picker-empty">لا توجد بيانات</div>
        </div>
        <div class="picker-ft">
          <span class="picker-ft-info">{{ vAllRows.length }} سجل</span>
          <button class="btn" @click="vPreviewOpen=false">إغلاق</button>
        </div>
      </div>
    </div>
  </Teleport>

  <!-- ── Member Picker Modal ── -->
  <Teleport to="body">
    <div v-if="pickerOpen" class="picker-overlay" @click.self="pickerOpen=false">
      <div class="picker-modal">

        <div class="picker-hd">
          <span>اختر المستثنين من الإرسال</span>
          <button class="picker-close" @click="pickerOpen=false" v-html="icon('close', 16)" />
        </div>

        <div class="picker-toolbar">
          <div class="picker-search-wrap">
            <span v-html="icon('search', 14)" class="picker-search-icon" />
            <input v-model="pickerSearch" class="picker-search" placeholder="بحث بالاسم أو الرقم…" autofocus />
            <button v-if="pickerSearch" class="picker-search-clear" @click="pickerSearch=''" v-html="icon('close', 12)" />
          </div>
          <div class="picker-sel-actions">
            <button @click="selectAll(true)">تحديد الكل</button>
            <button @click="selectAll(false)">إلغاء الكل</button>
          </div>
        </div>

        <div class="picker-list" v-if="!pickerLoading">
          <label
            v-for="m in filteredMembers"
            :key="m.phone"
            class="picker-row"
            :class="{ excluded: pendingSet.has(m.phone) }"
          >
            <input
              type="checkbox"
              :checked="pendingSet.has(m.phone)"
              @change="toggleMember(m.phone)"
            />
            <span class="picker-name">{{ m.name }}</span>
            <span class="picker-phone" dir="ltr">{{ m.phone }}</span>
            <span v-if="m.extra" class="picker-extra">{{ m.extra }}</span>
          </label>
          <div v-if="!filteredMembers.length" class="picker-empty">لا توجد نتائج</div>
        </div>
        <div v-else class="picker-list picker-loading">جاري تحميل القائمة…</div>

        <div class="picker-ft">
          <span class="picker-ft-info">
            <template v-if="pendingSet.size">{{ pendingSet.size }} مشترك سيُستثنى</template>
            <template v-else>لم يُحدَّد أي استثناء</template>
          </span>
          <button class="btn" @click="pickerOpen=false">إلغاء</button>
          <button class="btn primary" @click="confirmExclude">تأكيد</button>
        </div>

      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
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

// Send time (send tab)
const sendTime = ref('now')   // 'now' | 'later'
const sendAt   = ref('')      // datetime-local string

// Send time (variable tab)
const vSendTime = ref('now')
const vSendAt   = ref('')

// Scheduled tab
const scheduled        = ref([])
const scheduledLoading = ref(false)
const scheduledPending = computed(() => scheduled.value.filter(r => r.status === 'pending').length)

// Min datetime (1 minute from now)
const minDT = computed(() => {
  const d = new Date(Date.now() + 60000)
  return d.toISOString().slice(0, 16)
})

// Excluded phones (confirmed Set)
const excludedSet = ref(new Set())

// Picker state
const pickerOpen    = ref(false)
const pickerLoading = ref(false)
const pickerSearch  = ref('')
const pickerMembers = ref([])   // loaded members for current group
const pendingSet    = ref(new Set()) // working copy while picker is open

const GROUP_LABELS = {
  bb_expired:  'برودباند — منتهو الاشتراك',
  bb_expiring: 'برودباند — ينتهي خلال 3 أيام',
  bb_all:      'برودباند — الكل',
  sub_expired: 'هوتسبوت — منتهو الاشتراك',
  sub_expiring:'هوتسبوت — ينتهي خلال 3 أيام',
  sub_all:     'هوتسبوت — الكل',
}
const groupLabel = (g) => GROUP_LABELS[g] || g

const form = ref({
  mode:   'group',
  group:  'bb_expired',
  phones: '',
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
  const len      = text.length
  const single   = isUnicode ? 70 : 160
  const multi    = isUnicode ? 67 : 153
  const parts    = len === 0 ? 1 : (len <= single ? 1 : Math.ceil(len / multi))
  const remaining = parts === 1 ? single - len : parts * multi - len
  msgInfo.value = { len, parts, remaining, unicode: isUnicode }
}
analyzeMsg()

// ── Recipients ───────────────────────────────────────────────────────────────

const validPhones = computed(() => [
  ...new Set(
    form.value.phones
      .split(/[\n,;\s]+/)
      .map(p => p.trim())
      .filter(p => /^\d{7,15}$/.test(p))
  )
])

const recipientCount = computed(() => {
  if (form.value.mode === 'manual') return validPhones.value.length
  return Math.max(0, (groupCount.value ?? 0) - excludedSet.value.size)
})

const canSend = computed(() => !!form.value.message && recipientCount.value > 0)

// ── Group ────────────────────────────────────────────────────────────────────

function onGroupChange() {
  excludedSet.value  = new Set()
  pickerMembers.value = []
  fetchGroupCount()
}

async function fetchGroupCount() {
  groupCount.value = null
  try {
    const r = await api('/sms/group-count?group=' + form.value.group)
    groupCount.value = r.count
  } catch { groupCount.value = 0 }
}

// ── Picker ───────────────────────────────────────────────────────────────────

const filteredMembers = computed(() => {
  const q = pickerSearch.value.trim().toLowerCase()
  if (!q) return pickerMembers.value
  return pickerMembers.value.filter(m =>
    m.name?.toLowerCase().includes(q) || m.phone?.includes(q)
  )
})

async function openPicker() {
  pickerSearch.value = ''
  pendingSet.value   = new Set(excludedSet.value) // copy current exclusions
  pickerOpen.value   = true

  if (pickerMembers.value.length) return  // already loaded for this group
  pickerLoading.value = true
  try {
    const r = await api('/sms/group-members?group=' + form.value.group)
    pickerMembers.value = r.members
  } catch (e) { fail(e) }
  finally { pickerLoading.value = false }
}

function toggleMember(phone) {
  const s = new Set(pendingSet.value)
  s.has(phone) ? s.delete(phone) : s.add(phone)
  pendingSet.value = s
}

function selectAll(exclude) {
  if (exclude) {
    pendingSet.value = new Set(filteredMembers.value.map(m => m.phone))
  } else {
    // only deselect what's visible in filter
    const s = new Set(pendingSet.value)
    filteredMembers.value.forEach(m => s.delete(m.phone))
    pendingSet.value = s
  }
}

function confirmExclude() {
  excludedSet.value = new Set(pendingSet.value)
  pickerOpen.value  = false
  // sync groupCount display: subtract excluded from total
  // (count was fetched without exclusion so we keep raw count)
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
  if (sendTime.value === 'later' && !sendAt.value) return

  const isScheduled = sendTime.value === 'later'
  const scheduledUnix = isScheduled ? Math.floor(new Date(sendAt.value).getTime() / 1000) : 0

  if (isScheduled) {
    if (!confirm(`سيتم جدولة الإرسال لـ ${recipientCount.value} مستلم في ${sendAt.value}. تأكيد؟`)) return
  } else {
    const total = recipientCount.value * msgInfo.value.parts
    if (!confirm(`سيتم إرسال ${total} رسالة إلى ${recipientCount.value} مستلم. هل أنت متأكد؟`)) return
  }

  sending.value = true
  try {
    const payload = {
      mode:    form.value.mode,
      sender:  form.value.sender,
      message: form.value.message,
    }
    if (form.value.mode === 'group') {
      payload.group = form.value.group
      if (excludedSet.value.size) payload.exclude = [...excludedSet.value].join('\n')
    } else {
      payload.phones = validPhones.value.join('\n')
    }

    if (isScheduled) {
      payload.type         = form.value.mode
      payload.scheduled_at = scheduledUnix
      await api('/sms/schedule', { method: 'POST', data: payload })
      toast('تمت الجدولة بنجاح')
      sendAt.value   = ''
      sendTime.value = 'now'
      scheduled.value = []  // force reload on next visit
    } else {
      const r = await api('/sms/send', { method: 'POST', data: payload })
      toast(`تم الإرسال بنجاح إلى ${r.sent} مستلم`)
      loadBalance()
    }
    form.value.message = ''
    analyzeMsg()
  } catch (e) { fail(e) }
  finally { sending.value = false }
}

// ── Variable Excel ───────────────────────────────────────────────────────────

const vFile        = ref(null)
const vParsing     = ref(false)
const vColumns     = ref([])     // [{letter, header}]
const vAllRows     = ref([])     // all preview rows (up to 200)
const vTotalRows   = ref(0)
const vPhoneCol    = ref('A')
const vSender      = ref('')
const vMessage     = ref('')
const vSending     = ref(false)
const vResult      = ref(null)
const vMsgRef      = ref(null)
const vMsgInfo     = ref({ len: 0, unicode: true, parts: 1 })
const vPreviewIdx  = ref(0)
const vPreviewOpen = ref(false)

function onVarFile(e) {
  vFile.value    = e.target.files[0] || null
  vColumns.value = []
  vAllRows.value = []
  vResult.value  = null
  vPreviewIdx.value = 0
}

function clearVarFile() {
  vFile.value    = null
  vColumns.value = []
  vAllRows.value = []
  vResult.value  = null
  vPreviewIdx.value = 0
}

async function parseFile() {
  if (!vFile.value) return
  vParsing.value   = true
  vColumns.value   = []
  vAllRows.value   = []
  vPreviewIdx.value = 0
  try {
    const fd = new FormData()
    fd.append('file', vFile.value)
    const r = await api('/sms/parse-variable', { method: 'POST', data: fd })
    vColumns.value   = r.columns
    vAllRows.value   = r.preview       // up to 200 rows
    vTotalRows.value = r.total_rows ?? r.preview.length
    if (r.columns.length) vPhoneCol.value = r.columns[0].letter
  } catch (e) { fail(e) }
  finally { vParsing.value = false }
}

function analyzeVarMsg() {
  const text = vMessage.value
  let isUnicode = false
  for (const ch of text) {
    if (!GSM_CHARS.has(ch)) { isUnicode = true; break }
  }
  const len     = text.length
  const single  = isUnicode ? 70 : 160
  const multi   = isUnicode ? 67 : 153
  const parts   = len === 0 ? 1 : (len <= single ? 1 : Math.ceil(len / multi))
  vMsgInfo.value = { len, unicode: isUnicode, parts }
}

function substituteRow(template, row) {
  if (!row) return template
  let text = template
  for (const [letter, val] of Object.entries(row)) {
    text = text.replaceAll('{' + letter + '}', val)
  }
  return text
}

function highlightVars(substituted, row) {
  // Escape HTML then wrap each substituted value in bold
  let html = substituted.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
  for (const val of Object.values(row)) {
    if (!val) continue
    const escaped = val.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
    html = html.replace(new RegExp(escaped, 'g'), `<strong style="color:var(--primary)">${val}</strong>`)
  }
  return html
}

function previewParts(text) {
  let isUnicode = false
  for (const ch of text) { if (!GSM_CHARS.has(ch)) { isUnicode = true; break } }
  const single = isUnicode ? 70 : 160
  const multi  = isUnicode ? 67 : 153
  const len    = text.length
  return len === 0 ? 1 : (len <= single ? 1 : Math.ceil(len / multi))
}

function insertVar(letter) {
  const el = vMsgRef.value
  if (!el) { vMessage.value += '{' + letter + '}'; analyzeVarMsg(); return }
  const start = el.selectionStart
  const end   = el.selectionEnd
  const ins   = '{' + letter + '}'
  vMessage.value = vMessage.value.slice(0, start) + ins + vMessage.value.slice(end)
  nextTick(() => { el.selectionStart = el.selectionEnd = start + ins.length; el.focus(); analyzeVarMsg() })
}

async function doSendVariable() {
  if (vSending.value || !vMessage.value || !vFile.value) return
  if (vSendTime.value === 'later' && !vSendAt.value) return

  const isScheduled = vSendTime.value === 'later'

  if (isScheduled) {
    if (!confirm(`سيتم جدولة إرسال رسالة مخصصة لـ ${vTotalRows.value} مستلم في ${vSendAt.value}. تأكيد؟`)) return
  } else {
    if (!confirm(`سيتم إرسال رسالة مخصصة لكل صف في الملف. هل أنت متأكد؟`)) return
  }

  vSending.value = true
  vResult.value  = null
  try {
    if (isScheduled) {
      const scheduledUnix = Math.floor(new Date(vSendAt.value).getTime() / 1000)
      // Send rows as JSON payload (not FormData — file not needed for scheduling)
      const r = await api('/sms/schedule', {
        method: 'POST',
        data: {
          type:         'variable',
          sender:       vSender.value,
          message:      vMessage.value,
          phone_col:    vPhoneCol.value,
          rows:         vAllRows.value,
          scheduled_at: scheduledUnix,
        }
      })
      toast('تمت الجدولة بنجاح')
      vSendAt.value   = ''
      vSendTime.value = 'now'
      scheduled.value = []
    } else {
      const fd = new FormData()
      fd.append('file',      vFile.value)
      fd.append('phone_col', vPhoneCol.value)
      fd.append('sender',    vSender.value)
      fd.append('message',   vMessage.value)
      const r = await api('/sms/send-variable', { method: 'POST', data: fd })
      vResult.value = r
      if (r.sent > 0) {
        toast(`تم الإرسال بنجاح إلى ${r.sent} مستلم`)
        loadBalance()
      }
    }
  } catch (e) { fail(e) }
  finally { vSending.value = false }
}

// ── Scheduled ────────────────────────────────────────────────────────────────

const SCHED_TYPE = { variable: 'متغير', manual: 'يدوي', group: 'مجموعة' }
const schedTypeLabel = (t) => SCHED_TYPE[t] || t

function schedStatusLabel(s) {
  return { pending: 'بانتظار الإرسال', sent: 'تم الإرسال', failed: 'فشل', cancelled: 'ملغى', processing: 'جاري…' }[s] || s
}
function schedStatusClass(s) {
  return { pending: 'blue', sent: 'green', failed: 'red', cancelled: '', processing: '' }[s] || ''
}

async function loadScheduled() {
  scheduledLoading.value = true
  try { scheduled.value = (await api('/sms/scheduled')).rows }
  catch (e) { fail(e) }
  finally { scheduledLoading.value = false }
}

async function doCancelScheduled(id) {
  if (!confirm('إلغاء هذه الرسالة المجدولة؟')) return
  try {
    await api(`/sms/scheduled/${id}`, { method: 'DELETE' })
    toast('تم الإلغاء')
    scheduled.value = scheduled.value.map(r => r.id === id ? { ...r, status: 'cancelled' } : r)
  } catch (e) { fail(e) }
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
.sms-phone-count { font-size:12px; color:var(--muted); margin-top:5px; display:flex; align-items:center; gap:5px }
.sms-minus { color:var(--muted) }
.sms-excluded-count { color:var(--danger, #dc2626); font-weight:600 }
.sms-eq { color:var(--muted) }

/* Picker button */
.sms-picker-btn {
  display:inline-flex; align-items:center; gap:6px; margin-top:8px;
  padding:6px 14px; border:1px dashed var(--primary); border-radius:20px;
  background:none; cursor:pointer; font-size:12px; color:var(--primary);
  transition:.15s;
}
.sms-picker-btn:hover { background:color-mix(in srgb, var(--primary) 8%, transparent) }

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
.phone-frame { background:linear-gradient(135deg,#1e1e2e,#2d2d44); border-radius:28px; padding:12px; box-shadow:0 8px 32px #0003 }
.phone-screen { background:#111; border-radius:20px; min-height:300px; padding:16px 12px; display:flex; flex-direction:column; gap:12px }
.phone-header { display:flex; align-items:center; gap:6px; color:#aaa; font-size:11px; font-weight:700; letter-spacing:.05em }
.phone-bubble { background:#2a2a2a; border-radius:12px 12px 12px 2px; padding:10px 14px; color:#e5e5e5; font-size:13px; line-height:1.6; word-break:break-word; white-space:pre-wrap; direction:rtl; max-height:200px; overflow:auto }
.phone-bubble.empty { color:#555; font-style:italic }
.preview-info { font-size:11px; color:var(--muted); margin-top:10px; display:flex; flex-direction:column; gap:3px; text-align:center }

/* Log table */
.sms-log-msg { max-width:220px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:12px }

/* ── Picker modal ── */
.picker-overlay {
  position:fixed; inset:0; background:#0007; z-index:1000;
  display:flex; align-items:center; justify-content:center; padding:16px;
}
.picker-modal {
  background:var(--bg, #fff); border-radius:16px; width:100%; max-width:560px;
  max-height:85vh; display:flex; flex-direction:column;
  box-shadow:0 20px 60px #0004; overflow:hidden;
}
.picker-hd {
  display:flex; align-items:center; justify-content:space-between;
  padding:16px 20px; border-bottom:1px solid var(--line);
  font-weight:700; font-size:15px;
}
.picker-close { background:none; border:none; cursor:pointer; color:var(--muted); display:flex; padding:4px }
.picker-close:hover { color:var(--ink) }

.picker-toolbar { padding:12px 16px; border-bottom:1px solid var(--line); display:flex; flex-direction:column; gap:8px }
.picker-search-wrap { position:relative; display:flex; align-items:center }
.picker-search-icon { position:absolute; right:10px; color:var(--muted); pointer-events:none; display:flex }
.picker-search {
  width:100%; border:1px solid var(--line); border-radius:8px; padding:8px 34px 8px 30px;
  background:var(--surface); color:var(--ink); font-size:13px; outline:none; box-sizing:border-box;
}
.picker-search:focus { border-color:var(--primary) }
.picker-search-clear { position:absolute; left:8px; background:none; border:none; cursor:pointer; color:var(--muted); display:flex; padding:0 }
.picker-sel-actions { display:flex; gap:8px }
.picker-sel-actions button {
  padding:4px 12px; border:1px solid var(--line); border-radius:20px; background:var(--surface);
  cursor:pointer; font-size:11px; color:var(--muted); transition:.15s;
}
.picker-sel-actions button:hover { border-color:var(--primary); color:var(--primary) }

.picker-list { flex:1; overflow-y:auto; padding:4px 0 }
.picker-loading { display:flex; align-items:center; justify-content:center; color:var(--muted); font-size:13px; min-height:120px }
.picker-row {
  display:flex; align-items:center; gap:10px; padding:9px 20px;
  cursor:pointer; transition:background .1s; font-size:13px;
}
.picker-row:hover { background:var(--surface) }
.picker-row.excluded { background:color-mix(in srgb, var(--danger, #dc2626) 6%, transparent) }
.picker-row input[type=checkbox] { width:16px; height:16px; cursor:pointer; flex-shrink:0; accent-color:var(--danger, #dc2626) }
.picker-name { flex:1; font-weight:500 }
.picker-phone { font-size:12px; color:var(--muted); font-family:monospace; direction:ltr }
.picker-extra { font-size:11px; color:var(--muted); background:var(--surface); padding:1px 6px; border-radius:8px; border:1px solid var(--line) }
.picker-empty { padding:24px; text-align:center; color:var(--muted); font-size:13px }

.picker-ft {
  display:flex; align-items:center; gap:10px; padding:14px 20px;
  border-top:1px solid var(--line); background:var(--surface);
}
.picker-ft-info { flex:1; font-size:13px; color:var(--muted) }

/* ── Variable Excel tab ── */
.var-upload-section { margin-bottom:16px }
.var-upload-row { display:flex; gap:8px; align-items:center; margin-bottom:6px }
.var-file-label {
  flex:1; display:flex; align-items:center; gap:8px; padding:9px 14px;
  border:1px dashed var(--line); border-radius:8px; cursor:pointer;
  font-size:13px; color:var(--muted); background:var(--surface);
  overflow:hidden; white-space:nowrap; text-overflow:ellipsis; transition:border-color .15s;
}
.var-file-label:hover { border-color:var(--primary); color:var(--primary) }
.var-file-input { display:none }

.var-file-loaded {
  display:inline-flex; align-items:center; gap:7px; margin-top:8px;
  padding:5px 10px 5px 14px; border-radius:20px; font-size:12px;
  background:var(--surface); border:1px solid var(--line); color:var(--muted);
}
.var-file-clear {
  background:none; border:none; cursor:pointer; color:var(--muted);
  display:flex; padding:0; border-radius:50%; line-height:1;
}
.var-file-clear:hover { color:var(--danger,#dc2626) }

.var-banner {
  margin-top:8px; padding:9px 14px; border-radius:8px; font-size:12px;
  background:color-mix(in srgb,var(--ok,#16a34a) 8%,transparent);
  border:1px solid color-mix(in srgb,var(--ok,#16a34a) 25%,transparent);
  color:color-mix(in srgb,var(--ok,#16a34a) 90%,#000);
}

.var-section { margin-bottom:18px }
.var-section-title {
  font-size:13px; font-weight:700; color:var(--ink); margin-bottom:10px;
  padding-bottom:6px; border-bottom:1px solid var(--line);
}
.var-row-count { font-size:12px; color:var(--muted); display:flex; align-items:center; gap:5px; margin-top:4px }

/* Data table */
.var-table-wrap { overflow-x:auto; border-radius:8px; border:1px solid var(--line) }
.var-table { width:100%; border-collapse:collapse; font-size:12px; min-width:300px }
.var-table th { background:var(--surface); padding:7px 10px; text-align:right; font-weight:700; color:var(--muted); border-bottom:1px solid var(--line); white-space:nowrap }
.var-table td { padding:6px 10px; border-bottom:1px solid var(--line); color:var(--ink) }
.var-table tr:last-child td { border-bottom:none }
.var-th-num, .var-td-num { width:36px; text-align:center; color:var(--muted); font-weight:600 }
.var-th-phone { background:color-mix(in srgb,#ef4444 8%,transparent) !important; color:#b91c1c !important }
.var-td-phone { color:#b91c1c; font-family:monospace; font-weight:600 }

/* Variable chips */
.var-chips-section { margin-top:10px }
.var-var-hints { display:flex; flex-wrap:wrap; gap:6px }
.var-hint-chip {
  display:inline-flex; align-items:center; gap:5px;
  padding:5px 14px; border-radius:20px; font-size:12px; font-weight:600;
  background:var(--surface); border:1px solid var(--line); cursor:pointer;
  color:var(--ink); transition:.15s; user-select:none;
}
.var-hint-chip:hover { background:color-mix(in srgb,var(--primary) 10%,transparent); border-color:var(--primary); color:var(--primary) }

/* Action row */
.var-action-row { display:flex; gap:8px; margin-bottom:12px }

/* Phone navigation */
.var-phone-num { text-align:center; font-size:11px; color:#888; margin-top:4px; font-family:monospace; direction:ltr }
.var-nav { display:flex; align-items:center; justify-content:space-between; margin-top:8px; gap:4px }
.var-nav-btn {
  display:flex; align-items:center; gap:4px; padding:5px 10px;
  border:1px solid var(--line); border-radius:20px; background:var(--surface);
  cursor:pointer; font-size:11px; color:var(--muted); transition:.15s;
}
.var-nav-btn:hover:not(:disabled) { border-color:var(--primary); color:var(--primary) }
.var-nav-btn:disabled { opacity:.4; cursor:default }
.var-nav-info { font-size:11px; color:var(--muted) }
.var-nav-hint { text-align:center; font-size:10px; color:var(--muted); margin-top:4px; font-family:monospace; direction:ltr }

/* Result */
.var-result {
  margin-top:14px; padding:12px 14px; border-radius:10px; font-size:13px;
  display:flex; flex-direction:column; gap:4px;
}
.var-result.success { background:color-mix(in srgb,var(--ok,#16a34a) 10%,transparent); border:1px solid color-mix(in srgb,var(--ok,#16a34a) 30%,transparent); color:var(--ok,#16a34a) }
.var-result.partial { background:color-mix(in srgb,#f59e0b 10%,transparent); border:1px solid color-mix(in srgb,#f59e0b 30%,transparent); color:#92400e }
.var-errors { margin-top:6px; display:flex; flex-direction:column; gap:2px }
.var-error-row { font-size:11px; font-family:monospace; color:var(--danger,#dc2626) }

/* Send time toggle */
.sms-time-tabs { display:flex; gap:4px; margin-bottom:8px }
.sms-time-tabs button {
  display:flex; align-items:center; gap:5px; padding:6px 14px;
  border:1px solid var(--line); border-radius:20px; background:var(--surface);
  cursor:pointer; font-size:12px; color:var(--muted); transition:.15s;
}
.sms-time-tabs button.on { background:var(--primary); border-color:var(--primary); color:#fff }
.sms-time-picker { margin-top:4px }
.sms-time-picker .sms-input { font-size:13px }

/* Tab badge */
.tab-badge {
  display:inline-flex; align-items:center; justify-content:center;
  min-width:18px; height:18px; border-radius:9px; font-size:10px; font-weight:700;
  background:var(--primary); color:#fff; padding:0 5px; margin-right:2px;
}

/* Scheduled tab danger button */
.btn.danger { background:var(--danger, #dc2626); color:#fff; border-color:transparent }
.btn.danger:hover { opacity:.85 }

/* Preview modal rows */
.vpreview-modal { max-width:680px }
.vpreview-row { padding:14px 20px; border-bottom:1px solid var(--line) }
.vpreview-row:last-child { border-bottom:none }
.vpreview-row-hd { display:flex; align-items:center; gap:10px; margin-bottom:7px }
.vpreview-num { width:24px; height:24px; border-radius:50%; background:var(--surface); border:1px solid var(--line); display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; color:var(--muted); flex-shrink:0 }
.vpreview-phone { font-size:12px; font-family:monospace; color:var(--muted); display:flex; align-items:center; gap:5px; flex:1 }
.vpreview-parts { font-size:11px; color:var(--muted); background:var(--surface); border:1px solid var(--line); padding:1px 8px; border-radius:10px }
.vpreview-msg { font-size:13px; color:var(--ink); line-height:1.7; white-space:pre-wrap; word-break:break-word; padding:8px 12px; background:var(--surface); border-radius:8px; border:1px solid var(--line) }
</style>
