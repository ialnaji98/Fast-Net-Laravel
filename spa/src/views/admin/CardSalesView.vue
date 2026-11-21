<template>
  <div class="page">
    <div class="page-h">
      <h1>بيع البطاقات</h1>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <button class="btn sm" @click="shiftWeek(-1)" v-html="icon('arrow-right',16)" />
        <span style="font-weight:600;min-width:120px;text-align:center">{{ fWeekLabel }}</span>
        <button class="btn sm" @click="shiftWeek(1)" v-html="icon('arrow-left',16)" />
        <button class="btn primary sm" @click="openAdd"><span v-html="icon('plus',16)" />بيعة</button>
      </div>
    </div>

    <div class="filter-bar">
      <div class="search-wrap">
        <span class="search-icon" v-html="icon('search',15)" />
        <input v-model="searchQ" class="search-input" placeholder="بحث بنوع البطاقة أو الموزع…" @input="load" />
        <button v-if="searchQ" class="search-clear" @click="searchQ='';load()" v-html="icon('close',13)" />
      </div>
      <select v-if="distributors.length" v-model="filterDist" @change="load" class="filter-select">
        <option value="">جميع الموزعين</option>
        <option v-for="d in distributors" :key="d.id" :value="d.id">{{ d.name }}</option>
      </select>
      <button v-if="filterDist||searchQ" class="btn sm" @click="filterDist='';searchQ='';load()">مسح الفلاتر</button>
    </div>

    <div v-if="loading" class="empty" style="padding:40px 0"><span>جاري التحميل…</span></div>
    <template v-else>
      <!-- KPI strip -->
      <div class="kpi-strip">
        <div class="kpi-tile">
          <span class="kpi-lbl">عدد البطاقات</span>
          <span class="kpi-num">{{ summary.qty }}</span>
        </div>
        <div class="kpi-tile">
          <span class="kpi-lbl">الورقات</span>
          <span class="kpi-num">{{ fNum(summary.sheets) }}</span>
        </div>
        <div class="kpi-tile">
          <span class="kpi-lbl">الإيراد (₪)</span>
          <span class="kpi-num">{{ fMoney(summary.revenue) }}</span>
        </div>
        <div class="kpi-tile">
          <span class="kpi-lbl">تكلفة المزود (₪)</span>
          <span class="kpi-num neg">{{ fMoney(summary.providerCost) }}</span>
        </div>
        <div class="kpi-tile">
          <span class="kpi-lbl">صافي الربح (₪)</span>
          <span class="kpi-num" :class="summary.profit >= 0 ? 'ok' : 'neg'">{{ fMoney(summary.profit) }}</span>
        </div>
      </div>

      <div v-if="!rows.length" class="empty"><b>لا توجد مبيعات هذا الأسبوع</b></div>
      <div v-else class="list" style="margin-top:16px">
        <div v-for="s in rows" :key="s.id" class="li">
          <div class="li-main">
            <b>{{ s.category_name }} × {{ s.qty }} بطاقة</b>
            <span>{{ s.distributor_name || 'بدون موزع' }} · {{ fDay(s.day) }}</span>
          </div>
          <div class="li-end" style="flex-direction:column;align-items:flex-end;gap:2px">
            <b>₪{{ fMoney(s.net) }}</b>
            <small style="color:var(--ok)">ربح ₪{{ fMoney(s.gross_profit) }}</small>
          </div>
          <button class="icon-btn sm" style="color:var(--danger)" @click="del(s)" v-html="icon('trash',16)" />
        </div>
      </div>
    </template>

    <!-- Add modal -->
    <Teleport to="body">
      <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
        <div class="modal" style="max-width:440px">
          <header>
            <h3>بيع بطاقات</h3>
            <button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" />
          </header>
          <div class="modal-body">
            <div class="form">
              <!-- Category -->
              <label>نوع البطاقة
                <select v-model="form.category_id" @change="onCatChange">
                  <option value="">— اختر —</option>
                  <option v-for="c in cats" :key="c.id" :value="c.id">
                    {{ c.name }} (₪{{ c.price }} · {{ c.sheet_size }} بطاقة/ورقة · متاح: {{ stockMap[c.id] ?? 0 }})
                  </option>
                </select>
              </label>

              <!-- Stock indicator -->
              <div v-if="availableQty !== null" :class="['stock-badge', stockInsufficient ? 'bad' : 'ok']">
                <span v-html="icon(stockInsufficient ? 'warn' : 'check', 15)" />
                المتاح في المخزون: <b>{{ availableQty }}</b> بطاقة
                <span v-if="stockInsufficient"> — المطلوب {{ form.qty }} بطاقة (نقص {{ form.qty - availableQty }})</span>
              </div>

              <!-- Distributor -->
              <label>الموزع
                <select v-model="form.distributor_id" @change="onDistChange">
                  <option value="">— بدون موزع —</option>
                  <option v-for="d in distributors" :key="d.id" :value="d.id">{{ d.name }}</option>
                </select>
              </label>

              <!-- Sheets or qty -->
              <div class="cols">
                <label>
                  عدد الورقات
                  <input v-model.number="form.sheets" type="number" min="0" step="0.5" @input="onSheetsInput" />
                </label>
                <label>
                  عدد البطاقات
                  <input v-model.number="form.qty" type="number" min="1" @input="onQtyInput" />
                </label>
              </div>

              <!-- Sheet price -->
              <label>
                سعر الورقة (₪)
                <input v-model.number="form.sheet_price" type="number" min="0" step="0.01" @input="calcPreview" />
              </label>

              <!-- Date -->
              <label>التاريخ<input v-model="form.day" type="date" /></label>

              <!-- Profit preview -->
              <div v-if="preview.net > 0" class="profit-box">
                <div class="profit-row">
                  <span>الإيراد</span>
                  <b>₪{{ fMoney(preview.net) }}</b>
                </div>
                <div class="profit-row">
                  <span>تكلفة المزود ({{ preview.pct }}%)</span>
                  <b class="neg">— ₪{{ fMoney(preview.cost) }}</b>
                </div>
                <div class="profit-row total">
                  <span>صافي الربح</span>
                  <b :class="preview.profit >= 0 ? 'ok' : 'neg'">₪{{ fMoney(preview.profit) }}</b>
                </div>
              </div>

              <label>ملاحظة<input v-model="form.note" /></label>
            </div>
          </div>
          <footer>
            <div v-if="stockInsufficient" style="color:var(--danger);font-size:13px;margin-bottom:8px">
              المخزون غير كافٍ — لا يمكن إتمام البيع
            </div>
            <button class="btn primary" @click="add" :disabled="saving || !form.category_id || stockInsufficient">
              {{ saving ? 'جاري…' : 'حفظ' }}
            </button>
          </footer>
        </div>
      </div>
    </Teleport>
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
const filterDist = ref(''); const searchQ = ref('')
const providerSharePct = ref(40)
const stockMap = ref({}) // category_id => qty

