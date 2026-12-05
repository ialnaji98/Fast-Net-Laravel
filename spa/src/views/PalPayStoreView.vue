<template>
  <div class="pp-page">
    <header class="pp-hd">
      <div class="pp-hd-inner">
        <div class="pp-brand">
          <span class="pp-brand-ic" v-html="palPayIcon" />
          <div>
            <div class="pp-brand-name">متجر بال باي</div>
            <div class="pp-brand-sub">اختر بطاقاتك وأتمّ الدفع</div>
          </div>
        </div>
      </div>
    </header>

    <div class="pp-body">

      <div v-if="loading" class="pp-empty">جاري تحميل المتجر…</div>
      <div v-else-if="!catalog.length" class="pp-empty">لا توجد بطاقات متاحة حالياً.</div>

      <template v-else>
        <div class="cat-grid">
          <div
            v-for="cat in catalog" :key="cat.id"
            class="cat-card"
            :class="{ selected: (cart[cat.id] || 0) > 0 }"
          >
            <div class="cat-banner">
              <span class="cat-banner-ic" v-html="cardSvg" />
              <div v-if="cart[cat.id]" class="cat-qty-badge">{{ cart[cat.id] }}</div>
            </div>
            <div class="cat-body">
              <div class="cat-name">{{ cat.name }}</div>
              <div class="cat-price" v-if="cat.store_price != null">
                <span class="cat-price-num">{{ fMoney(cat.store_price) }}</span>
                <span class="cat-price-unit"> / بطاقة</span>
              </div>
              <div class="cat-avail">
                {{ Math.min(cat.available, MAX_PER_CAT) }} متاحة
                <span v-if="cat.available > MAX_PER_CAT" class="cat-avail-cap">(حد {{ MAX_PER_CAT }})</span>
              </div>
            </div>
            <div class="cat-footer">
              <button class="qty-btn" @click="dec(cat)" :disabled="!(cart[cat.id] > 0)">−</button>
              <span class="qty-val">{{ cart[cat.id] || 0 }}</span>
              <button class="qty-btn add" @click="inc(cat)"
                :disabled="(cart[cat.id] || 0) >= Math.min(cat.available, MAX_PER_CAT)">+</button>
            </div>
          </div>
        </div>

        <!-- Summary -->
        <div v-if="cartTotal > 0" class="summary-box">
          <div class="summary-title">ملخص الطلب</div>
          <div v-for="cat in selectedItems" :key="cat.id" class="summary-row">
            <span>{{ cat.name }} × {{ cart[cat.id] }}</span>
            <span v-if="cat.store_price != null">{{ fMoney(cat.store_price * cart[cat.id]) }}</span>
            <span v-else class="muted-price">—</span>
          </div>
          <div v-if="cartTotal > 0" class="summary-total">
            <span>الإجمالي</span>
            <span>{{ fMoney(cartTotal) }}</span>
          </div>
          <button class="pp-btn primary" @click="checkout">إتمام الطلب عبر بال باي</button>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'

const MAX_PER_CAT = 5

const cardSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20"/><path d="M6 15h4"/><path d="M14 15h4"/></svg>`
const palPayIcon = `<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>`

const BASE = (import.meta.env.VITE_API_URL || '') + '/api'

async function apiFetch(url) {
  const r = await fetch(BASE + url, { headers: { Accept: 'application/json' } })
  const data = await r.json()
  if (!r.ok) throw new Error(data.error || 'خطأ')
  return data
}

function fMoney(v) { return '₪' + Number(v || 0).toFixed(2) }

const loading = ref(true)
const catalog = ref([])
const cart    = ref({})

const selectedItems = computed(() => catalog.value.filter(c => (cart.value[c.id] || 0) > 0))
const cartTotal     = computed(() => selectedItems.value.reduce((s, c) => s + (c.store_price ?? 0) * (cart.value[c.id] || 0), 0))

function inc(cat) {
  const cur = cart.value[cat.id] || 0
  if (cur >= Math.min(cat.available, MAX_PER_CAT)) return
  cart.value = { ...cart.value, [cat.id]: cur + 1 }
}

function dec(cat) {
  const cur = cart.value[cat.id] || 0
  if (!cur) return
  cart.value = { ...cart.value, [cat.id]: cur - 1 }
}

