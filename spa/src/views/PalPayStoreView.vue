<template>
  <div class="pp-wrap" :style="cssVars">

    <!-- ══ HEADER ══ -->
    <header class="pp-nav">
      <div class="pp-nav-inner">
        <div class="pp-logo">
          <div class="pp-logo-ic">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
          </div>
          <div>
            <div class="pp-logo-title">فاست نت</div>
            <div class="pp-logo-sub" v-if="step === 'catalog'">متجر بطاقات الإنترنت | الدفع عبر PalPay</div>
            <div class="pp-logo-sub" v-else-if="step === 'lookup'">البحث عن بطاقاتي</div>
            <div class="pp-logo-sub" v-else>تأكيد الدفع عبر PalPay</div>
          </div>
        </div>
      </div>
    </header>

    <!-- ══ STEP 1: CATALOG ══ -->
    <div v-if="step === 'catalog'" class="pp-body">
      <button class="lookup-btn" @click="goLookup">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
        البحث عن بطاقاتي
      </button>

      <div class="pp-layout">

        <!-- CATALOG -->
        <div class="pp-catalog">
          <div class="section-title">البطاقات المتاحة</div>

          <div v-if="loading" class="pp-loading">جاري التحميل…</div>
          <div v-else-if="!catalog.length" class="pp-empty">لا توجد بطاقات متاحة حالياً.</div>

          <div v-else class="cat-grid">
            <div v-for="(cat, idx) in catalog" :key="cat.id" class="cat-card">
              <div class="cat-head" :style="{ background: COLORS[idx % COLORS.length] }">
                {{ cat.name }}
              </div>
              <div class="cat-info">
                <div v-if="cat.speed" class="cat-info-row">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
                  <span>سرعة {{ cat.speed }}</span>
                </div>
                <div v-if="cat.store_price != null" class="cat-price">
                  <span class="cat-price-num">{{ fMoney(cat.store_price) }}</span>
                  <span class="cat-price-unit"> شيكل</span>
                </div>
                <div v-else class="cat-price-na">السعر عند الطلب</div>
              </div>
              <div class="cat-foot">
                <template v-if="!(cart[cat.id] > 0)">
                  <button class="cat-add-btn cat-add-full" @click="inc(cat)"
                    :disabled="(cart[cat.id]||0) >= Math.min(cat.available, MAX_QTY)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                    إضافة
                  </button>
                </template>
                <template v-else>
                  <div class="cat-controls cat-controls-full">
                    <button class="ctrl-btn minus" @click="dec(cat)">−</button>
                    <span class="ctrl-qty">{{ cart[cat.id] }}</span>
                    <button class="ctrl-btn plus" @click="inc(cat)"
                      :disabled="cart[cat.id] >= Math.min(cat.available, MAX_QTY)">+</button>
                  </div>
                </template>
              </div>
            </div>
          </div>
        </div>

        <!-- SUMMARY SIDEBAR -->
        <div class="pp-sidebar">
          <div class="sidebar-box">
            <div class="sidebar-title">ملخص الطلب</div>

            <div v-if="!selectedItems.length" class="sidebar-empty">لم تختر أي بطاقة بعد</div>

            <template v-else>
              <div v-for="cat in selectedItems" :key="cat.id" class="summary-item">
                <div class="summary-item-top">
                  <button class="item-del" @click="removeItem(cat)" title="إزالة">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                  </button>
                  <button class="item-ctrl" @click="dec(cat)">−</button>
                  <span class="item-qty">{{ cart[cat.id] }}</span>
                  <button class="item-ctrl" @click="inc(cat)"
                    :disabled="cart[cat.id] >= Math.min(cat.available, MAX_QTY)">+</button>
                </div>
                <div class="summary-item-name">{{ cat.name }}</div>
                <div class="summary-item-sub" v-if="cat.store_price != null">
                  {{ cart[cat.id] }} بطاقة × {{ fMoney(cat.store_price) }}
                </div>
              </div>

              <div class="summary-stats">
                <div class="summary-stat">
                  <span>عدد البطاقات المختارة</span>
                  <span class="stat-val">{{ cartCount }}</span>
                </div>
                <div class="summary-stat total">
                  <span>المبلغ الإجمالي</span>
                  <span class="stat-val">{{ fMoney(cartTotal) }}</span>
                </div>
              </div>
            </template>

            <div class="mobile-field">
              <label class="mobile-label">أدخل رقم محفظة بال باي</label>
              <input
                v-model="mobile"
                class="mobile-input"
                type="tel"
                placeholder="05xxxxxxxxx"
                maxlength="15"
                dir="ltr"
              />
            </div>

            <div v-if="orderError" class="order-err">{{ orderError }}</div>

            <button
              class="send-btn"
              :disabled="!selectedItems.length || !mobile.trim() || submitting"
              @click="sendOtp"
            >
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20"/></svg>
              {{ submitting ? 'جاري الإرسال…' : 'إرسال كود التحقق' }}
            </button>
          </div>
        </div>

      </div><!-- /pp-layout -->
    </div><!-- /catalog step -->

    <!-- ══ STEP 2: OTP ══ -->
    <div v-else-if="step === 'otp'" class="pp-body otp-body">
      <button class="back-btn" @click="step = 'catalog'">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        العودة للمتجر
      </button>

      <div class="otp-card">
        <div class="otp-card-head">
          <div class="otp-head-title">إتمام الدفع</div>
          <div class="otp-head-sub">أدخل الرمز المرسل إلى {{ order.mobile_masked }}</div>
        </div>

        <div class="otp-meta-grid">
          <div class="otp-meta-cell">
            <span class="otp-meta-label">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.42 2 2 0 0 1 3.6 1.26h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.96a16 16 0 0 0 6.09 6.09l.95-1.95a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.73 15.3z"/></svg>
              رقم الجوال
            </span>
            <span class="otp-meta-val" dir="ltr">{{ order.mobile_masked }}</span>
          </div>
          <div class="otp-meta-cell">
            <span class="otp-meta-label">رقم الطلب</span>
            <span class="otp-meta-val ref" dir="ltr">{{ order.order_ref }}</span>
          </div>
          <div class="otp-meta-cell">
            <span class="otp-meta-label">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
              المبلغ
            </span>
            <span class="otp-meta-val price">{{ fMoney(order.total) }}</span>
          </div>
          <div class="otp-meta-cell">
            <span class="otp-meta-label">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              الوقت المتبقي
            </span>
            <span class="otp-meta-val timer" :class="{ urgent: countdown < 60 }">{{ countdownDisplay }}</span>
          </div>
        </div>

        <div class="otp-sent-msg">تم إرسال رمز التحقق أدخل الرمز لإكمال الدفع.</div>

        <div class="otp-section">
          <div class="otp-label">رمز التحقق OTP</div>
          <div class="otp-boxes" dir="ltr">
            <input
              v-for="(_, i) in otpDigits"
              :key="i"
              :ref="el => { if (el) otpRefs[i] = el }"
              class="otp-box"
              type="text"
              inputmode="numeric"
              maxlength="1"
              :value="otpDigits[i]"
              @input="onOtpInput(i, $event)"
              @keydown="onOtpKey(i, $event)"
              @paste="onOtpPaste($event)"
            />
          </div>
          <div class="otp-hint">أدخل الرمز المكون من 5 أرقام</div>
        </div>

        <div v-if="otpError" class="otp-err">{{ otpError }}</div>

        <button class="confirm-btn" :disabled="otpFull.length < 5 || verifying" @click="verifyOtp">
          <svg v-if="!verifying" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
          {{ verifying ? 'جاري التحقق…' : 'تأكيد الدفع' }}
        </button>

        <button class="resend-link" :disabled="countdown > 540" @click="resendOtp">
          {{ countdown > 540 ? `إعادة الإرسال بعد ${countdown - 540} ث` : 'إعادة إرسال الرمز' }}
        </button>
      </div>
    </div>

    <!-- ══ STEP 3: SUCCESS ══ -->
    <div v-else-if="step === 'success'" class="pp-body success-body">
      <div class="success-card">
        <div class="success-ic">
          <svg width="40" height="40" viewBox="0 0 24 24" fill="none" :stroke="themeConfig.primary" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <div class="success-title">تم الشراء بنجاح!</div>
        <div class="success-sub">إجمالي الطلب: {{ fMoney(order.total) }}</div>

        <div v-for="(group, name) in groupedCards" :key="name" class="card-group">
          <div class="card-group-title">{{ name }}</div>
          <div v-for="(c, ci) in group" :key="ci" class="card-row">
            <div class="card-row-num">{{ ci + 1 }}</div>
            <div class="card-creds">
              <span class="cred-label">اسم المستخدم</span>
              <span class="cred-val" dir="ltr">{{ c.username }}</span>
            </div>
            <div class="card-creds">
              <span class="cred-label">كلمة المرور</span>
              <span class="cred-val" dir="ltr">{{ c.password }}</span>
            </div>
          </div>
        </div>

        <button class="new-order-btn" @click="resetAll">طلب جديد</button>
      </div>
    </div>

    <!-- ══ STEP: LOOKUP ══ -->
    <div v-else-if="step === 'lookup'" class="pp-body lookup-body">
      <button class="back-btn" @click="step = 'catalog'">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        رجوع
      </button>

      <div class="lookup-card">
        <div class="lookup-title">البحث عن بطاقاتي</div>
        <div class="lookup-sub">أدخل رقم الجوال، ثم رمز <strong>OTP</strong> المستخدم في عملية الدفع</div>

        <div class="lookup-fields">
          <div class="lookup-field">
            <label>رقم الجوال <span class="req">*</span></label>
            <input v-model="lookupMobile" type="tel" placeholder="05xxxxxxxxx" maxlength="15" dir="ltr" class="lk-input" />
          </div>
          <div class="lookup-field">
            <label>الرقم المرجعي أو OTP <span class="req">*</span></label>
            <input v-model="lookupOtp" type="text" placeholder="OTP مرجع الدفع أو رمز" maxlength="12" dir="ltr" class="lk-input" />
          </div>
        </div>

        <div v-if="lookupError" class="lookup-err">{{ lookupError }}</div>

        <button class="lk-search-btn" :disabled="!lookupMobile.trim() || !lookupOtp.trim() || lookupLoading" @click="doLookup">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          {{ lookupLoading ? 'جاري البحث…' : 'بحث' }}
        </button>

        <!-- RESULTS -->
        <div v-if="lookupResult" class="lookup-result">
          <div class="lr-status" :class="lookupResult.status">
            {{ lookupResult.status === 'completed' ? '✓ تم إتمام الطلب بنجاح' : 'الطلب قيد المعالجة' }}
          </div>
          <div class="lr-total">الإجمالي: {{ fMoney(lookupResult.total) }}</div>

          <template v-if="lookupResult.cards && lookupResult.cards.length">
            <div v-for="(group, name) in groupLookupCards(lookupResult.cards)" :key="name" class="card-group">
              <div class="card-group-title">{{ name }}</div>
              <div v-for="(c, ci) in group" :key="ci" class="card-row">
                <div class="card-row-num">{{ ci + 1 }}</div>
                <div class="card-creds">
                  <span class="cred-label">اسم المستخدم</span>
                  <span class="cred-val" dir="ltr">{{ c.username }}</span>
                </div>
                <div class="card-creds">
                  <span class="cred-label">كلمة المرور</span>
                  <span class="cred-val" dir="ltr">{{ c.password }}</span>
                </div>
              </div>
            </div>
          </template>
        </div>
      </div>

      <!-- HOW TO FIND OTP -->
      <div class="otp-guide">
        <div class="guide-head">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
          طريقة العثور على رمز OTP
        </div>
        <div class="guide-sub">اتبع الخطوات الموضحة في الصورة، ثم أدخل الرمز مع رقم الجوال المستخدم في الشراء</div>

        <div class="guide-steps">
          <div class="guide-step">
            <div class="gs-num">1</div>
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#374151" stroke-width="1.6" stroke-linecap="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <div class="gs-label">افتح الرسائل<br>التي تصلك على هاتفك</div>
          </div>
          <div class="guide-arrow">←</div>
          <div class="guide-step">
            <div class="gs-num">2</div>
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#374151" stroke-width="1.6" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            <div class="gs-label">افتح رسائل<br>PalPay</div>
          </div>
          <div class="guide-arrow">←</div>
          <div class="guide-step">
            <div class="gs-num">3</div>
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#374151" stroke-width="1.6" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <div class="gs-label">اختر أي رمز OTP<br>موجود من نفس المتجر</div>
          </div>
        </div>

        <div class="guide-note">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
          <strong>ملاحظة:</strong> استخدم أي رمز للبحث عن طلباتك
        </div>
      </div>
    </div>

    <!-- FOOTER -->
    <footer class="pp-footer">جميع الحقوق محفوظة © {{ new Date().getFullYear() }} fastnetco.com</footer>

  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue'

