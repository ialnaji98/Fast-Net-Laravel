<template>
  <div class="page">
    <div class="page-hd">
      <h2>متجر PalPay</h2>
      <a href="#/palpay" target="_blank" class="btn sm">فتح المتجر ↗</a>
    </div>

    <!-- Stats -->
    <div class="stats-row" v-if="stats">
      <div class="stat-card">
        <div class="stat-val">{{ stats.total_orders ?? 0 }}</div>
        <div class="stat-label">إجمالي الطلبات</div>
      </div>
      <div class="stat-card green">
        <div class="stat-val">{{ stats.completed ?? 0 }}</div>
        <div class="stat-label">مكتملة</div>
      </div>
      <div class="stat-card amber">
        <div class="stat-val">{{ stats.pending ?? 0 }}</div>
        <div class="stat-label">بانتظار OTP</div>
      </div>
      <div class="stat-card purple">
        <div class="stat-val">{{ fMoney(stats.revenue ?? 0) }}</div>
        <div class="stat-label">الإيرادات</div>
      </div>
    </div>

    <!-- Low stock alerts -->
    <div v-if="lowStockItems.length" class="alert-banner">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
      <span>مخزون منخفض: <b>{{ lowStockItems.map(i => i.name).join('، ') }}</b></span>
    </div>

    <!-- Tabs -->
    <div class="tabs">
      <button class="tab" :class="{ active: tab === 'orders' }" @click="tab = 'orders'">الطلبات</button>
      <button class="tab" :class="{ active: tab === 'catalog' }" @click="tab = 'catalog'; loadCatalog()">
        المخزون والإعدادات
        <span v-if="lowStockItems.length" class="tab-badge">{{ lowStockItems.length }}</span>
      </button>
    </div>

    <!-- ══ TAB: ORDERS ══ -->
    <template v-if="tab === 'orders'">
      <div class="filter-bar">
        <div class="search-wrap">
          <span class="search-icon" v-html="icon('search', 15)" />
          <input v-model="searchQ" class="search-input" placeholder="بحث برقم الجوال…" @input="load" />
          <button v-if="searchQ" class="search-clear" @click="searchQ=''; load()" v-html="icon('close', 13)" />
        </div>
        <select v-model="statusFilter" @change="load" class="filter-select">
          <option value="">كل الطلبات</option>
          <option value="pending_otp">بانتظار OTP</option>
          <option value="completed">مكتملة</option>
          <option value="expired">منتهية</option>
          <option value="failed">فاشلة</option>
        </select>
        <button v-if="statusFilter || searchQ" class="btn sm" @click="statusFilter=''; searchQ=''; load()">مسح</button>
      </div>

      <div v-if="loading" class="empty-state">جاري التحميل…</div>
      <div v-else-if="!rows.length" class="empty-state">لا توجد طلبات</div>

      <div v-else class="orders-list">
        <div v-for="r in rows" :key="r.id" class="order-card">
          <div class="order-head" @click="toggle(r.id)">
            <div class="order-head-info">
              <span class="order-mobile" dir="ltr">{{ r.mobile }}</span>
              <span class="order-date">{{ fDT(r.created_at) }}</span>
              <span class="order-items" v-if="r.items?.length">
                {{ r.items.map(i => `${i.cat_name} ×${i.quantity}`).join('، ') }}
              </span>
            </div>
            <div class="order-head-right">
              <span class="badge" :class="statusClass(r.status)">{{ statusLabel(r.status) }}</span>
              <b class="order-total">{{ fMoney(r.total) }}</b>
              <span class="expand-ic">{{ expanded.has(r.id) ? '▲' : '▼' }}</span>
            </div>
          </div>

          <div v-if="expanded.has(r.id)" class="order-detail">
            <div v-if="!r.cards?.length" class="no-cards">
              {{ r.status === 'completed' ? 'لا توجد بيانات بطاقات' : 'لم تُسلَّم بطاقات بعد' }}
            </div>
            <template v-else>
              <div v-for="(group, name) in groupCards(r.cards)" :key="name" class="card-group">
                <div class="card-group-title">{{ name }}</div>
                <div class="card-table">
                  <div class="card-table-head"><span>#</span><span>اسم المستخدم</span><span>كلمة المرور</span></div>
                  <div v-for="(c, ci) in group" :key="ci" class="card-table-row">
                    <span class="card-num">{{ ci + 1 }}</span>
                    <span class="card-val" dir="ltr">{{ c.username }}</span>
                    <span class="card-val" dir="ltr">{{ c.password }}</span>
                  </div>
                </div>
              </div>
            </template>
            <div class="order-meta"><span>رقم الطلب:</span><code>{{ r.id }}</code></div>
          </div>
        </div>
      </div>

      <div v-if="rows.length && rows.length < total" style="text-align:center;margin-top:16px">
        <button class="btn sm" @click="loadMore">تحميل المزيد</button>
      </div>
    </template>

    <!-- ══ TAB: CATALOG ══ -->
    <template v-if="tab === 'catalog'">

      <!-- Theme selector -->
      <div class="theme-panel">
        <div class="theme-panel-title">مظهر المتجر</div>
        <div class="theme-swatches">
          <button
            v-for="(t, key) in THEMES" :key="key"
            class="theme-swatch"
            :class="{ active: selectedTheme === key }"
            @click="pickTheme(key)"
            :title="t.label"
          >
            <span class="swatch-grad" :style="{ background: t.navGrad }" />
            <span class="swatch-label">{{ t.label }}</span>
            <span v-if="selectedTheme === key" class="swatch-check">✓</span>
          </button>
        </div>
        <button v-if="selectedTheme !== savedTheme" class="btn primary sm" :disabled="savingTheme" @click="saveTheme">
          {{ savingTheme ? 'جاري الحفظ…' : 'حفظ المظهر' }}
        </button>
      </div>

      <div v-if="catalogLoading" class="empty-state">جاري التحميل…</div>
      <div v-else-if="!catalog.length" class="empty-state">لا توجد فئات مرتبطة بدفعات PalPay</div>
      <div v-else class="catalog-table">
        <div class="catalog-head">
          <span>الفئة</span>
          <span>السعر</span>
          <span>المخزون</span>
          <span>الحالة</span>
        </div>
        <div v-for="c in catalog" :key="c.id" class="catalog-row" :class="{ disabled: !c.palpay_enabled }">
          <div class="cat-name">
            {{ c.name }}
            <small v-if="c.speed" class="cat-speed">{{ c.speed }}</small>
          </div>
          <div class="cat-price">{{ fMoney(c.store_price) }}</div>
          <div class="cat-stock">
            <span class="stock-badge" :class="stockClass(c.stock)">{{ c.stock }}</span>
            <span class="stock-label">بطاقة</span>
          </div>
          <div class="cat-toggle">
            <button
              class="toggle-btn"
              :class="{ on: c.palpay_enabled }"
              @click="toggleCat(c)"
              :disabled="c.toggling"
            >
              <span class="toggle-knob" />
            </button>
            <span class="toggle-label">{{ c.palpay_enabled ? 'مفعّل' : 'موقوف' }}</span>
          </div>
        </div>
      </div>
    </template>

  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney, fDT } from '../../composables/format'
