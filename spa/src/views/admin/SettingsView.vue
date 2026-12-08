<template>
  <div class="page">
    <div class="page-hd">
      <h2>الإعدادات</h2>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>

    <template v-else>
      <!-- Tabs -->
      <div class="tabs">
        <button :class="{ on: tab === 'general' }" @click="tab='general'">
          <span v-html="icon('settings', 15)" /> عام
        </button>
        <button :class="{ on: tab === 'cards' }" @click="tab='cards'">
          <span v-html="icon('card', 15)" /> البطاقات
        </button>
        <button :class="{ on: tab === 'sms' }" @click="tab='sms'">
          <span v-html="icon('phone', 15)" /> SMS
        </button>
        <button :class="{ on: tab === 'telegram' }" @click="tab='telegram'">
          <span v-html="icon('bell', 15)" /> تيليجرام
        </button>
        <button :class="{ on: tab === 'notifications' }" @click="tab='notifications'">
          <span v-html="icon('bell', 15)" /> الإشعارات
        </button>
        <button :class="{ on: tab === 'jawwal' }" @click="tab='jawwal'">
          <span v-html="icon('inbox', 15)" /> جوال
        </button>
      </div>

      <!-- General -->
      <div v-if="tab === 'general'" class="set-section">
        <div class="set-group">
          <h3 class="set-group-title">الشبكة</h3>
          <div class="set-row">
            <label class="set-label">اسم الشبكة</label>
            <input v-model="form.network_name" class="set-input" placeholder="Fast Net" />
          </div>
        </div>

        <div class="set-group">
          <h3 class="set-group-title">الدوام والرواتب</h3>
          <div class="set-row">
            <label class="set-label">ساعات الدوام في اليوم</label>
            <div class="set-input-wrap">
              <input v-model.number="form.shift_hours" class="set-input" type="number" min="1" max="24" />
              <span class="set-unit">ساعة</span>
            </div>
          </div>
          <div class="set-row">
            <label class="set-label">معدل الأوفرتايم</label>
            <div class="set-input-wrap">
              <input v-model.number="form.overtime_rate" class="set-input" type="number" min="0" step="0.01" />
              <span class="set-unit">₪ / ساعة</span>
            </div>
          </div>
        </div>

        <div class="set-footer">
          <button class="btn primary" @click="save" :disabled="saving">
            {{ saving ? 'جاري الحفظ…' : 'حفظ' }}
          </button>
        </div>
      </div>

      <!-- Cards -->
      <div v-if="tab === 'cards'" class="set-section">
        <div class="set-group">
          <h3 class="set-group-title">التكاليف والأرباح</h3>
          <div class="set-row">
            <div>
              <label class="set-label">حصة المزود من كل بطاقة</label>
              <p class="set-desc">تُحفظ مع كل دفعة استيراد — تغييرها لا يؤثر على الدفعات السابقة</p>
            </div>
            <div class="set-input-wrap">
              <input v-model.number="form.provider_share_pct" class="set-input" type="number" min="0" max="100" step="0.01" />
              <span class="set-unit">%</span>
            </div>
          </div>
        </div>

        <div class="set-group">
          <h3 class="set-group-title">ورق الصفحات (الافتراضي)</h3>
          <div class="set-row">
            <label class="set-label">عدد البطاقات في الصفحة</label>
            <div class="set-input-wrap">
              <input v-model.number="form.sheet_cards" class="set-input" type="number" min="1" />
              <span class="set-unit">بطاقة</span>
            </div>
          </div>
          <div class="set-row">
            <label class="set-label">سعر بطاقة الصفحة</label>
            <div class="set-input-wrap">
              <input v-model.number="form.sheet_card_price" class="set-input" type="number" min="0" step="0.01" />
              <span class="set-unit">₪</span>
            </div>
          </div>
          <div class="set-row">
            <label class="set-label">سعر الصفحة الكاملة</label>
            <div class="set-input-wrap">
              <input v-model.number="form.sheet_price" class="set-input" type="number" min="0" step="0.01" />
              <span class="set-unit">₪</span>
            </div>
          </div>
        </div>

        <div class="set-footer">
          <button class="btn primary" @click="save" :disabled="saving">
            {{ saving ? 'جاري الحفظ…' : 'حفظ' }}
          </button>
        </div>
      </div>

      <!-- SMS -->
      <div v-if="tab === 'sms'" class="set-section">
        <div class="set-group">
          <h3 class="set-group-title">بيانات الحساب (HotSMS)</h3>
          <div class="set-row">
            <label class="set-label">اسم المستخدم</label>
            <input v-model="form.sms_username" class="set-input" placeholder="username" autocomplete="off" />
          </div>
          <div class="set-row">
            <label class="set-label">كلمة المرور</label>
            <input v-model="form.sms_password" class="set-input" type="password" placeholder="••••••" autocomplete="new-password" />
          </div>
        </div>

        <div class="set-group">
          <h3 class="set-group-title">إعدادات الإرسال</h3>
          <div class="set-row">
            <div>
              <label class="set-label">المُرسِل الافتراضي (Sender ID)</label>
              <p class="set-desc">يظهر للمستلم بدلاً من رقم الهاتف — 11 حرف كحد أقصى</p>
            </div>
            <input v-model="form.sms_sender" class="set-input" placeholder="FASTNET" maxlength="11" style="max-width:160px" />
          </div>
        </div>

        <div class="set-footer">
          <button class="btn primary" @click="save" :disabled="saving">
            {{ saving ? 'جاري الحفظ…' : 'حفظ' }}
          </button>
        </div>
      </div>
      <!-- Telegram -->
      <div v-if="tab === 'telegram'" class="set-section">

        <!-- Configured banner -->
        <div v-if="tg.configured" class="tg-banner ok">
          <span v-html="icon('check', 16)" />
          البوت مفعّل — {{ tg.botName || form.telegram_bot_token.slice(0,12) + '…' }}
          <button class="btn sm" style="margin-right:auto" @click="tg.configured=false">تعديل</button>
        </div>

        <!-- Wizard -->
        <template v-else>

          <!-- Step 1: Token -->
          <div class="tg-step" :class="{ done: tg.step > 1 }">
            <div class="tg-step-hd">
              <span class="tg-num">١</span>
              <span>إنشاء البوت والحصول على التوكن</span>
              <span v-if="tg.step > 1" class="tg-ok" v-html="icon('check', 14)" />
            </div>
            <template v-if="tg.step === 1">
              <ol class="tg-instructions">
                <li>افتح تيليجرام وابحث عن <strong>@BotFather</strong></li>
                <li>أرسل الأمر <code>/newbot</code></li>
                <li>اختر اسماً للبوت ثم username ينتهي بـ <code>bot</code></li>
                <li>انسخ التوكن الذي يرسله BotFather وألصقه هنا:</li>
              </ol>
              <div class="tg-row">
                <input v-model="form.telegram_bot_token" class="set-input" style="max-width:100%;flex:1"
                  placeholder="123456789:AAF..." dir="ltr" />
                <button class="btn primary" :disabled="tg.verifying || !form.telegram_bot_token"
                  @click="verifyToken">
                  {{ tg.verifying ? 'جاري التحقق…' : 'تحقق' }}
                </button>
              </div>
              <p v-if="tg.tokenError" class="tg-error">{{ tg.tokenError }}</p>
            </template>
            <div v-else class="tg-done-label">{{ tg.botName }}</div>
          </div>

          <!-- Step 2: Chat ID -->
          <div class="tg-step" :class="{ locked: tg.step < 2, done: tg.step > 2 }">
            <div class="tg-step-hd">
              <span class="tg-num">٢</span>
              <span>تحديد مكان استقبال الإشعارات</span>
              <span v-if="tg.step > 2" class="tg-ok" v-html="icon('check', 14)" />
            </div>
            <template v-if="tg.step === 2">
              <ol class="tg-instructions">
                <li>افتح تيليجرام وأرسل أي رسالة للبوت <strong>{{ tg.botName }}</strong></li>
                <li>أو أضف البوت لمجموعة وأرسل رسالة فيها</li>
                <li>ثم اضغط <strong>"جلب Chat ID تلقائياً"</strong></li>
              </ol>
              <p class="tg-field-label">Chat ID للحضور والانصراف والإشعارات العامة</p>
              <div class="tg-row">
                <input v-model="form.telegram_chat_id" class="set-input" style="max-width:200px"
                  placeholder="-1001234567890" dir="ltr" />
                <button class="btn" :disabled="tg.fetchingId" @click="fetchChatId('main')">
                  {{ tg.fetchingId === 'main' ? 'جاري الجلب…' : 'جلب تلقائياً' }}
                </button>
              </div>
              <p v-if="tg.chatName" class="tg-hint">تم اكتشاف: {{ tg.chatName }}</p>
              <p v-if="tg.chatError" class="tg-error">{{ tg.chatError }}</p>

              <p class="tg-field-label" style="margin-top:12px">Chat ID لتسليم المهام (اختياري — اتركه فارغاً لاستخدام نفس الـ Chat أعلاه)</p>
              <div class="tg-row">
                <input v-model="form.telegram_tasks_chat_id" class="set-input" style="max-width:200px"
                  placeholder="-1001234567890" dir="ltr" />
                <button class="btn" :disabled="tg.fetchingId" @click="fetchChatId('tasks')">
                  {{ tg.fetchingId === 'tasks' ? 'جاري الجلب…' : 'جلب تلقائياً' }}
                </button>
              </div>
              <p v-if="tg.tasksChatName" class="tg-hint">تم اكتشاف: {{ tg.tasksChatName }}</p>

              <p class="tg-field-label" style="margin-top:12px">Chat ID للمالية — السلف والرواتب (اختياري — اتركه فارغاً لاستخدام نفس الـ Chat أعلاه)</p>
              <div class="tg-row">
                <input v-model="form.telegram_finance_chat_id" class="set-input" style="max-width:200px"
                  placeholder="-1001234567890" dir="ltr" />
                <button class="btn" :disabled="tg.fetchingId" @click="fetchChatId('finance')">
                  {{ tg.fetchingId === 'finance' ? 'جاري الجلب…' : 'جلب تلقائياً' }}
                </button>
              </div>
              <p v-if="tg.financeChatName" class="tg-hint">تم اكتشاف: {{ tg.financeChatName }}</p>

              <p class="tg-field-label" style="margin-top:12px">Chat ID لإشعارات المتجر — طلبات PalPay، تنبيهات المخزون (اختياري — اتركه فارغاً لاستخدام نفس Chat المالية)</p>
              <div class="tg-row">
                <input v-model="form.telegram_store_chat_id" class="set-input" style="max-width:200px"
                  placeholder="-1001234567890" dir="ltr" />
                <button class="btn" :disabled="tg.fetchingId" @click="fetchChatId('store')">
                  {{ tg.fetchingId === 'store' ? 'جاري الجلب…' : 'جلب تلقائياً' }}
                </button>
              </div>
              <p v-if="tg.storeChatName" class="tg-hint">تم اكتشاف: {{ tg.storeChatName }}</p>

              <div class="tg-row" style="margin-top:8px">
                <button class="btn primary" :disabled="!form.telegram_chat_id" @click="tg.step=3">
                  التالي
                </button>
              </div>
            </template>
            <div v-else-if="tg.step > 2" class="tg-done-label">
              حضور: {{ form.telegram_chat_id }}<span v-if="form.telegram_tasks_chat_id"> · مهام: {{ form.telegram_tasks_chat_id }}</span><span v-if="form.telegram_finance_chat_id"> · مالية: {{ form.telegram_finance_chat_id }}</span>
            </div>
          </div>

          <!-- Step 3: Test + Save -->
          <div class="tg-step" :class="{ locked: tg.step < 3 }">
            <div class="tg-step-hd">
              <span class="tg-num">٣</span>
              <span>اختبار الإرسال والحفظ</span>
            </div>
            <template v-if="tg.step >= 3">
              <p class="tg-instructions" style="padding:0 4px">
                اضغط لإرسال رسالة تجريبية للتأكد من أن الإعدادات صحيحة، ثم احفظ.
              </p>
              <div class="tg-row">
                <button class="btn" :disabled="tg.testing" @click="testTelegram">
                  {{ tg.testing ? 'جاري الإرسال…' : 'إرسال رسالة تجريبية' }}
                </button>
                <span v-if="tg.testOk" class="tg-ok" v-html="icon('check', 15)" />
                <span v-if="tg.testOk" style="font-size:13px;color:var(--ok)">وصلت الرسالة ✓</span>
              </div>
              <p v-if="tg.testError" class="tg-error">{{ tg.testError }}</p>
              <div class="set-footer" style="margin-top:16px">
                <button class="btn primary" :disabled="tg.saving" @click="saveTelegram">
                  {{ tg.saving ? 'جاري الحفظ…' : 'حفظ إعدادات تيليجرام' }}
                </button>
              </div>
            </template>
          </div>

        </template>
      </div>

      <!-- Notifications tab -->
      <div v-if="tab === 'notifications'" class="set-section">

        <div v-if="!form.telegram_bot_token || !form.telegram_chat_id" class="notif-unconfigured">
          <span v-html="icon('bell', 20)" />
          <div>
            <div class="notif-unconfigured-title">تيليجرام غير مهيأ</div>
            <div class="notif-unconfigured-desc">
              لتفعيل الإشعارات يجب إعداد البوت أولاً من تاب <strong>تيليجرام</strong>
            </div>
          </div>
          <button class="btn sm primary" @click="tab='telegram'">الذهاب لتيليجرام</button>
        </div>

        <template v-else>
          <div class="set-group">
            <h3 class="set-group-title">تفعيل الإشعارات</h3>
            <div class="set-row">
              <div>
                <div class="set-label">الحضور والانصراف</div>
                <p class="set-desc">تسجيل الحضور، الانصراف، الخروجات المؤقتة</p>
              </div>
              <label class="sw">
                <input type="checkbox" v-model="form.tg_attendance_enabled" @change="saveTgToggles" />
                <span class="sw-track" />
              </label>
            </div>
            <div class="set-row">
              <div>
                <div class="set-label">المهام</div>
                <p class="set-desc">تسليم المهام والمهام الإضافية</p>
              </div>
              <label class="sw">
                <input type="checkbox" v-model="form.tg_tasks_enabled" @change="saveTgToggles" />
                <span class="sw-track" />
              </label>
            </div>
            <div class="set-row">
              <div>
                <div class="set-label">المالية — السلف والرواتب</div>
                <p class="set-desc">طلبات السلف، الاعتماد والرفض، صرف الرواتب</p>
              </div>
              <label class="sw">
                <input type="checkbox" v-model="form.tg_finance_enabled" @change="saveTgToggles" />
                <span class="sw-track" />
              </label>
            </div>
          </div>
        </template>

      </div>

      <!-- Jawwal portal tab -->
      <div v-if="tab === 'jawwal'" class="set-section">
        <div class="set-group">
          <h3 class="set-group-title">بيانات بوابة جوال (esales.jawwal.ps)</h3>
          <div class="set-row">
            <label class="set-label">اسم المستخدم</label>
            <input v-model="form.jawwal_portal_username" class="set-input" placeholder="599749909" dir="ltr" autocomplete="off" />
          </div>
          <div class="set-row">
            <label class="set-label">كلمة المرور</label>
            <input v-model="form.jawwal_portal_password" class="set-input" type="password" placeholder="••••••" dir="ltr" autocomplete="new-password" />
          </div>
          <div class="set-row">
            <label class="set-label">كود المستخدم</label>
            <input v-model="form.jawwal_portal_usercode" class="set-input" placeholder="599749909" dir="ltr" autocomplete="off" />
            <small style="color:var(--muted);display:block;margin-top:4px">رقم الهاتف أو كود العميل</small>
          </div>
        </div>

        <div class="set-footer" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
          <button class="btn primary" @click="saveJawwal" :disabled="jwSaving">
            {{ jwSaving ? 'جاري الحفظ…' : 'حفظ' }}
          </button>
          <button class="btn" @click="testJawwal" :disabled="jwTesting">
            {{ jwTesting ? 'جاري الاختبار…' : 'اختبار الاتصال' }}
          </button>
          <span v-if="jwMsg" :style="`color:${jwOk?'var(--ok)':'var(--danger)'}`">{{ jwMsg }}</span>
        </div>
      </div>

    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const settings = useSettingsStore()