const MAX_QTY = 5

const THEMES = {
  purple:    { primary: '#921e8e', primaryDark: '#6e1a7a', navGrad: 'linear-gradient(100deg,#1a0820 60%,#921e8e)',  tint: '#fdf0ff', colors: ['#921e8e','#c33b9a','#3b82f6','#fd8002','#8b5cf6','#06b6d4'] },
  fastBlue:  { primary: '#0d9fd8', primaryDark: '#0882b3', navGrad: 'linear-gradient(100deg,#061520 60%,#0d9fd8)',  tint: '#f0f9ff', colors: ['#0d9fd8','#4db87e','#1565c0','#8b5cf6','#f59e0b','#ef4444'] },
  fastGreen: { primary: '#4db87e', primaryDark: '#3a9466', navGrad: 'linear-gradient(100deg,#071a0f 60%,#4db87e)',  tint: '#f0fff4', colors: ['#4db87e','#0d9fd8','#1565c0','#8b5cf6','#f59e0b','#ef4444'] },
  blue:      { primary: '#1565c0', primaryDark: '#0d47a1', navGrad: 'linear-gradient(100deg,#071428 60%,#1565c0)',  tint: '#eff6ff', colors: ['#1565c0','#0891b2','#7c3aed','#059669','#d97706','#db2777'] },
  emerald:   { primary: '#047857', primaryDark: '#065f46', navGrad: 'linear-gradient(100deg,#022c1e 60%,#047857)',  tint: '#ecfdf5', colors: ['#047857','#0891b2','#1565c0','#7c3aed','#d97706','#db2777'] },
  crimson:   { primary: '#b91c1c', primaryDark: '#991b1b', navGrad: 'linear-gradient(100deg,#1a0505 60%,#b91c1c)',  tint: '#fff1f2', colors: ['#b91c1c','#c2410c','#d97706','#7c3aed','#1565c0','#047857'] },
  gold:      { primary: '#b45309', primaryDark: '#92400e', navGrad: 'linear-gradient(100deg,#1a0f00 60%,#b45309)',  tint: '#fffbeb', colors: ['#b45309','#d97706','#059669','#1565c0','#7c3aed','#db2777'] },
}

