<template>
  <div class="page">
    <div class="page-hd">
      <h2>بيع البطاقات</h2>
      <div class="page-hd-actions">
        <button class="btn sm" @click="shiftWeek(-1)" v-html="icon('arrow-right',16)" />
        <span class="date-label">{{ fWeekLabel }}</span>
        <button class="btn sm" @click="shiftWeek(1)" v-html="icon('arrow-left',16)" />
        <button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> بيعة</button>
      </div>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div class="kpi-grid" style="--cols:3">
        <div class="kpi-card"><div class="kpi-label">عدد البطاقات</div><div class="kpi-val">{{ summary.count }}</div></div>
        <div class="kpi-card"><div class="kpi-label">الإيراد (₪)</div><div class="kpi-val">{{ fMoney(summary.revenue) }}</div></div>
        <div class="kpi-card"><div class="kpi-label">الربح (₪)</div><div class="kpi-val">{{ fMoney(summary.profit) }}</div></div>
      </div>
      <div v-if="!rows.length" class="empty-state">لا توجد مبيعات</div>
      <div v-else class="list">
        <div v-for="s in rows" :key="s.id" class="list-row">
          <div class="list-info">
            <b>{{ s.category_name }} × {{ s.qty }}</b>
            <small>{{ fDay(s.day) }}</small>
          </div>
          <span>₪{{ fMoney(s.net) }}</span>
        </div>
      </div>
    </template>

    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>بيع بطاقات</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>النوع
              <select v-model="form.category_id">
                <option value="">— اختر —</option>
                <option v-for="c in cats" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </label>
            <label>الكمية<input v-model.number="form.qty" type="number" min="1" /></label>
            <label>التاريخ<input v-model="form.day" type="date" /></label>
            <label>الموزع
              <select v-model="form.distributor_id">
                <option value="">— بدون —</option>
                <option v-for="d in distributors" :key="d.id" :value="d.id">{{ d.name }}</option>
              </select>
            </label>
          </div>
        </div>
        <footer><button class="btn primary" @click="add" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button></footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { fMoney, fDay, weekOf, fWeek, shiftDay } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const settings = useSettingsStore()
const loading = ref(true); const saving = ref(false)
const rows = ref([]); const cats = ref([]); const distributors = ref([])
const showAdd = ref(false)
const form = ref({ category_id:'', qty:1, day: new Date().toISOString().slice(0,10), distributor_id:'' })
const week = ref(weekOf(settings.today || new Date().toISOString().slice(0,10)))
const fWeekLabel = computed(() => fWeek(week.value))
const summary = computed(() => ({
  count: rows.value.reduce((a,r)=>a+r.qty,0),
  revenue: rows.value.reduce((a,r)=>a+(r.net||0),0),
  profit: rows.value.reduce((a,r)=>a+(r.net||0)-(r.qty*(r.unit_price||0)*(1-(r.discount||0)/100)),0),
}))

function shiftWeek(d) { week.value = shiftDay(week.value, d * 7); load() }

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/cards', { params: { from: week.value, to: shiftDay(week.value, 6) } })).rows || [] }
  catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/cards', { method:'POST', data: form.value }); toast('تم البيع'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(async () => {
  try {
    const [c, d] = await Promise.all([api('/admin/card-categories'), api('/admin/distributors')])
    cats.value = c.rows || []; distributors.value = d.rows || []
  } catch {}
  load()
})
</script>
