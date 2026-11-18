<template>
  <div class="store-page">
    <!-- Header -->
    <header class="store-hd">
      <div class="store-hd-inner">
        <div class="store-brand">
          <span class="store-brand-ic" v-html="wifiIcon" />
          <div>
            <div class="store-brand-name">{{ netName }}</div>
            <div class="store-brand-sub">متجر البطاقات</div>
          </div>
        </div>
      </div>
    </header>

    <div class="store-body">

      <!-- ======= STEP 1: Select items ======= -->
      <template v-if="step === 1">
        <div class="store-sec-title">اختر البطاقات</div>

        <div v-if="catalogLoading" class="store-empty">جاري تحميل المتجر…</div>
        <div v-else-if="!catalog.length" class="store-empty">المتجر غير متاح حالياً.</div>

        <div v-else class="cat-grid">
          <div v-for="cat in catalog" :key="cat.id" class="cat-card"
               :class="{ selected: cart[cat.id] > 0 }">

            <!-- top banner -->
            <div class="cat-banner">
              <div class="cat-banner-ic" v-html="cardSvg" />
              <div v-if="cart[cat.id] > 0" class="cat-badge">{{ cart[cat.id] }}</div>
            </div>

            <!-- info -->
            <div class="cat-body">
              <div class="cat-name">{{ cat.name }}</div>
              <div class="cat-price-wrap">
                <span class="cat-price-num">{{ fMoney(cat.store_price) }}</span>
                <span class="cat-price-unit">/ بطاقة</span>
              </div>
              <div class="cat-avail-pill">{{ cat.available }} متاحة</div>
            </div>

            <!-- qty controls -->
            <div class="cat-footer">
              <button class="qty-btn" @click="dec(cat)" :disabled="!cart[cat.id]">−</button>
              <span class="qty-val">{{ cart[cat.id] || 0 }}</span>
              <button class="qty-btn add" @click="inc(cat)" :disabled="(cart[cat.id]||0) >= cat.available">+</button>
            </div>
          </div>
        </div>

        <!-- Order summary -->
        <div v-if="cartTotal > 0" class="order-summary">
          <div class="summary-title">ملخص الطلب</div>
          <div v-for="cat in selectedItems" :key="cat.id" class="summary-row">
            <span>{{ cat.name }} × {{ cart[cat.id] }}</span>
            <span>{{ fMoney(cat.store_price * cart[cat.id]) }}</span>
          </div>
          <div class="summary-total">
            <span>الإجمالي</span>
            <span>{{ fMoney(cartTotal) }}</span>
          </div>
        </div>

        <!-- Mobile input -->
        <div v-if="cartTotal > 0" class="mobile-sec">
          <label class="mobile-label">رقم الجوال (للمحفظة الإلكترونية)</label>
          <input v-model="mobile" type="tel" class="mobile-input"
                 placeholder="مثال: 0599123456" maxlength="15"
                 @keydown.enter="submitOrder" />
          <div v-if="orderError" class="store-error">{{ orderError }}</div>
          <button class="store-btn primary" @click="submitOrder"
                  :disabled="!mobile.trim() || ordering">
            <span v-if="ordering">جاري الإرسال…</span>
            <span v-else>إرسال رمز التحقق</span>
          </button>
        </div>
      </template>

      <!-- ======= STEP 2: OTP ======= -->
      <template v-if="step === 2">
        <div class="otp-wrap">
          <div class="otp-ic" v-html="msgIcon" />
          <div class="otp-title">تحقق من رقمك</div>
          <div class="otp-desc">
            أُرسل رمز تحقق مكون من 6 أرقام إلى
            <b>{{ maskedMobile }}</b>
          </div>

          <div class="otp-inputs">
            <input v-for="i in 6" :key="i"
                   :ref="el => otpRefs[i-1] = el"
                   v-model="otpDigits[i-1]"
                   type="text" inputmode="numeric" maxlength="1"
                   class="otp-box"
                   @input="onOtpInput(i-1)"
                   @keydown.backspace="onOtpBack(i-1)"
                   @paste.prevent="onOtpPaste" />
          </div>

          <div v-if="otpError" class="store-error">{{ otpError }}</div>

          <div class="otp-timer">
            <span v-if="timerSec > 0">ينتهي الرمز بعد {{ fTimer(timerSec) }}</span>
            <span v-else class="expired">انتهى الرمز</span>
          </div>

          <button class="store-btn primary" @click="submitOtp"
                  :disabled="otpFull.length < 6 || verifying">
            <span v-if="verifying">جاري التحقق…</span>
            <span v-else>تحقق وأكمل الدفع</span>
          </button>

          <button class="store-btn ghost" @click="resend" :disabled="timerSec > 540 || resending">
            <span v-if="resending">جاري الإعادة…</span>
            <span v-else>إعادة إرسال الرمز</span>
          </button>

          <button class="store-btn ghost sm" @click="step = 1; otpDigits = Array(6).fill('')">
            ← تعديل الطلب
          </button>
        </div>
      </template>

      <!-- ======= STEP 3: Cards delivered ======= -->
      <template v-if="step === 3">
        <div class="success-wrap">
          <div class="success-ic">✅</div>
          <div class="success-title">تم الدفع بنجاح!</div>
          <div class="success-sub">إجمالي الطلب: <b>{{ fMoney(orderTotal) }}</b></div>

          <!-- Group by category -->
          <div v-for="grp in groupedCards" :key="grp.cat" class="card-group">
            <div class="card-group-title">{{ grp.cat }}</div>
            <div v-for="(card, ci) in grp.cards" :key="ci" class="card-row">
              <div class="card-fields">
                <div class="card-field">
                  <span class="field-label">اسم المستخدم</span>
                  <span class="field-val">{{ card.username }}</span>
                </div>
                <div class="card-field">
                  <span class="field-label">كلمة المرور</span>
                  <span class="field-val">{{ card.password }}</span>
                </div>
              </div>
              <button class="copy-btn" @click="copyCard(card, ci)"
                      :class="{ copied: copiedIdx === ci }">
                {{ copiedIdx === ci ? '✓' : '📋' }}
              </button>
            </div>
          </div>

          <button class="store-btn ghost" @click="printCards">🖨 طباعة البطاقات</button>
          <button class="store-btn primary" @click="resetStore" style="margin-top:8px">شراء مرة أخرى</button>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'