const BASE = (import.meta.env.VITE_API_URL || '') + '/api'

async function apiFetch(url, opts = {}) {
  const r    = await fetch(BASE + url, { headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, ...opts })
  const data = await r.json()
  if (!r.ok) throw new Error(data.error || 'خطأ في الاتصال')
  return data
}

function fMoney(v) { return '₪' + Number(v || 0).toFixed(2) }

// ── State ──
const step      = ref('catalog')
const loading   = ref(true)
const catalog   = ref([])
const cart      = ref({})
const mobile    = ref('')
const submitting = ref(false)
const orderError = ref('')
const order     = ref({})
const verifying  = ref(false)
const otpError   = ref('')
const otpDigits  = ref(['', '', '', '', ''])
const otpRefs    = ref([])
const countdown  = ref(600)
const cards      = ref([])
const theme      = ref('purple')

let countdownTimer = null

// ── Theme ──
const themeConfig = computed(() => THEMES[theme.value] || THEMES.purple)
const COLORS      = computed(() => themeConfig.value.colors)
const cssVars     = computed(() => ({
  '--pp-primary':      themeConfig.value.primary,
  '--pp-primary-dark': themeConfig.value.primaryDark,
  '--pp-nav-grad':     themeConfig.value.navGrad,
  '--pp-tint':         themeConfig.value.tint,
}))