import { fail, toast } from '../../composables/toast'

const { api } = useApi()

const THEMES = {
  purple:    { label: 'بنفسجي',          navGrad: 'linear-gradient(100deg,#1a0820 60%,#921e8e)' },
  fastBlue:  { label: 'فاست نت — أزرق', navGrad: 'linear-gradient(100deg,#061520 60%,#0d9fd8)' },
  fastGreen: { label: 'فاست نت — أخضر', navGrad: 'linear-gradient(100deg,#071a0f 60%,#4db87e)' },
  blue:      { label: 'أزرق داكن',       navGrad: 'linear-gradient(100deg,#071428 60%,#1565c0)' },
  emerald:   { label: 'زمردي',           navGrad: 'linear-gradient(100deg,#022c1e 60%,#047857)' },
  crimson:   { label: 'قرمزي',           navGrad: 'linear-gradient(100deg,#1a0505 60%,#b91c1c)' },
  gold:      { label: 'ذهبي',            navGrad: 'linear-gradient(100deg,#1a0f00 60%,#b45309)' },
  night:     { label: 'ليلي',            navGrad: '#0f172a' },
  slate:     { label: 'رمادي',           navGrad: '#334155' },
}

const selectedTheme = ref('purple')
const savedTheme    = ref('purple')
const savingTheme   = ref(false)