const loading = ref(true)
const saving  = ref(false)
const tab     = ref('general')

const form = ref({
  network_name: '', shift_hours: 8, overtime_rate: 0,
  provider_share_pct: 40,
  sheet_cards: 60, sheet_card_price: 0, sheet_price: 0,
  sms_username: '', sms_password: '', sms_sender: '',
  telegram_bot_token: '', telegram_chat_id: '', telegram_tasks_chat_id: '', telegram_finance_chat_id: '', telegram_store_chat_id: '',
  tg_attendance_enabled: true, tg_tasks_enabled: true, tg_finance_enabled: true,
  jawwal_portal_username: '', jawwal_portal_password: '', jawwal_portal_usercode: '',
})

const jwSaving = ref(false)
const jwTesting = ref(false)
const jwMsg = ref('')
const jwOk = ref(false)

const tg = ref({
  step: 1, configured: false,
  botName: '', chatName: '', tasksChatName: '', financeChatName: '', storeChatName: '',
  verifying: false, fetchingId: false, testing: false, saving: false,
  tokenError: '', chatError: '', testError: '', testOk: false,
})

async function load() {
  loading.value = true
  try {
    const s = await api('/admin/settings')
    form.value = {
      network_name:       s.network_name        || '',
      shift_hours:        +s.shift_hours         || 8,
      overtime_rate:      +s.overtime_rate       || 0,
      provider_share_pct: +s.provider_share_pct  || 40,
      sheet_cards:        +s.sheet_cards         || 60,
      sheet_card_price:   +s.sheet_card_price    || 0,
      sheet_price:        +s.sheet_price         || 0,
      sms_username:          s.sms_username            || '',
      sms_password:          s.sms_password            || '',
      sms_sender:            s.sms_sender              || '',
      jawwal_portal_username: s.jawwal_portal_username || '',
      jawwal_portal_password: s.jawwal_portal_password || '',
      jawwal_portal_usercode: s.jawwal_portal_usercode || '',
      telegram_bot_token:        s.telegram_bot_token          || '',
      telegram_chat_id:          s.telegram_chat_id            || '',
      telegram_tasks_chat_id:    s.telegram_tasks_chat_id      || '',
      telegram_finance_chat_id:  s.telegram_finance_chat_id    || '',
      telegram_store_chat_id:    s.telegram_store_chat_id      || '',
      tg_attendance_enabled:     (s.tg_attendance_enabled ?? '1') !== '0',
      tg_tasks_enabled:          (s.tg_tasks_enabled      ?? '1') !== '0',
      tg_finance_enabled:        (s.tg_finance_enabled     ?? '1') !== '0',
    }
    if (form.value.telegram_bot_token && form.value.telegram_chat_id) {
      tg.value.configured = true
      tg.value.botName    = form.value.telegram_bot_token.split(':')[0]
    } else if (form.value.telegram_bot_token) {
      tg.value.step = 2
    }
  } catch (e) { fail(e) }
  finally { loading.value = false }
}