// ── Computed ──
const selectedItems = computed(() => catalog.value.filter(c => (cart.value[c.id] || 0) > 0))
const cartTotal     = computed(() => selectedItems.value.reduce((s, c) => s + (c.store_price ?? 0) * (cart.value[c.id] || 0), 0))
const cartCount     = computed(() => selectedItems.value.reduce((s, c) => s + (cart.value[c.id] || 0), 0))
const otpFull       = computed(() => otpDigits.value.join(''))
const countdownDisplay = computed(() => {
  const m = Math.floor(countdown.value / 60)
  const s = countdown.value % 60
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
})
const groupedCards = computed(() => {
  const g = {}
  for (const c of cards.value) {
    if (!g[c.cat_name]) g[c.cat_name] = []
    g[c.cat_name].push(c)
  }
  return g
})

// ── Cart ──
function inc(cat) {
  const cur = cart.value[cat.id] || 0
  if (cur >= Math.min(cat.available, MAX_QTY)) return
  cart.value = { ...cart.value, [cat.id]: cur + 1 }
}
function dec(cat) {
  const cur = cart.value[cat.id] || 0
  if (!cur) return
  cart.value = { ...cart.value, [cat.id]: cur - 1 }
}
function removeItem(cat) {
  const c = { ...cart.value }
  delete c[cat.id]
  cart.value = c
}

// ── OTP input ──
function onOtpInput(i, e) {
  const v = e.target.value.replace(/\D/g, '').slice(-1)
  otpDigits.value[i] = v
  if (v && i < 4) nextTick(() => otpRefs.value[i + 1]?.focus())
}
function onOtpKey(i, e) {
  if (e.key === 'Backspace' && !otpDigits.value[i] && i > 0) {
    nextTick(() => otpRefs.value[i - 1]?.focus())
  }
}
function onOtpPaste(e) {
  const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 5)
  if (!text) return
  e.preventDefault()
  for (let i = 0; i < 5; i++) {
    otpDigits.value[i] = text[i] || ''
  }
  nextTick(() => otpRefs.value[Math.min(text.length, 4)]?.focus())
}

