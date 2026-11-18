<template>
  <div class="page">
    <div class="page-hd">
      <h2>طلبات المتجر</h2>
      <div style="display:flex;gap:8px;align-items:center">
        <select v-model="statusFilter" @change="load" style="font-size:13px;padding:6px 10px;border-radius:8px;border:1px solid var(--line)">
          <option value="">كل الطلبات</option>
          <option value="pending_otp">بانتظار OTP</option>
          <option value="completed">مكتملة</option>
          <option value="failed">فاشلة</option>
          <option value="expired">منتهية</option>
        </select>
        <a :href="`#/store`" target="_blank" class="btn sm">فتح المتجر ↗</a>
      </div>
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
import { fMoney, fDT } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi()
const loading = ref(true)
const rows = ref([])
const total = ref(0)
const statusFilter = ref('')
let page = 1

function statusLabel(s) {
  return { pending_otp: 'بانتظار OTP', completed: 'مكتمل', failed: 'فاشل', expired: 'منتهي' }[s] || s
}
function statusClass(s) {
  return { pending_otp: 'amber', completed: 'green', failed: 'red', expired: '' }[s] || ''
}

async function load() {
  loading.value = true; page = 1; rows.value = []
  try {
    const params = { page: 1 }
    if (statusFilter.value) params.status = statusFilter.value
    const d = await api('/admin/store-orders', { params })
    rows.value = d.rows || []; total.value = d.total || 0
  } catch (e) { fail(e) } finally { loading.value = false }
}

async function loadMore() {
  page++
  try {
    const params = { page }
    if (statusFilter.value) params.status = statusFilter.value
    const d = await api('/admin/store-orders', { params })
    rows.value.push(...(d.rows || []))
  } catch (e) { fail(e) }
}

onMounted(load)
</script>