async function verifyToken() {
  tg.value.verifying = true; tg.value.tokenError = ''
  try {
    const r = await api('/admin/settings/telegram/verify', {
      method: 'POST', data: { token: form.value.telegram_bot_token }
    })
    if (r.ok) { tg.value.botName = r.name; tg.value.step = 2 }
    else tg.value.tokenError = r.error || 'خطأ'
  } catch (e) { tg.value.tokenError = 'تعذّر الاتصال' }
  finally { tg.value.verifying = false }
}

async function fetchChatId(target = 'main') {
  tg.value.fetchingId = target; tg.value.chatError = ''
  if (target === 'main') tg.value.chatName = ''
  else if (target === 'tasks') tg.value.tasksChatName = ''
  else if (target === 'finance') tg.value.financeChatName = ''
  else tg.value.storeChatName = ''
  try {
    const r = await api('/admin/settings/telegram/chat-id', {
      method: 'POST', data: { token: form.value.telegram_bot_token }
    })
    if (r.ok) {
      if (target === 'main') {
        form.value.telegram_chat_id = r.chat_id
        tg.value.chatName = r.chat_name || ''
      } else if (target === 'tasks') {
        form.value.telegram_tasks_chat_id = r.chat_id
        tg.value.tasksChatName = r.chat_name || ''
      } else if (target === 'finance') {
        form.value.telegram_finance_chat_id = r.chat_id
        tg.value.financeChatName = r.chat_name || ''
      } else {
        form.value.telegram_store_chat_id = r.chat_id
        tg.value.storeChatName = r.chat_name || ''
      }
    } else {
      tg.value.chatError = r.error || 'خطأ'
    }
  } catch (e) { tg.value.chatError = 'تعذّر الاتصال' }
  finally { tg.value.fetchingId = false }
}

