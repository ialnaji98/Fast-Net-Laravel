<template>
  <div class="page">
    <div class="page-hd">
      <h2>طلبات المتجر</h2>
      <a :href="`#/store`" target="_blank" class="btn sm">فتح المتجر ↗</a>
    </div>

    <div class="filter-bar">
      <div class="search-wrap">
        <span class="search-icon" v-html="icon('search',15)" />
        <input v-model="searchQ" class="search-input" placeholder="بحث برقم الجوال…" @input="load" />
        <button v-if="searchQ" class="search-clear" @click="searchQ='';load()" v-html="icon('close',13)" />
      </div>
      <select v-model="statusFilter" @change="load" class="filter-select sm">
        <option value="">كل الطلبات</option>
        <option value="pending_otp">بانتظار OTP</option>
        <option value="completed">مكتملة</option>
        <option value="failed">فاشلة</option>
        <option value="expired">منتهية</option>
      </select>
      <button v-if="statusFilter||searchQ" class="btn sm" @click="statusFilter='';searchQ='';load()">مسح</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد طلبات</div>

    <div v-else class="list">
      <div v-for="r in rows" :key="r.id" class="list-row order-row">
        <div class="list-info">
          <b>{{ r.mobile }}</b>
          <small>
            {{ fDT(r.created_at) }}
            <span v-if="r.items?.length">
              · {{ r.items.map(i => `${i.cat_name} ×${i.quantity}`).join('، ') }}
            </span>
          </small>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
          <span class="badge" :class="statusClass(r.status)">{{ statusLabel(r.status) }}</span>
          <b style="font-size:14px;white-space:nowrap">₪{{ fMoney(r.total) }}</b>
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
const loading = ref(true)
const rows = ref([])
const total = ref(0)
const statusFilter = ref(''); const searchQ = ref('')
let page = 1

function statusLabel(s) {
  return { pending_otp: 'بانتظار OTP', completed: 'مكتمل', failed: 'فاشل', expired: 'منتهي' }[s] || s
}
function statusClass(s) {
  return { pending_otp: 'amber', completed: 'green', failed: 'red', expired: '' }[s] || ''
}

function buildParams(p = 1) {
  const params = { page: p }
  if (statusFilter.value) params.status = statusFilter.value
  if (searchQ.value)      params.q      = searchQ.value
  return params
}

async function load() {
  loading.value = true; page = 1; rows.value = []
  try {
    const d = await api('/admin/store-orders', { params: buildParams(1) })
    rows.value = d.rows || []; total.value = d.total || 0
  } catch (e) { fail(e) } finally { loading.value = false }
}

async function loadMore() {
  page++
  try {
    const d = await api('/admin/store-orders', { params: buildParams(page) })
    rows.value.push(...(d.rows || []))
  } catch (e) { fail(e) }
}

onMounted(load)
</script>

<style scoped>
.filter-bar  { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:12px }
.search-wrap { position:relative; flex:1 1 0; min-width:160px; display:flex; align-items:center }
.search-icon { position:absolute; right:9px; color:var(--muted); pointer-events:none; display:flex }
.search-input { width:100%; border:1px solid var(--line); border-radius:8px; padding:7px 32px 7px 30px; background:var(--surface); color:var(--ink); font-size:13px; outline:none; transition:border-color .15s; box-sizing:border-box }
.search-input:focus { border-color:var(--primary) }
.search-clear { position:absolute; left:8px; background:none; border:none; cursor:pointer; color:var(--muted); display:flex; padding:0 }
.filter-select { border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px; flex:0 0 auto; width:auto }
.filter-select.sm { min-width:110px }
@media (max-width:600px) { .search-wrap { flex:1 1 100% } .filter-select { flex:1 1 calc(50% - 4px) } }
</style>
