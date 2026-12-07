<template>
  <div class="page">
    <div class="page-hd"><h2>المخزون</h2><button class="btn primary sm" @click="showWithdraw=true"><span v-html="icon('minus',16)" /> سحب</button></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا يوجد أصناف</div>
    <template v-else>
      <input v-model="q" class="inv-search" placeholder="بحث بالاسم أو التفاصيل…" />
      <div v-if="!groups.length" class="empty-state">لا نتائج</div>
      <div v-for="g in groups" :key="g.name" class="inv-group">
        <div class="section-hd">{{ g.name || 'أصناف أخرى' }}</div>
        <div class="list">
          <div v-for="i in g.items" :key="i.id" class="list-row">
            <div class="list-info"><b>{{ i.name }}</b><small>{{ detailsOf(i) }}<template v-if="detailsOf(i)"> · </template>{{ i.unit }}</small></div>
            <span class="badge" :class="i.qty_in_stock>0?'green':'red'">{{ i.qty_in_stock }}</span>
          </div>
        </div>
      </div>
    </template>
    <div v-if="showWithdraw" class="modal-wrap in" @click.self="showWithdraw=false">
      <div class="modal">
        <header><h3>سحب من المخزون</h3><button class="icon-btn" @click="showWithdraw=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الصنف
              <select v-model="form.item_id">
                <option value="">— اختر —</option>
                <optgroup v-for="g in allGroups" :key="g.name" :label="g.name || 'أصناف أخرى'">
                  <option v-for="i in g.items" :key="i.id" :value="i.id">{{ i.name }} ({{ i.qty_in_stock }})</option>
                </optgroup>
              </select>
            </label>
            <label>الكمية<input v-model.number="form.qty" type="number" min="1" /></label>
            <label>الملاحظة<input v-model="form.note" /></label>
          </div>
        </div>
        <footer><button class="btn primary" @click="withdraw" :disabled="saving">{{ saving?'جاري…':'سحب' }}</button></footer>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const saving = ref(false)
const rows = ref([]); const showWithdraw = ref(false); const form = ref({ item_id:'', qty:1, note:'' })
const q = ref('')

// "key: value" pairs of an item's details (النوع: TP-Link · نوع السوفت: v2).
const detailsOf = (i) => Object.entries(i.attrs || {}).filter(([, v]) => v).map(([k, v]) => `${k}: ${v}`).join(' · ')

function groupBy(list) {
  const map = new Map()
  for (const i of list) {
    const k = i.category || ''
    if (!map.has(k)) map.set(k, [])
    map.get(k).push(i)
  }
  return [...map.entries()]
    .sort(([a], [b]) => (a === '' ? 1 : b === '' ? -1 : a.localeCompare(b, 'ar')))
    .map(([name, items]) => ({ name, items }))
}
const allGroups = computed(() => groupBy(rows.value))
const groups = computed(() => {
  const s = q.value.trim().toLowerCase()
  return groupBy(s ? rows.value.filter(i => `${i.name} ${i.category} ${detailsOf(i)}`.toLowerCase().includes(s)) : rows.value)
})

async function load() {
  loading.value = true
  try { rows.value = (await api('/inventory/items')).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function withdraw() {
  saving.value = true
  try { await api('/inventory/withdraw', { method:'POST', data: form.value }); toast('تم'); showWithdraw.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>

<style scoped>
.inv-group  { margin-bottom: 14px }
.inv-search { width:100%; border:1px solid var(--line); border-radius:8px; padding:8px 12px; background:var(--surface); color:var(--ink); font-size:14px; outline:none; box-sizing:border-box; margin-bottom:12px }
</style>