function checkout() {
  // TODO: implement PalPay payment flow
  alert('سيتم تفعيل الدفع عبر بال باي قريباً')
}

onMounted(async () => {
  try {
    const res = await apiFetch('/store/palpay/catalog')
    catalog.value = res.items || []
  } catch { /* silent */ }
  finally { loading.value = false }
})
</script>

<style scoped>
.pp-page { min-height: 100vh; background: #f0f4ff; font-family: 'IBM Plex Sans Arabic', sans-serif; direction: rtl }

.pp-hd { background: #6d28d9; color: #fff; padding: 0 16px }
.pp-hd-inner { max-width: 700px; margin: 0 auto; padding: 16px 0; display: flex; align-items: center }
.pp-brand { display: flex; align-items: center; gap: 12px }
.pp-brand-ic { opacity: .9 }
.pp-brand-name { font-size: 20px; font-weight: 700 }
.pp-brand-sub { font-size: 12px; opacity: .75; margin-top: 2px }

.pp-body { max-width: 700px; margin: 0 auto; padding: 20px 16px 60px }
.pp-empty { text-align: center; color: #6b7280; padding: 60px 0; font-size: 15px }

/* Category grid */
.cat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(165px, 1fr)); gap: 14px; margin-bottom: 20px }

.cat-card {
  background: #fff; border-radius: 16px; overflow: hidden;
  border: 2px solid #e5e7eb; transition: border-color .2s, box-shadow .2s;
}
.cat-card.selected { border-color: #7c3aed; box-shadow: 0 0 0 3px color-mix(in srgb,#7c3aed 15%,transparent) }

.cat-banner {
  position: relative; background: color-mix(in srgb,#7c3aed 10%,transparent);
  padding: 20px; display: flex; justify-content: center; color: #7c3aed;
}
.cat-qty-badge {
  position: absolute; top: 8px; left: 8px;
  background: #7c3aed; color: #fff;
  width: 24px; height: 24px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700;
}

.cat-body { padding: 12px 14px 8px }
.cat-name { font-size: 14px; font-weight: 700; color: #111; margin-bottom: 6px }
.cat-price { display: flex; align-items: baseline; gap: 2px }
.cat-price-num { font-size: 20px; font-weight: 800; color: #7c3aed }
.cat-price-unit { font-size: 11px; color: #9ca3af }
.cat-avail { font-size: 11px; color: #6b7280; margin-top: 4px }
.cat-avail-cap { color: #9ca3af }

.cat-footer { display: flex; align-items: center; justify-content: center; gap: 14px; padding: 10px 14px 14px }
.qty-btn {
  width: 34px; height: 34px; border-radius: 50%; border: 2px solid #e5e7eb;
  background: #fff; font-size: 18px; cursor: pointer; display: flex; align-items: center; justify-content: center;
  color: #374151; transition: all .15s; line-height: 1;
}
.qty-btn:hover:not(:disabled) { border-color: #7c3aed; color: #7c3aed }
.qty-btn.add { border-color: #7c3aed; color: #7c3aed }
.qty-btn.add:hover:not(:disabled) { background: #7c3aed; color: #fff }
.qty-btn:disabled { opacity: .3; cursor: default }
.qty-val { font-size: 18px; font-weight: 700; color: #111; min-width: 24px; text-align: center }

/* Summary */
.summary-box { background: #fff; border-radius: 16px; padding: 18px; border: 1px solid #e5e7eb }
.summary-title { font-size: 14px; font-weight: 700; color: #374151; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid #f3f4f6 }
.summary-row { display: flex; justify-content: space-between; font-size: 13px; color: #6b7280; margin-bottom: 7px }
.muted-price { color: #d1d5db }
.summary-total { display: flex; justify-content: space-between; font-size: 15px; font-weight: 700; color: #111; padding-top: 10px; border-top: 1px solid #f3f4f6; margin-top: 6px; margin-bottom: 16px }

.pp-btn {
  width: 100%; padding: 13px; border: none; border-radius: 12px;
  font-size: 14px; font-weight: 700; cursor: pointer; transition: background .15s;
}
.pp-btn.primary { background: #7c3aed; color: #fff }
.pp-btn.primary:hover { background: #6d28d9 }

@media (max-width: 400px) {
  .cat-grid { grid-template-columns: repeat(2, 1fr) }
}
</style>