async function testTelegram() {
  tg.value.testing = true; tg.value.testError = ''; tg.value.testOk = false
  try {
    const r = await api('/admin/settings/telegram/test', {
      method: 'POST',
      data: { token: form.value.telegram_bot_token, chat_id: form.value.telegram_chat_id }
    })
    if (r.ok) tg.value.testOk = true
    else tg.value.testError = r.error || 'فشل الإرسال'
  } catch (e) { tg.value.testError = 'تعذّر الاتصال' }
  finally { tg.value.testing = false }
}

async function saveTelegram() {
  tg.value.saving = true
  try {
    await api('/admin/settings', {
      method: 'PUT',
      data: {
        telegram_bot_token:        form.value.telegram_bot_token,
        telegram_chat_id:          form.value.telegram_chat_id,
        telegram_tasks_chat_id:    form.value.telegram_tasks_chat_id,
        telegram_finance_chat_id:  form.value.telegram_finance_chat_id,
        telegram_store_chat_id:    form.value.telegram_store_chat_id,
        tg_attendance_enabled:     form.value.tg_attendance_enabled ? '1' : '0',
        tg_tasks_enabled:          form.value.tg_tasks_enabled      ? '1' : '0',
        tg_finance_enabled:        form.value.tg_finance_enabled     ? '1' : '0',
      }
    })
    tg.value.configured = true
    toast('تم حفظ إعدادات تيليجرام')
  } catch (e) { fail(e) }
  finally { tg.value.saving = false }
}