// ---- icons inline ----
const wifiIcon = `<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0114.08 0"/><path d="M1.42 9a16 16 0 0121.16 0"/><path d="M8.53 16.11a6 6 0 016.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>`
const msgIcon  = `<svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>`
const cardSvg  = `<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20"/><path d="M6 15h4"/><path d="M14 15h4"/></svg>`

// ---- API base ----
const BASE = (import.meta.env.VITE_API_URL || '') + '/api'

async function apiFetch(url, opts = {}) {
  const r = await fetch(BASE + url, {
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    ...opts,
    body: opts.body ? JSON.stringify(opts.body) : undefined,
  })
  const data = await r.json()
  if (!r.ok) throw new Error(data.error || 'خطأ في الخادم')
  return data
}

// ---- format ----
function fMoney(v) { return '₪' + Number(v || 0).toFixed(2) }
function fTimer(s) {
  const m = Math.floor(s / 60), sec = s % 60
  return `${m}:${String(sec).padStart(2, '0')}`
}

// ---- state ----
const netName       = ref('Fast Net')
const step          = ref(1)
const catalogLoading= ref(true)
const catalog       = ref([])
const cart          = ref({})  // cat_id → qty
const mobile        = ref('')
const orderError    = ref('')
const ordering      = ref(false)
const orderToken    = ref('')
const orderTotal    = ref(0)
const maskedMobile  = ref('')

const otpDigits     = ref(Array(6).fill(''))
const otpRefs       = ref([])
const otpError      = ref('')
const verifying     = ref(false)
const resending     = ref(false)
const timerSec      = ref(600)
const copiedIdx     = ref(-1)
const cards         = ref([])  // [{cat_name, username, password}]

let timerInterval = null

// ---- computed ----
const selectedItems = computed(() =>
  catalog.value.filter(c => (cart.value[c.id] || 0) > 0)
)
const cartTotal = computed(() =>
  selectedItems.value.reduce((s, c) => s + c.store_price * (cart.value[c.id] || 0), 0)
)
const otpFull = computed(() => otpDigits.value.join(''))
const groupedCards = computed(() => {
  const map = {}
  for (const c of cards.value) {
    if (!map[c.cat_name]) map[c.cat_name] = []
    map[c.cat_name].push(c)
  }
  return Object.entries(map).map(([cat, cds]) => ({ cat, cards: cds }))
})