const form = ref({
  category_id: '', distributor_id: '',
  sheets: 1, qty: 60,
  sheet_price: 0, day: new Date().toISOString().slice(0,10), note: '',
})

const preview = ref({ net: 0, cost: 0, profit: 0, pct: 40 })

const week = ref(weekOf(settings.today || new Date().toISOString().slice(0,10)))
const fWeekLabel = computed(() => fWeek(week.value))

function fNum(n) { return Number(n).toFixed(n % 1 === 0 ? 0 : 1) }

const summary = computed(() => ({
  qty:          rows.value.reduce((a,r)=>a+(+r.qty||0),0),
  sheets:       rows.value.reduce((a,r)=>a+(+r.sheets||0),0),
  revenue:      rows.value.reduce((a,r)=>a+(+r.net||0),0),
  providerCost: rows.value.reduce((a,r)=>a+(+r.provider_cost||0),0),
  profit:       rows.value.reduce((a,r)=>a+(+r.gross_profit||0),0),
}))

function getSelectedCat() { return cats.value.find(c => c.id == form.value.category_id) }
function getSelectedDist() { return distributors.value.find(d => d.id == form.value.distributor_id) }
const availableQty = computed(() => form.value.category_id ? (stockMap.value[form.value.category_id] ?? 0) : null)
const stockInsufficient = computed(() => availableQty.value !== null && form.value.qty > availableQty.value)

function calcPreview() {
  const cat = getSelectedCat()
  const sheets     = +(form.value.sheets) || 0
  const sheetPrice = +(form.value.sheet_price) || 0
  const faceValue  = cat ? +(cat.price) : 0
  const sheetSize  = cat ? +(cat.sheet_size || 60) : 60
  const qty        = Math.ceil(sheets * sheetSize)
  const pct        = providerSharePct.value
  const net        = Math.round(sheets * sheetPrice * 100) / 100
  const cost       = Math.round(qty * faceValue * pct / 100 * 100) / 100
  preview.value    = { net, cost, profit: Math.round((net - cost) * 100) / 100, pct }
}

function onCatChange() {
  const cat = getSelectedCat()
  if (!cat) return
  form.value.qty = cat.sheet_size || 60
  form.value.sheets = 1
  calcPreview()
}