async function saveTgToggles() {
  if (!tg.value.configured) return
  try {
    await api('/admin/settings', {
      method: 'PUT',
      data: {
        tg_attendance_enabled: form.value.tg_attendance_enabled ? '1' : '0',
        tg_tasks_enabled:      form.value.tg_tasks_enabled      ? '1' : '0',
        tg_finance_enabled:    form.value.tg_finance_enabled     ? '1' : '0',
      }
    })
  } catch (e) { fail(e) }
}

async function save() {
  saving.value = true
  try {
    await api('/admin/settings', { method: 'PUT', data: form.value })
    settings.networkName = form.value.network_name
    document.title = `${form.value.network_name} · دوام`
    toast('تم حفظ الإعدادات')
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

async function saveJawwal() {
  jwSaving.value = true; jwMsg.value = ''
  try {
    await api('/admin/settings', {
      method: 'PUT',
      data: {
        jawwal_portal_username: form.value.jawwal_portal_username,
        jawwal_portal_password: form.value.jawwal_portal_password,
        jawwal_portal_usercode: form.value.jawwal_portal_usercode,
      }
    })
    toast('تم حفظ بيانات جوال')
  } catch (e) { fail(e) }
  finally { jwSaving.value = false }
}

async function testJawwal() {
  jwTesting.value = true; jwMsg.value = ''; jwOk.value = false
  try {
    const r = await api('/admin/jawwal/test', { method: 'POST' })
    jwOk.value = r.ok
    jwMsg.value = r.ok ? '✓ تم الاتصال بنجاح' : (r.error || 'فشل الاتصال')
  } catch (e) {
    jwOk.value = false
    jwMsg.value = e?.response?.data?.error || 'تعذّر الاتصال'
  }
  finally { jwTesting.value = false }
}

onMounted(load)
</script>

<style scoped>
.page-hd { display:flex; align-items:center; justify-content:space-between }

/* Tabs */
.tabs { display:flex; gap:4px; margin-bottom:24px; border-bottom:1px solid var(--line); padding-bottom:0 }
.tabs button {
  display:flex; align-items:center; gap:6px;
  padding:8px 18px; background:none; border:none; border-bottom:2px solid transparent;
  cursor:pointer; color:var(--muted); font-size:13px; font-weight:600;
  margin-bottom:-1px; transition:color .15s, border-color .15s;
}
.tabs button.on { color:var(--primary); border-bottom-color:var(--primary) }
.tabs button:hover:not(.on) { color:var(--ink) }

/* Section */
.set-section { max-width:560px; display:flex; flex-direction:column; gap:20px }

/* Group card */
.set-group {
  background:var(--surface); border:1px solid var(--line);
  border-radius:12px; overflow:hidden;
}
.set-group-title {
  font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.04em;
  padding:12px 20px; border-bottom:1px solid var(--line); margin:0;
  background:color-mix(in srgb, var(--line) 30%, transparent);
}

/* Row */
.set-row {
  display:flex; align-items:center; justify-content:space-between;
  gap:16px; padding:14px 20px; border-bottom:1px solid var(--line);
}
.set-row:last-child { border-bottom:none }
.set-label { font-size:13px; font-weight:500; color:var(--ink); flex-shrink:0 }
.set-desc { font-size:11px; color:var(--muted); margin:3px 0 0; line-height:1.4 }

/* Input */
.set-input {
  border:1px solid var(--line); border-radius:8px; padding:7px 10px;
  background:var(--bg, #fff); color:var(--ink); font-size:14px;
  outline:none; transition:border-color .15s; min-width:0; width:100%;
  max-width:200px; box-sizing:border-box; text-align:left; direction:ltr;
}
.set-input:focus { border-color:var(--primary) }
.set-input-wrap { display:flex; align-items:center; gap:6px; flex-shrink:0 }
.set-unit { font-size:12px; color:var(--muted); white-space:nowrap }

/* Footer */
.set-footer { display:flex; justify-content:flex-end }

/* Telegram wizard */
.tg-banner {
  display:flex; align-items:center; gap:8px;
  padding:12px 16px; border-radius:10px; font-size:13px;
}
.tg-banner.ok { background:color-mix(in srgb,var(--ok) 12%,transparent); color:var(--ok); border:1px solid color-mix(in srgb,var(--ok) 25%,transparent) }

.tg-step {
  background:var(--surface); border:1px solid var(--line);
  border-radius:12px; overflow:hidden; transition:opacity .2s;
}
.tg-step.locked { opacity:.45; pointer-events:none }
.tg-step.done { border-color:color-mix(in srgb,var(--ok) 35%,var(--line)) }

.tg-step-hd {
  display:flex; align-items:center; gap:10px;
  padding:13px 20px; border-bottom:1px solid var(--line);
  font-size:13px; font-weight:600;
  background:color-mix(in srgb, var(--line) 30%, transparent);
}
.tg-step.done .tg-step-hd { background:color-mix(in srgb,var(--ok) 8%,transparent) }

.tg-num {
  width:24px; height:24px; border-radius:50%;
  background:var(--primary); color:#fff;
  display:flex; align-items:center; justify-content:center;
  font-size:12px; font-weight:700; flex-shrink:0;
}
.tg-step.done .tg-num { background:var(--ok) }

.tg-ok { color:var(--ok); display:flex; margin-right:auto }

.tg-instructions {
  margin:0; padding:14px 20px 10px 20px;
  font-size:13px; color:var(--ink); line-height:1.8;
}
.tg-instructions li { margin-bottom:4px }
.tg-instructions code {
  background:color-mix(in srgb,var(--primary) 10%,transparent);
  color:var(--primary); padding:1px 5px; border-radius:4px; font-size:12px;
}

.tg-row {
  display:flex; align-items:center; gap:10px;
  padding:0 20px 16px; flex-wrap:wrap;
}

.tg-done-label {
  padding:10px 20px; font-size:13px; color:var(--ok); direction:ltr;
}

.tg-hint { padding:0 20px 8px; font-size:12px; color:var(--ok); margin:0 }
.tg-error { padding:0 20px 10px; font-size:12px; color:var(--danger); margin:0 }
.tg-field-label { padding:0 20px 6px; font-size:12px; font-weight:600; color:var(--muted); margin:0 }

/* Toggles */
.tg-toggles { padding:4px 20px 4px }
.tg-toggle-row {
  display:flex; align-items:center; justify-content:space-between; gap:16px;
  padding:12px 0; border-bottom:1px solid var(--line);
}
.tg-toggle-row:last-child { border-bottom:none }
.tg-toggle-label { font-size:13px; font-weight:600; color:var(--ink) }
.tg-toggle-desc  { font-size:11px; color:var(--muted); margin-top:2px }

.sw { position:relative; display:inline-flex; cursor:pointer; width:40px; height:22px; flex-shrink:0; direction:ltr }
.sw input { opacity:0; width:0; height:0; position:absolute }
.sw-track {
  position:absolute; inset:0; border-radius:11px;
  background:color-mix(in srgb,var(--muted) 40%,transparent);
  transition:background .2s;
}
.sw-track::after {
  content:''; position:absolute; top:3px; left:3px;
  width:16px; height:16px; border-radius:50%;
  background:#fff; box-shadow:0 1px 3px rgba(0,0,0,.2);
  transition:transform .2s;
}
.sw input:checked + .sw-track { background:var(--ok) }
.sw input:checked + .sw-track::after { transform:translateX(18px) }

/* Notifications unconfigured banner */
.notif-unconfigured {
  display:flex; align-items:center; gap:14px;
  background:var(--surface); border:1px solid var(--line);
  border-radius:12px; padding:16px 20px; color:var(--muted);
}
.notif-unconfigured-title { font-size:14px; font-weight:700; color:var(--ink); margin-bottom:3px }
.notif-unconfigured-desc  { font-size:12px; color:var(--muted); line-height:1.5 }
.notif-unconfigured > div { flex:1 }
</style>
