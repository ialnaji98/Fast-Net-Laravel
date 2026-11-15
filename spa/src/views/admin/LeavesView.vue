<template>
  <div class="page">
    <div class="page-hd"><h2>الإجازات</h2></div>
    <div class="tabs">
      <button :class="{on:tab==='pending'}" @click="tab='pending';load()">معلّقة</button>
      <button :class="{on:tab==='approved'}" @click="tab='approved';load()">مقبولة</button>
      <button :class="{on:tab==='rejected'}" @click="tab='rejected';load()">مرفوضة</button>
    </div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد طلبات</div>
    <div v-else class="list">
      <div v-for="l in rows" :key="l.id" class="list-row">
        <div class="list-info">
          <b>{{ l.name }}</b>
          <small>{{ fDay(l.from_day) }} – {{ fDay(l.to_day) }}</small>
          <p v-if="l.reason" style="color:var(--muted);margin:4px 0 0;font-size:13px">{{ l.reason }}</p>
        </div>
        <div v-if="l.status==='pending'" style="display:flex;gap:6px">
          <button class="btn success sm" @click="approve(l)">قبول</button>
          <button class="btn danger sm" @click="reject(l)">رفض</button>
        </div>
        <span v-else class="badge" :class="l.status==='approved'?'green':'red'">{{ l.status==='approved'?'مقبول':'مرفوض' }}</span>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { fDay } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const tab = ref('pending'); const rows = ref([])

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/leaves', { params: { status: tab.value } })).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function approve(l) { try { await api(`/admin/leaves/${l.id}/decide`, { method:'POST', data: { status: 'approved' } }); load() } catch (e) { fail(e) } }
async function reject(l) { try { await api(`/admin/leaves/${l.id}/decide`, { method:'POST', data: { status: 'rejected' } }); load() } catch (e) { fail(e) } }
onMounted(load)
</script>