function onDistChange() {
  const dist = getSelectedDist()
  if (dist && dist.sheet_price > 0) form.value.sheet_price = dist.sheet_price
  calcPreview()
}

function onSheetsInput() {
  const cat = getSelectedCat()
  const size = cat ? +(cat.sheet_size || 60) : 60
  form.value.qty = Math.ceil((+form.value.sheets || 0) * size)
  calcPreview()
}

function onQtyInput() {
  const cat = getSelectedCat()
  const size = cat ? +(cat.sheet_size || 60) : 60
  form.value.sheets = size > 0 ? Math.round((+form.value.qty || 0) / size * 1000) / 1000 : 0
  calcPreview()
}

function openAdd() {
  form.value = { category_id:'', distributor_id:'', sheets:1, qty:60, sheet_price:0, day: new Date().toISOString().slice(0,10), note:'' }
  preview.value = { net:0, cost:0, profit:0, pct: providerSharePct.value }
  showAdd.value = true
}

function shiftWeek(d) { week.value = shiftDay(week.value, d * 7); load() }

async function load() {
  loading.value = true
  try {
    const params = { from: week.value, to: shiftDay(week.value, 6) }
    if (filterDist.value) params.distributor = filterDist.value
    if (searchQ.value)    params.q           = searchQ.value
    const res = await api('/admin/cards', { params })
    rows.value = res.rows || []
  } catch (e) { fail(e) } finally { loading.value = false }
}

async function add() {
  if (!form.value.category_id) return
  saving.value = true
  try {
    await api('/admin/cards', { method:'POST', data: form.value })
    toast('تم تسجيل البيع'); showAdd.value = false
    loadStock(); load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

async function del(s) {
  if (!confirm(`حذف بيعة ${s.category_name} × ${s.qty}؟`)) return
  try { await api(`/admin/cards/${s.id}`, { method:'DELETE' }); toast('تم الحذف'); loadStock(); load() }
  catch (e) { fail(e) }
}

async function loadStock() {
  try { stockMap.value = await api('/admin/card-stock/available') } catch {}
}

onMounted(async () => {
  try {
    const [c, d, s] = await Promise.all([
      api('/admin/card-categories'),
      api('/admin/distributors'),
      api('/admin/settings'),
    ])
    cats.value             = c.rows || []
    distributors.value     = d.rows || []
    providerSharePct.value = +(s.provider_share_pct || 40)
  } catch {}
  loadStock()
  load()
})
</script>

<style scoped>
.filter-bar  { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:12px }
.search-wrap { position:relative; flex:1 1 0; min-width:160px; display:flex; align-items:center }
.search-icon { position:absolute; right:9px; color:var(--muted); pointer-events:none; display:flex }
.search-input { width:100%; border:1px solid var(--line); border-radius:8px; padding:7px 32px 7px 30px; background:var(--surface); color:var(--ink); font-size:13px; outline:none; transition:border-color .15s; box-sizing:border-box }
.search-input:focus { border-color:var(--primary) }
.search-clear { position:absolute; left:8px; background:none; border:none; cursor:pointer; color:var(--muted); display:flex; padding:0 }
.filter-select { border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px; flex:0 0 auto; width:auto }
@media (max-width:600px) { .search-wrap { flex:1 1 100% } .filter-select { flex:1 1 calc(50% - 4px) } }
.kpi-strip { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:4px; }
.kpi-tile  { flex:1; min-width:100px; background:var(--surface); border:1px solid var(--line); border-radius:14px; padding:12px 14px; }
.kpi-lbl   { display:block; font-size:12px; color:var(--muted); font-weight:600; margin-bottom:4px; }
.kpi-num   { font-size:20px; font-weight:700; }
.kpi-num.ok  { color:var(--ok); }
.kpi-num.neg { color:var(--danger); }

.profit-box { background:var(--surface-2); border:1px solid var(--line); border-radius:12px; padding:12px 14px; display:grid; gap:8px; }
.profit-row { display:flex; justify-content:space-between; align-items:center; font-size:14px; }
.profit-row span { color:var(--muted); }
.profit-row.total { padding-top:8px; border-top:1px solid var(--line); font-size:15px; font-weight:700; }
.profit-row .ok  { color:var(--ok); }
.profit-row .neg { color:var(--danger); }

.stock-badge { display:flex; align-items:center; gap:7px; padding:9px 13px; border-radius:10px; font-size:13.5px; font-weight:500; }
.stock-badge.ok  { background:var(--ok-soft);     color:var(--ok); }
.stock-badge.bad { background:var(--danger-soft); color:var(--danger); }
.stock-badge b   { font-weight:700; }
</style>
