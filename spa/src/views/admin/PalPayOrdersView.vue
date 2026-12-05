<template>
  <div class="page">
    <div class="page-hd">
      <h2>طلبات متجر PalPay</h2>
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

    <!-- Filter bar -->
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
        <!-- Row header -->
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

        <!-- Expanded cards -->
        <div v-if="expanded.has(r.id)" class="order-detail">
          <div v-if="!r.cards?.length" class="no-cards">
            {{ r.status === 'completed' ? 'لا توجد بيانات بطاقات' : 'لم تُسلَّم بطاقات بعد' }}
          </div>
          <template v-else>
            <div v-for="(group, name) in groupCards(r.cards)" :key="name" class="card-group">
              <div class="card-group-title">{{ name }}</div>
              <div class="card-table">
                <div class="card-table-head">
                  <span>#</span><span>اسم المستخدم</span><span>كلمة المرور</span>
                </div>
                <div v-for="(c, ci) in group" :key="ci" class="card-table-row">
                  <span class="card-num">{{ ci + 1 }}</span>
                  <span class="card-val" dir="ltr">{{ c.username }}</span>
                  <span class="card-val" dir="ltr">{{ c.password }}</span>
                </div>
              </div>
            </div>
          </template>
          <div class="order-meta">
            <span>رقم الطلب:</span>
            <code>{{ r.id }}</code>
          </div>
        </div>
      </div>
    </div>

    <div v-if="rows.length && rows.length < total" style="text-align:center;margin-top:16px">
      <button class="btn sm" @click="loadMore">تحميل المزيد</button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney, fDT } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi()
const loading      = ref(true)
const rows         = ref([])
const total        = ref(0)
const stats        = ref(null)
const statusFilter = ref('')
const searchQ      = ref('')
const expanded     = ref(new Set())
let page = 1

function statusLabel(s) {
  return { pending_otp: 'بانتظار OTP', completed: 'مكتمل', failed: 'فاشل', expired: 'منتهي' }[s] || s
}
function statusClass(s) {
  return { pending_otp: 'amber', completed: 'green', failed: 'red', expired: '' }[s] || ''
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
    rows.value = d.rows || []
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

onMounted(load)
</script>

<style scoped>
/* Stats */
.stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px }
.stat-card { background: var(--surface); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; text-align: center }
.stat-card.green  { border-color: #bbf7d0; background: #f0fdf4 }
.stat-card.amber  { border-color: #fde68a; background: #fffbeb }
.stat-card.purple { border-color: #e9d5ff; background: #faf5ff }
.stat-val   { font-size: 22px; font-weight: 800; color: var(--ink) }
.stat-label { font-size: 12px; color: var(--muted); margin-top: 2px }
@media (max-width: 600px) { .stats-row { grid-template-columns: repeat(2, 1fr) } }

/* Filter */
.filter-bar  { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 12px }
.search-wrap { position: relative; flex: 1 1 0; min-width: 160px; display: flex; align-items: center }
.search-icon { position: absolute; right: 9px; color: var(--muted); pointer-events: none; display: flex }
.search-input { width: 100%; border: 1px solid var(--line); border-radius: 8px; padding: 7px 32px 7px 30px; background: var(--surface); color: var(--ink); font-size: 13px; outline: none; transition: border-color .15s; box-sizing: border-box }
.search-input:focus { border-color: var(--primary) }
.search-clear { position: absolute; left: 8px; background: none; border: none; cursor: pointer; color: var(--muted); display: flex; padding: 0 }
.filter-select { border: 1px solid var(--line); border-radius: 8px; padding: 7px 10px; background: var(--surface); color: var(--ink); font-size: 13px }

/* Orders */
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
</style>