// ---- catalog ----
async function loadCatalog() {
  catalogLoading.value = true
  try {
    const d = await apiFetch('/store/catalog')
    catalog.value = d.items || []
    // Also get net name from state
    try {
      const s = await apiFetch('/state')
      netName.value = s.settings?.network_name || 'Fast Net'
    } catch {}
  } catch (e) {
    console.error(e)
  } finally {
    catalogLoading.value = false
  }
}

// ---- cart ----
function inc(cat) {
  cart.value = { ...cart.value, [cat.id]: Math.min((cart.value[cat.id] || 0) + 1, cat.available) }
}
function dec(cat) {
  const v = (cart.value[cat.id] || 0) - 1
  cart.value = { ...cart.value, [cat.id]: Math.max(v, 0) }
}

// ---- submit order ----
async function submitOrder() {
  orderError.value = ''
  if (!mobile.value.trim()) return
  const items = selectedItems.value.map(c => ({ cat_id: c.id, qty: cart.value[c.id] }))
  if (!items.length) return
  ordering.value = true
  try {
    const d = await apiFetch('/store/orders', {
      method: 'POST',
      body: { mobile: mobile.value.trim(), items },
    })
    orderToken.value = d.token
    orderTotal.value = d.total
    maskedMobile.value = mobile.value.trim().slice(0, 4) + '***' + mobile.value.trim().slice(-2)
    startTimer(Math.round((d.expires_at - Date.now()) / 1000))
    step.value = 2
  } catch (e) {
    orderError.value = e.message
  } finally {
    ordering.value = false
  }
}

// ---- OTP ----
function onOtpInput(i) {
  const v = otpDigits.value[i]
  if (v && i < 5) otpRefs.value[i + 1]?.focus()
}
function onOtpBack(i) {
  if (!otpDigits.value[i] && i > 0) {
    otpDigits.value[i - 1] = ''
    otpRefs.value[i - 1]?.focus()
  }
}
function onOtpPaste(e) {
  const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6)
  if (text.length) {
    otpDigits.value = [...text.padEnd(6, '').split('').slice(0, 6)]
    otpRefs.value[Math.min(text.length, 5)]?.focus()
  }
}

async function submitOtp() {
  otpError.value = ''
  if (otpFull.value.length < 6 || verifying.value) return
  verifying.value = true
  try {
    const d = await apiFetch(`/store/orders/${orderToken.value}/verify`, {
      method: 'POST',
      body: { otp: otpFull.value },
    })
    cards.value = d.cards || []
    orderTotal.value = d.total
    clearTimer()
    step.value = 3
  } catch (e) {
    otpError.value = e.message
    otpDigits.value = Array(6).fill('')
    otpRefs.value[0]?.focus()
  } finally {
    verifying.value = false
  }
}

async function resend() {
  resending.value = true
  try {
    const d = await apiFetch(`/store/orders/${orderToken.value}/resend`, { method: 'POST' })
    startTimer(Math.round((d.expires_at - Date.now()) / 1000))
    otpDigits.value = Array(6).fill('')
    otpError.value = ''
    otpRefs.value[0]?.focus()
  } catch (e) {
    otpError.value = e.message
  } finally {
    resending.value = false
  }
}

// ---- timer ----
function startTimer(sec) {
  clearTimer()
  timerSec.value = Math.max(0, sec)
  timerInterval = setInterval(() => {
    timerSec.value = Math.max(0, timerSec.value - 1)
  }, 1000)
}
function clearTimer() { clearInterval(timerInterval) }

// ---- copy & print ----
function copyCard(card, idx) {
  navigator.clipboard?.writeText(`${card.username}\n${card.password}`)
  copiedIdx.value = idx
  setTimeout(() => { copiedIdx.value = -1 }, 1500)
}
function printCards() { window.print() }

function resetStore() {
  cart.value = {}
  mobile.value = ''
  orderToken.value = ''
  otpDigits.value = Array(6).fill('')
  cards.value = []
  step.value = 1
  clearTimer()
}

onMounted(loadCatalog)
onUnmounted(clearTimer)
</script>

<style scoped>
/* =========================================================
   Store page — full standalone, no AppShell
   ========================================================= */
.store-page {
  min-height: 100vh;
  background: #f0f4f8;
  font-family: 'Segoe UI', Tahoma, sans-serif;
  direction: rtl;
}