const tab          = ref('orders')
const loading      = ref(true)
const rows         = ref([])
const total        = ref(0)
const stats        = ref(null)
const statusFilter = ref('')
const searchQ      = ref('')
const expanded     = ref(new Set())
const catalog      = ref([])
const catalogLoading = ref(false)
let page = 1

const lowStockItems = computed(() => catalog.value.filter(c => (c.low_stock || c.warn_stock) && c.palpay_enabled))

function statusLabel(s) {
  return { pending_otp: 'بانتظار OTP', completed: 'مكتمل', failed: 'فاشل', expired: 'منتهي' }[s] || s
}
function statusClass(s) {
  return { pending_otp: 'amber', completed: 'green', failed: 'red', expired: '' }[s] || ''
}
function stockClass(n) {
  if (n <= 0)   return 'out'
  if (n <= 200) return 'low'
  if (n <= 500) return 'med'
  return 'ok'
}

function toggle(id) {
  const s = new Set(expanded.value)
  s.has(id) ? s.delete(id) : s.add(id)
  expanded.value = s
}

function groupCards(list) {
  const g = {}
  for (const c of list) {
    if (!g[c.cat_name]) g[c.cat_name] = []
    g[c.cat_name].push(c)
  }
  return g
}

function buildParams(p = 1) {
  const params = { page: p }
  if (statusFilter.value) params.status = statusFilter.value
  if (searchQ.value)      params.q      = searchQ.value
  return params
}

async function load() {
  loading.value = true; page = 1; rows.value = []; expanded.value = new Set()
  try {
    const d = await api('/admin/palpay-orders', { params: buildParams(1) })
    rows.value  = d.rows  || []
    total.value = d.total || 0
    stats.value = d.stats || null
  } catch (e) { fail(e) } finally { loading.value = false }
}

async function loadMore() {
  page++
  try {
    const d = await api('/admin/palpay-orders', { params: buildParams(page) })
    rows.value.push(...(d.rows || []))
  } catch (e) { fail(e) }
}

async function loadCatalog() {
  if (catalog.value.length) return
  catalogLoading.value = true
  try {
    const d = await api('/admin/palpay-catalog')
    catalog.value = (d.items || []).map(c => ({ ...c, toggling: false }))
    if (d.theme) { selectedTheme.value = d.theme; savedTheme.value = d.theme }
  } catch (e) { fail(e) } finally { catalogLoading.value = false }
}

function pickTheme(key) { selectedTheme.value = key }

async function saveTheme() {
  savingTheme.value = true
  try {
    await api('/admin/settings', { method: 'PUT', data: { palpay_theme: selectedTheme.value } })
    savedTheme.value = selectedTheme.value
    toast('تم حفظ المظهر')
  } catch (e) { fail(e) } finally { savingTheme.value = false }
}

async function toggleCat(c) {
  c.toggling = true
  try {
    const d = await api(`/admin/palpay-catalog/${c.id}/toggle`, { method: 'PATCH' })
    c.palpay_enabled = d.palpay_enabled
    toast(d.palpay_enabled ? `تم تفعيل "${c.name}" في المتجر` : `تم إيقاف "${c.name}" من المتجر`)
  } catch (e) { fail(e) } finally { c.toggling = false }
}

onMounted(load)
</script>