// ── API ──
async function sendOtp() {
  orderError.value = ''
  submitting.value = true
  try {
    const items = selectedItems.value.map(c => ({ cat_id: c.id, qty: cart.value[c.id] }))
    const res = await apiFetch('/store/palpay/orders', {
      method: 'POST',
      body: JSON.stringify({ mobile: mobile.value.trim(), items }),
    })
    order.value = res
    otpDigits.value = ['', '', '', '', '']
    otpError.value  = ''
    countdown.value = 600
    step.value      = 'otp'
    startCountdown()
    nextTick(() => otpRefs.value[0]?.focus())
  } catch (e) {
    orderError.value = e.message
  } finally {
    submitting.value = false
  }
}

async function verifyOtp() {
  if (otpFull.value.length < 5) return
  otpError.value = ''
  verifying.value = true
  try {
    const res = await apiFetch(`/store/palpay/orders/${order.value.token}/verify`, {
      method: 'POST',
      body: JSON.stringify({ otp: otpFull.value }),
    })
    clearInterval(countdownTimer)
    cards.value = res.cards || []
    order.value = { ...order.value, total: res.total }
    step.value  = 'success'
  } catch (e) {
    otpError.value = e.message
    otpDigits.value = ['', '', '', '', '']
    nextTick(() => otpRefs.value[0]?.focus())
  } finally {
    verifying.value = false
  }
}

async function resendOtp() {
  try {
    const res = await apiFetch(`/store/palpay/orders/${order.value.token}/resend`, { method: 'POST' })
    countdown.value = 600
    order.value = { ...order.value, expires_at: res.expires_at }
    otpDigits.value = ['', '', '', '', '']
    otpError.value  = ''
  } catch (e) {
    otpError.value = e.message
  }
}

function startCountdown() {
  clearInterval(countdownTimer)
  countdownTimer = setInterval(() => {
    if (countdown.value > 0) countdown.value--
    else clearInterval(countdownTimer)
  }, 1000)
}

function resetAll() {
  cart.value      = {}
  mobile.value    = ''
  otpDigits.value = ['', '', '', '', '']
  otpError.value  = ''
  orderError.value = ''
  order.value     = {}
  cards.value     = []
  step.value      = 'catalog'
  clearInterval(countdownTimer)
}

// ── Lookup ──
const lookupMobile  = ref('')
const lookupOtp     = ref('')
const lookupLoading = ref(false)
const lookupError   = ref('')
const lookupResult  = ref(null)

function goLookup() {
  lookupMobile.value = ''
  lookupOtp.value    = ''
  lookupError.value  = ''
  lookupResult.value = null
  step.value = 'lookup'
}

async function doLookup() {
  lookupError.value  = ''
  lookupResult.value = null
  lookupLoading.value = true
  try {
    const res = await apiFetch('/store/palpay/lookup', {
      method: 'POST',
      body: JSON.stringify({ mobile: lookupMobile.value.trim(), otp: lookupOtp.value.trim() }),
    })
    lookupResult.value = res
  } catch (e) {
    lookupError.value = e.message
  } finally {
    lookupLoading.value = false
  }
}

function groupLookupCards(list) {
  const g = {}
  for (const c of list) {
    if (!g[c.cat_name]) g[c.cat_name] = []
    g[c.cat_name].push(c)
  }
  return g
}

onMounted(async () => {
  try {
    const res = await apiFetch('/store/palpay/catalog')
    catalog.value = res.items || []
    if (res.theme && THEMES[res.theme]) theme.value = res.theme
  } catch { /* silent */ }
  finally { loading.value = false }
})

onUnmounted(() => clearInterval(countdownTimer))
</script>