/* header */
.store-hd {
  background: #1381c2;
  color: #fff;
  padding: 0;
}
.store-hd-inner {
  max-width: 640px;
  margin: 0 auto;
  padding: 14px 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.store-brand { display: flex; align-items: center; gap: 12px; }
.store-brand-ic { opacity: .9; }
.store-brand-name { font-size: 18px; font-weight: 700; line-height: 1.2; }
.store-brand-sub { font-size: 12px; opacity: .75; }
.store-login-link { font-size: 13px; color: rgba(255,255,255,.8); text-decoration: none; border: 1px solid rgba(255,255,255,.4); border-radius: 20px; padding: 5px 14px; }
.store-login-link:hover { background: rgba(255,255,255,.15); color: #fff; }

/* body */
.store-body {
  max-width: 640px;
  margin: 0 auto;
  padding: 24px 16px 60px;
}
.store-sec-title {
  font-size: 15px; font-weight: 700; color: #334155; margin-bottom: 14px;
}
.store-empty { text-align: center; color: #64748b; padding: 40px 0; font-size: 15px; }

/* ---- catalog grid ---- */
.cat-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
  gap: 14px;
  margin-bottom: 20px;
}
.cat-card {
  background: #fff;
  border: 2px solid #e2e8f0;
  border-radius: 20px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  transition: border-color .2s, box-shadow .2s, transform .15s;
}
.cat-card:not(.selected):hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(0,0,0,.08);
}
.cat-card.selected {
  border-color: #1381c2;
  box-shadow: 0 0 0 4px rgba(19,129,194,.13);
  transform: translateY(-1px);
}

/* banner */
.cat-banner {
  background: linear-gradient(135deg, #1381c2 0%, #0ea5e9 100%);
  padding: 22px 16px 18px;
  display: flex;
  justify-content: center;
  align-items: center;
  position: relative;
  color: rgba(255,255,255,.85);
}
.cat-card.selected .cat-banner {
  background: linear-gradient(135deg, #0f6fad 0%, #0284c7 100%);
}
.cat-banner-ic { display: flex; }
.cat-badge {
  position: absolute;
  top: 10px; left: 10px;
  min-width: 22px; height: 22px;
  background: #fff;
  color: #1381c2;
  font-size: 12px; font-weight: 800;
  border-radius: 20px;
  display: grid; place-items: center;
  padding: 0 6px;
  box-shadow: 0 2px 6px rgba(0,0,0,.15);
}

/* body */
.cat-body {
  padding: 14px 14px 10px;
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  text-align: center;
}
.cat-name { font-size: 14px; font-weight: 700; color: #1e293b; line-height: 1.3; }
.cat-price-wrap { display: flex; align-items: baseline; gap: 3px; margin-top: 4px; }
.cat-price-num { font-size: 22px; font-weight: 800; color: #1381c2; line-height: 1; }
.cat-price-unit { font-size: 11px; color: #94a3b8; }
.cat-avail-pill {
  margin-top: 6px;
  font-size: 11.5px; color: #64748b;
  background: #f1f5f9;
  padding: 3px 10px; border-radius: 20px;
}
.cat-card.selected .cat-avail-pill { background: #dbeafe; color: #1d4ed8; }

/* footer qty */
.cat-footer {
  border-top: 1px solid #f1f5f9;
  padding: 10px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.qty-btn {
  width: 36px; height: 36px; border-radius: 50%; border: none;
  background: #f1f5f9; font-size: 20px; font-weight: 400; cursor: pointer;
  display: grid; place-items: center; line-height: 1; color: #475569;
  transition: background .12s, color .12s;
}
.qty-btn:not(:disabled):hover { background: #dbeafe; color: #1381c2; }
.qty-btn.add:not(:disabled):hover { background: #1381c2; color: #fff; }
.qty-btn:disabled { opacity: .28; cursor: default; }
.qty-val { font-size: 20px; font-weight: 800; min-width: 32px; text-align: center; color: #1e293b; }
.cat-card.selected .qty-val { color: #1381c2; }

/* ---- order summary ---- */
.order-summary {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 16px 18px;
  margin-bottom: 20px;
}
.summary-title { font-weight: 700; font-size: 14px; color: #334155; margin-bottom: 10px; }
.summary-row {
  display: flex; justify-content: space-between; font-size: 14px; color: #64748b;
  padding: 5px 0; border-bottom: 1px solid #f1f5f9;
}
.summary-total {
  display: flex; justify-content: space-between; font-size: 16px; font-weight: 700;
  color: #1e293b; padding-top: 10px; margin-top: 4px;
}

/* ---- mobile input ---- */
.mobile-sec { margin-top: 4px; }
.mobile-label { display: block; font-size: 13.5px; font-weight: 600; color: #334155; margin-bottom: 8px; }
.mobile-input {
  width: 100%; padding: 13px 15px; border: 1.5px solid #e2e8f0; border-radius: 12px;
  font-size: 16px; background: #fff; outline: none; box-sizing: border-box;
  direction: ltr; letter-spacing: 1px;
  transition: border-color .15s;
}
.mobile-input:focus { border-color: #1381c2; }

/* ---- store buttons ---- */
.store-btn {
  display: block; width: 100%; padding: 14px; border-radius: 12px; border: none;
  font-size: 15.5px; font-weight: 700; cursor: pointer; margin-top: 12px;
  transition: opacity .15s, transform .1s;
}
.store-btn:disabled { opacity: .55; cursor: default; }
.store-btn:not(:disabled):active { transform: scale(.98); }
.store-btn.primary { background: #1381c2; color: #fff; }
.store-btn.primary:not(:disabled):hover { background: #1070a8; }
.store-btn.ghost { background: #f1f5f9; color: #334155; border: 1.5px solid #e2e8f0; font-weight: 600; }
.store-btn.ghost:not(:disabled):hover { background: #e2e8f0; }
.store-btn.sm { font-size: 13.5px; padding: 10px; }
.store-error { color: #e63946; font-size: 13.5px; margin-top: 8px; padding: 10px 14px; background: #fff0f0; border-radius: 8px; }

/* ---- OTP step ---- */
.otp-wrap { max-width: 400px; margin: 0 auto; text-align: center; padding: 10px 0; }
.otp-ic { color: #1381c2; margin-bottom: 12px; display: flex; justify-content: center; }
.otp-title { font-size: 20px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
.otp-desc { font-size: 14px; color: #64748b; line-height: 1.6; margin-bottom: 24px; }
.otp-inputs { display: flex; gap: 10px; justify-content: center; direction: ltr; margin-bottom: 16px; }
.otp-box {
  width: 48px; height: 56px; border: 2px solid #e2e8f0; border-radius: 12px;
  font-size: 22px; font-weight: 700; text-align: center; background: #fff; outline: none;
  transition: border-color .15s;
}
.otp-box:focus { border-color: #1381c2; }
.otp-timer { font-size: 13px; color: #94a3b8; margin-bottom: 8px; }
.otp-timer .expired { color: #e63946; font-weight: 600; }

/* ---- success step ---- */
.success-wrap { text-align: center; }
.success-ic { font-size: 52px; margin-bottom: 10px; }
.success-title { font-size: 22px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
.success-sub { font-size: 15px; color: #64748b; margin-bottom: 24px; }
.card-group { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; margin-bottom: 14px; overflow: hidden; text-align: start; }
.card-group-title { background: #f0f9ff; padding: 10px 16px; font-size: 13px; font-weight: 700; color: #1381c2; border-bottom: 1px solid #e2e8f0; }
.card-row { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-bottom: 1px solid #f1f5f9; }
.card-row:last-child { border-bottom: none; }
.card-fields { flex: 1; display: flex; gap: 20px; flex-wrap: wrap; }
.card-field { display: flex; flex-direction: column; gap: 2px; }
.field-label { font-size: 11px; color: #94a3b8; font-weight: 600; }
.field-val { font-size: 14px; font-weight: 600; color: #1e293b; direction: ltr; letter-spacing: .5px; }
.copy-btn {
  width: 36px; height: 36px; border-radius: 10px; border: 1.5px solid #e2e8f0;
  background: #f8fafc; cursor: pointer; font-size: 15px; display: grid; place-items: center;
  flex-shrink: 0; transition: background .1s;
}
.copy-btn:hover { background: #e0f0fb; }
.copy-btn.copied { background: #d1fae5; border-color: #6ee7b7; }

/* ---- print ---- */
@media print {
  .store-hd, .store-btn, .copy-btn { display: none !important; }
  .store-body { padding: 0; max-width: 100%; }
  .cat-grid, .order-summary, .mobile-sec, .otp-wrap { display: none !important; }
  .card-group { border: 1px solid #ccc; page-break-inside: avoid; }
}
</style>