<style scoped>
/* Stats */
.stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 16px }
.stat-card { background: var(--surface); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; text-align: center }
.stat-card.green  { border-color: #bbf7d0; background: #f0fdf4 }
.stat-card.amber  { border-color: #fde68a; background: #fffbeb }
.stat-card.purple { border-color: #e9d5ff; background: #faf5ff }
.stat-val   { font-size: 22px; font-weight: 800; color: var(--ink) }
.stat-label { font-size: 12px; color: var(--muted); margin-top: 2px }
@media (max-width: 600px) { .stats-row { grid-template-columns: repeat(2, 1fr) } }

/* Alert */
.alert-banner { display: flex; align-items: center; gap: 10px; background: #fef3c7; border: 1px solid #fcd34d; border-radius: 10px; padding: 10px 14px; font-size: 13px; color: #92400e; margin-bottom: 14px }

/* Tabs */
.tabs { display: flex; gap: 4px; border-bottom: 2px solid var(--line); margin-bottom: 16px }
.tab { padding: 8px 18px; border: none; background: none; color: var(--muted); font-size: 13px; font-weight: 600; cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all .15s; display: flex; align-items: center; gap: 6px }
.tab.active { color: #921e8e; border-bottom-color: #921e8e }
.tab-badge { background: #ef4444; color: #fff; font-size: 10px; font-weight: 700; border-radius: 10px; padding: 1px 6px; min-width: 18px; text-align: center }

/* Filter */
.filter-bar  { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 12px }
.search-wrap { position: relative; flex: 1 1 0; min-width: 160px; display: flex; align-items: center }
.search-icon { position: absolute; right: 9px; color: var(--muted); pointer-events: none; display: flex }
.search-input { width: 100%; border: 1px solid var(--line); border-radius: 8px; padding: 7px 32px 7px 30px; background: var(--surface); color: var(--ink); font-size: 13px; outline: none; transition: border-color .15s; box-sizing: border-box }
.search-input:focus { border-color: var(--primary) }
.search-clear { position: absolute; left: 8px; background: none; border: none; cursor: pointer; color: var(--muted); display: flex; padding: 0 }
.filter-select { border: 1px solid var(--line); border-radius: 8px; padding: 7px 10px; background: var(--surface); color: var(--ink); font-size: 13px }

/* Orders list */
.orders-list { display: flex; flex-direction: column; gap: 8px }
.order-card { background: var(--surface); border: 1px solid var(--line); border-radius: 12px; overflow: hidden }
.order-head { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; cursor: pointer; gap: 12px; transition: background .1s }
.order-head:hover { background: var(--bg, #f8fafc) }
.order-head-info { display: flex; flex-direction: column; gap: 2px; flex: 1; min-width: 0 }
.order-mobile { font-size: 14px; font-weight: 700; color: var(--ink) }
.order-date { font-size: 11px; color: var(--muted) }
.order-items { font-size: 12px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis }
.order-head-right { display: flex; align-items: center; gap: 10px; flex-shrink: 0 }
.order-total { font-size: 14px; white-space: nowrap }
.expand-ic { font-size: 11px; color: var(--muted) }

.order-detail { border-top: 1px solid var(--line); padding: 14px 16px; background: var(--bg, #f8fafc) }
.no-cards { font-size: 13px; color: var(--muted); text-align: center; padding: 10px 0 }
.card-group { margin-bottom: 14px }
.card-group-title { font-size: 13px; font-weight: 700; color: var(--ink); margin-bottom: 6px; padding-bottom: 4px; border-bottom: 2px solid #921e8e }
.card-table { display: flex; flex-direction: column; gap: 4px }
.card-table-head { display: grid; grid-template-columns: 28px 1fr 1fr; gap: 8px; font-size: 11px; font-weight: 600; color: var(--muted); padding: 4px 8px }
.card-table-row  { display: grid; grid-template-columns: 28px 1fr 1fr; gap: 8px; background: var(--surface); border-radius: 8px; padding: 7px 8px; align-items: center }
.card-num { font-size: 11px; color: var(--muted); text-align: center }
.card-val { font-size: 13px; font-weight: 600; color: var(--ink) }
.order-meta { display: flex; align-items: center; gap: 6px; font-size: 11px; color: var(--muted); margin-top: 10px; padding-top: 8px; border-top: 1px solid var(--line) }
.order-meta code { font-size: 11px; background: var(--line); padding: 2px 6px; border-radius: 4px }

/* Catalog table */
.catalog-table { display: flex; flex-direction: column; gap: 0; border: 1px solid var(--line); border-radius: 12px; overflow: hidden }
.catalog-head { display: grid; grid-template-columns: 1fr 100px 100px 130px; gap: 12px; padding: 10px 16px; background: var(--bg, #f8fafc); font-size: 11px; font-weight: 600; color: var(--muted) }
.catalog-row { display: grid; grid-template-columns: 1fr 100px 100px 130px; gap: 12px; padding: 12px 16px; align-items: center; border-top: 1px solid var(--line); background: var(--surface); transition: background .1s }
.catalog-row.disabled { background: var(--bg, #f8fafc); opacity: .7 }
.cat-name { font-size: 14px; font-weight: 600; color: var(--ink); display: flex; flex-direction: column; gap: 2px }
.cat-speed { font-size: 11px; color: var(--muted); font-weight: 400 }
.cat-price { font-size: 13px; font-weight: 700; color: var(--ink) }
.cat-stock { display: flex; align-items: center; gap: 5px }
.stock-badge { font-size: 13px; font-weight: 700; padding: 2px 10px; border-radius: 20px }
.stock-badge.ok  { background: #dcfce7; color: #16a34a }
.stock-badge.med { background: #fef9c3; color: #ca8a04 }
.stock-badge.low { background: #fee2e2; color: #dc2626 }
.stock-badge.out { background: #f1f5f9; color: #94a3b8 }
.stock-label { font-size: 11px; color: var(--muted) }

/* Toggle switch */
.cat-toggle { display: flex; align-items: center; gap: 8px }
.toggle-btn { position: relative; width: 40px; height: 22px; border-radius: 11px; border: none; background: #cbd5e1; cursor: pointer; transition: background .2s; padding: 0; flex-shrink: 0 }
.toggle-btn.on { background: #921e8e }
.toggle-btn:disabled { opacity: .5; cursor: default }
.toggle-knob { position: absolute; top: 3px; right: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; transition: transform .2s; display: block }
.toggle-btn.on .toggle-knob { transform: translateX(-18px) }
.toggle-label { font-size: 12px; color: var(--muted); min-width: 36px }

@media (max-width: 600px) {
  .catalog-head { display: none }
  .catalog-row { grid-template-columns: 1fr auto; grid-template-rows: auto auto }
  .cat-price { display: none }
  .cat-stock { grid-column: 1 }
  .cat-toggle { grid-row: 1; grid-column: 2; align-items: flex-start }
}

/* Theme panel */
.theme-panel { background: var(--surface); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; margin-bottom: 16px }
.theme-panel-title { font-size: 12px; font-weight: 700; color: var(--muted); letter-spacing: .04em; margin-bottom: 12px }
.theme-swatches { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 14px }
.theme-swatch {
  display: flex; flex-direction: column; align-items: center; gap: 6px;
  border: 2px solid var(--line); border-radius: 10px; padding: 8px 12px;
  cursor: pointer; background: var(--bg, #fff); transition: border-color .15s; position: relative; min-width: 80px;
}
.theme-swatch:hover { border-color: #94a3b8 }
.theme-swatch.active { border-color: #921e8e }
.swatch-grad { display: block; width: 56px; height: 28px; border-radius: 6px; flex-shrink: 0 }
.swatch-label { font-size: 11px; font-weight: 600; color: var(--ink) }
.swatch-check { position: absolute; top: -7px; left: -7px; width: 18px; height: 18px; border-radius: 50%; background: #921e8e; color: #fff; font-size: 10px; font-weight: 700; display: flex; align-items: center; justify-content: center }
</style>