<style scoped>
/* ── Base ── */
.pp-wrap { min-height: 100vh; background: #f1f5f9; font-family: 'IBM Plex Sans Arabic', sans-serif; direction: rtl; display: flex; flex-direction: column }

/* ── Nav ── */
.pp-nav { background: var(--pp-nav-grad); border-bottom: none; padding: 0 20px }
.pp-nav-inner { max-width: 1100px; margin: 0 auto; padding: 14px 0; display: flex; align-items: center; justify-content: space-between }
.pp-logo { display: flex; align-items: center; gap: 12px }
.pp-logo-ic { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,.15); display: flex; align-items: center; justify-content: center; flex-shrink: 0 }
.pp-logo-title { font-size: 18px; font-weight: 700; color: #fff; letter-spacing: .3px }
.pp-logo-sub { font-size: 12px; color: rgba(255,255,255,.60); margin-top: 1px }

/* ── Body ── */
.pp-body { flex: 1; max-width: 1100px; width: 100%; margin: 0 auto; padding: 20px 16px 40px }
.pp-loading, .pp-empty { text-align: center; color: #94a3b8; padding: 60px 0 }

/* ── Lookup button ── */
.lookup-btn { display: inline-flex; align-items: center; gap: 7px; background: var(--pp-primary); color: #fff; border: none; border-radius: 10px; padding: 9px 18px; font-size: 13px; font-weight: 600; cursor: pointer; margin-bottom: 18px; transition: background .15s }
.lookup-btn:hover { background: var(--pp-primary-dark) }

/* ── Layout ── */
.pp-layout { display: grid; grid-template-columns: 1fr 320px; gap: 20px; align-items: start }

/* ── Catalog ── */
.section-title { font-size: 18px; font-weight: 700; color: #0f172a; margin-bottom: 16px; text-align: left }
.cat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 14px }

.cat-card { background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.07); border: 1px solid #e2e8f0; display: flex; flex-direction: column }
.cat-head { padding: 18px 14px; color: #fff; font-size: 16px; font-weight: 700; text-align: center; line-height: 1.3 }
.cat-info { padding: 12px 14px 8px; flex: 1 }
.cat-info-row { display: flex; align-items: center; gap: 5px; font-size: 12px; color: #64748b; margin-bottom: 8px }
.cat-price { display: flex; align-items: baseline; gap: 3px }
.cat-price-num { font-size: 22px; font-weight: 800; color: #0f172a }
.cat-price-unit { font-size: 12px; color: #94a3b8 }
.cat-price-na { font-size: 12px; color: #94a3b8; font-style: italic }

.cat-foot { padding: 10px 14px 14px }
.cat-add-btn {
  border-radius: 10px; border: none;
  background: var(--pp-primary); color: #fff; cursor: pointer; display: flex; align-items: center; justify-content: center;
  transition: background .15s;
}
.cat-add-full { width: 100%; height: 36px; gap: 6px; font-size: 14px; font-weight: 600 }
.cat-add-btn:hover:not(:disabled) { background: var(--pp-primary-dark) }
.cat-add-btn:disabled { opacity: .35; cursor: default }
.cat-controls { display: flex; align-items: center; gap: 6px; justify-content: center }
.cat-controls-full { width: 100% }
.ctrl-btn {
  width: 28px; height: 28px; border-radius: 8px; border: 1.5px solid #e2e8f0;
  background: #f8fafc; cursor: pointer; font-size: 15px; color: #374151;
  display: flex; align-items: center; justify-content: center; line-height: 1; transition: all .12s;
}
.ctrl-btn.plus { border-color: var(--pp-primary); color: var(--pp-primary) }
.ctrl-btn:disabled { opacity: .3; cursor: default }
.ctrl-qty { font-size: 15px; font-weight: 700; color: #0f172a; min-width: 20px; text-align: center }

/* ── Sidebar ── */
.sidebar-box { background: #fff; border-radius: 16px; padding: 18px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,.06); position: sticky; top: 20px }
.sidebar-title { font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9 }
.sidebar-empty { font-size: 13px; color: #94a3b8; text-align: center; padding: 16px 0; margin-bottom: 10px }

.summary-item { background: #f8fafc; border-radius: 10px; padding: 10px 11px; margin-bottom: 8px }
.summary-item-top { display: flex; align-items: center; gap: 5px; margin-bottom: 6px }
.item-del { width: 24px; height: 24px; border: none; background: none; cursor: pointer; color: #f87171; display: flex; align-items: center; justify-content: center; padding: 0; border-radius: 6px; transition: background .12s }
.item-del:hover { background: #fee2e2 }
.item-ctrl { width: 24px; height: 24px; border: 1px solid #e2e8f0; background: #fff; border-radius: 6px; cursor: pointer; font-size: 13px; display: flex; align-items: center; justify-content: center }
.item-ctrl:disabled { opacity: .3; cursor: default }
.item-qty { font-size: 14px; font-weight: 700; color: #0f172a; min-width: 18px; text-align: center }
.summary-item-name { font-size: 13px; font-weight: 600; color: #0f172a }
.summary-item-sub { font-size: 11px; color: #64748b; margin-top: 2px }

.summary-stats { margin: 10px 0 14px; border-top: 1px dashed #e2e8f0; padding-top: 10px }
.summary-stat { display: flex; justify-content: space-between; font-size: 12px; color: #64748b; margin-bottom: 5px }
.summary-stat.total { font-size: 14px; font-weight: 700; color: #0f172a; margin-top: 4px }
.stat-val { font-weight: 700; color: #0f172a }

.mobile-field { margin-bottom: 10px }
.mobile-label { display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px }
.mobile-input { width: 100%; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 9px 12px; font-size: 14px; color: #0f172a; background: #f8fafc; outline: none; box-sizing: border-box; transition: border-color .15s; text-align: left }
.mobile-input:focus { border-color: var(--pp-primary) }
.mobile-input::placeholder { color: #cbd5e1 }

.order-err { font-size: 12px; color: #ef4444; text-align: center; margin-bottom: 8px; background: #fef2f2; padding: 8px; border-radius: 8px }

.send-btn {
  width: 100%; padding: 11px; border: none; border-radius: 11px;
  background: var(--pp-primary); color: #fff; font-size: 14px; font-weight: 700;
  cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 7px;
  transition: background .15s;
}
.send-btn:hover:not(:disabled) { background: var(--pp-primary-dark) }
.send-btn:disabled { opacity: .45; cursor: default }

/* ── OTP Step ── */
.otp-body { display: flex; flex-direction: column; align-items: center }
.back-btn {
  align-self: flex-start; display: flex; align-items: center; gap: 7px; flex-direction: row-reverse;
  background: none; border: 1px solid #e2e8f0; border-radius: 9px; padding: 7px 14px;
  font-size: 13px; color: #374151; cursor: pointer; margin-bottom: 24px; transition: all .12s;
}
.back-btn:hover { border-color: #94a3b8; background: #f8fafc }

.otp-card { background: #fff; border-radius: 20px; padding: 28px; width: 100%; max-width: 480px; box-shadow: 0 4px 20px rgba(0,0,0,.08); border: 1px solid #e2e8f0 }
.otp-card-head { text-align: center; margin-bottom: 20px }
.otp-head-title { font-size: 20px; font-weight: 700; color: #0f172a }
.otp-head-sub { font-size: 13px; color: #64748b; margin-top: 4px }

.otp-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; background: #f8fafc; border-radius: 12px; padding: 14px; margin-bottom: 16px }
.otp-meta-cell { display: flex; flex-direction: column; gap: 3px }
.otp-meta-label { display: flex; align-items: center; gap: 4px; font-size: 11px; color: #64748b }
.otp-meta-val { font-size: 13px; font-weight: 700; color: #0f172a }
.otp-meta-val.ref { font-size: 11px; color: #3b82f6 }
.otp-meta-val.price { color: var(--pp-primary); font-size: 15px }
.otp-meta-val.timer { color: #0f172a; font-size: 15px }
.otp-meta-val.timer.urgent { color: #ef4444 }

.otp-sent-msg { font-size: 13px; color: #64748b; text-align: center; background: var(--pp-tint); border-radius: 10px; padding: 10px; margin-bottom: 20px }

.otp-section { margin-bottom: 16px }
.otp-label { font-size: 14px; font-weight: 700; color: #0f172a; text-align: center; margin-bottom: 14px }
.otp-boxes { display: flex; justify-content: center; gap: 10px; margin-bottom: 8px }
.otp-box {
  width: 52px; height: 60px; border: 2px solid #e2e8f0; border-radius: 12px;
  font-size: 24px; font-weight: 700; text-align: center; color: #0f172a;
  background: #f8fafc; outline: none; transition: border-color .15s; caret-color: transparent;
}
.otp-box:focus { border-color: var(--pp-primary); background: var(--pp-tint) }
.otp-hint { font-size: 11px; color: #94a3b8; text-align: center }

.otp-err { font-size: 13px; color: #ef4444; text-align: center; background: #fef2f2; padding: 10px; border-radius: 10px; margin-bottom: 12px }

.confirm-btn {
  width: 100%; padding: 13px; border: none; border-radius: 12px;
  background: var(--pp-primary); color: #fff; font-size: 15px; font-weight: 700;
  cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;
  transition: background .15s; margin-bottom: 10px;
}
.confirm-btn:hover:not(:disabled) { background: var(--pp-primary-dark) }
.confirm-btn:disabled { opacity: .45; cursor: default }

.resend-link { display: block; width: 100%; text-align: center; background: none; border: none; color: #3b82f6; font-size: 13px; cursor: pointer; padding: 6px }
.resend-link:disabled { color: #94a3b8; cursor: default }

/* ── Success Step ── */
.success-body { display: flex; justify-content: center }
.success-card { background: #fff; border-radius: 20px; padding: 28px; width: 100%; max-width: 540px; box-shadow: 0 4px 20px rgba(0,0,0,.08) }
.success-ic { display: flex; justify-content: center; margin-bottom: 12px }
.success-title { font-size: 20px; font-weight: 700; color: #0f172a; text-align: center }
.success-sub { font-size: 14px; color: #64748b; text-align: center; margin-bottom: 20px }

.card-group { margin-bottom: 16px }
.card-group-title { font-size: 14px; font-weight: 700; color: #0f172a; padding: 8px 0; border-bottom: 2px solid var(--pp-primary); margin-bottom: 8px }
.card-row { display: flex; align-items: center; gap: 10px; background: #f8fafc; border-radius: 10px; padding: 10px 12px; margin-bottom: 6px }
.card-row-num { width: 24px; height: 24px; border-radius: 50%; background: var(--pp-primary); color: #fff; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0 }
.card-creds { flex: 1 }
.cred-label { display: block; font-size: 10px; color: #94a3b8 }
.cred-val { font-size: 13px; font-weight: 700; color: #0f172a }

.new-order-btn { width: 100%; padding: 12px; border: none; border-radius: 12px; background: var(--pp-primary); color: #fff; font-size: 14px; font-weight: 700; cursor: pointer; margin-top: 16px; transition: background .15s }
.new-order-btn:hover { background: var(--pp-primary-dark) }

/* ── Footer ── */
.pp-footer { text-align: center; font-size: 12px; color: #94a3b8; padding: 20px 0 }

/* ── Lookup Step ── */
.lookup-body { display: flex; flex-direction: column; align-items: center; gap: 16px }
.lookup-card { background: #fff; border-radius: 20px; padding: 28px; width: 100%; max-width: 600px; box-shadow: 0 2px 12px rgba(0,0,0,.07); border: 1px solid #e2e8f0 }
.lookup-title { font-size: 20px; font-weight: 700; color: #0f172a; text-align: center; margin-bottom: 6px }
.lookup-sub { font-size: 13px; color: #64748b; text-align: center; margin-bottom: 20px }
.lookup-fields { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px }
.lookup-field label { display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px }
.req { color: #ef4444 }
.lk-input { width: 100%; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 9px 12px; font-size: 14px; color: #0f172a; background: #f8fafc; outline: none; box-sizing: border-box; transition: border-color .15s; text-align: left }
.lk-input:focus { border-color: var(--pp-primary) }
.lk-input::placeholder { color: #cbd5e1 }
.lookup-err { font-size: 13px; color: #ef4444; background: #fef2f2; padding: 10px; border-radius: 10px; text-align: center; margin-bottom: 12px }
.lk-search-btn { width: 100%; padding: 11px; border: none; border-radius: 11px; background: var(--pp-primary); color: #fff; font-size: 14px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 7px; transition: background .15s }
.lk-search-btn:hover:not(:disabled) { background: var(--pp-primary-dark) }
.lk-search-btn:disabled { opacity: .45; cursor: default }

.lookup-result { margin-top: 20px; border-top: 1px solid #f1f5f9; padding-top: 16px }
.lr-status { font-size: 14px; font-weight: 700; padding: 10px 14px; border-radius: 10px; margin-bottom: 8px }
.lr-status.completed { background: var(--pp-tint); color: var(--pp-primary-dark) }
.lr-status.pending_otp { background: #fefce8; color: #ca8a04 }
.lr-total { font-size: 13px; color: #64748b; margin-bottom: 12px }

/* OTP Guide */
.otp-guide { background: #fff; border-radius: 20px; padding: 20px 24px; width: 100%; max-width: 600px; border: 1px solid #e2e8f0; box-shadow: 0 1px 6px rgba(0,0,0,.05) }
.guide-head { display: flex; align-items: center; gap: 7px; font-size: 14px; font-weight: 700; color: #0f172a; margin-bottom: 6px }
.guide-sub { font-size: 12px; color: #64748b; margin-bottom: 20px }
.guide-steps { display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 16px }
.guide-step { display: flex; flex-direction: column; align-items: center; gap: 8px; background: #f8fafc; border-radius: 12px; padding: 14px 16px; position: relative; min-width: 110px }
.gs-num { position: absolute; top: -10px; right: -10px; width: 22px; height: 22px; border-radius: 50%; background: #3b82f6; color: #fff; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center }
.gs-label { font-size: 11px; color: #374151; text-align: center; line-height: 1.4 }
.guide-arrow { font-size: 20px; color: #94a3b8 }
.guide-note { display: flex; align-items: center; gap: 7px; background: #eff6ff; border-radius: 10px; padding: 10px 14px; font-size: 12px; color: #1d4ed8 }

/* ── Responsive ── */
@media (max-width: 700px) {
  .pp-layout { grid-template-columns: 1fr }
  .pp-sidebar { order: -1 }
  .cat-grid { grid-template-columns: repeat(2, 1fr) }
  .sidebar-box { position: static }
  .lookup-fields { grid-template-columns: 1fr }
  .guide-steps { flex-direction: column }
  .guide-arrow { transform: rotate(90deg) }
}
</style>
