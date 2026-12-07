<template>
  <div class="page">
    <div class="page-hd">
      <h2>المخزون</h2>
      <div class="page-hd-actions">
        <button class="btn sm" @click="showCats=true">التصنيفات</button>
        <button class="btn primary sm" @click="openAdd"><span v-html="icon('plus',16)" /> صنف جديد</button>
      </div>
    </div>

    <div class="filter-bar">
      <div class="search-wrap">
        <span class="search-icon" v-html="icon('search',15)" />
        <input v-model="q" class="search-input" placeholder="بحث بالاسم أو التفاصيل…" />
        <button v-if="q" class="search-clear" @click="q=''" v-html="icon('close',13)" />
      </div>
      <select v-model="filterCat" class="filter-select">
        <option value="">كل التصنيفات</option>
        <option v-for="c in categoryNames" :key="c" :value="c">{{ c }}</option>
        <option :value="NO_CAT">بدون تصنيف</option>
      </select>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">المخزون فارغ</div>
    <div v-else-if="!groups.length" class="empty-state">لا نتائج</div>
    <template v-else>
      <div v-for="g in groups" :key="g.name" class="inv-group">
        <div class="section-hd">{{ g.name || 'بدون تصنيف' }} ({{ g.items.length }})</div>
        <div class="list">
          <div v-for="i in g.items" :key="i.id" class="list-row" :class="{ 'inv-off': !i.active }">
            <div class="list-info">
              <b>{{ i.name }}</b>
              <small>{{ detailsOf(i) }}<template v-if="detailsOf(i)"> · </template>وحدة: {{ i.unit }}<template v-if="!i.active"> · موقوف</template></small>
            </div>
            <span class="badge" :class="i.qty_in_stock>0?'green':'red'">{{ fNum(i.qty_in_stock) }}</span>
            <button class="btn sm" @click="openRestock(i)" title="إضافة كمية">+ كمية</button>
            <button class="icon-btn" @click="openEdit(i)" title="تعديل" v-html="icon('edit',18)" />
            <button class="icon-btn" @click="del(i)" title="حذف" v-html="icon('trash',18)" />
          </div>
        </div>
      </div>
    </template>

    <!-- Item modal -->
    <div v-if="showItem" class="modal-wrap in" @click.self="showItem=false">
      <div class="modal">
        <header><h3>{{ form.id ? 'تعديل صنف' : 'صنف جديد' }}</h3><button class="icon-btn" @click="showItem=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>التصنيف
              <select v-model="form.category" @change="onCategoryChange">
                <option value="">— بدون تصنيف —</option>
                <option v-for="c in categories" :key="c.id" :value="c.name">{{ c.name }}</option>
                <option v-if="form.category && !categoryNames.includes(form.category)" :value="form.category">{{ form.category }}</option>
              </select>
            </label>

            <template v-if="formFields.length">
              <label v-for="f in formFields" :key="f">{{ f }}
                <!-- List field: pick a value, or add a new one (it joins the list on save) -->
                <template v-if="optionsOf(f).length || form.adding[f]">
                  <select :value="form.adding[f] ? NEW : (form.attrs[f] || '')" @change="pickValue(f, $event.target.value)">
                    <option value="">— اختر —</option>
                    <option v-for="o in optionsOf(f)" :key="o" :value="o">{{ o }}</option>
                    <option v-if="form.attrs[f] && !form.adding[f] && !optionsOf(f).includes(form.attrs[f])" :value="form.attrs[f]">{{ form.attrs[f] }}</option>
                    <option :value="NEW">＋ قيمة جديدة…</option>
                  </select>
                  <input v-if="form.adding[f]" v-model="form.attrs[f]" :placeholder="'قيمة جديدة لـ ' + f" />
                </template>
                <input v-else v-model="form.attrs[f]" :placeholder="f" />
              </label>
            </template>
            <small v-else-if="form.category" class="muted">هذا التصنيف بدون حقول تفصيل. تقدر تضيف حقول وقوائمها من «التصنيفات».</small>

            <label>الاسم <span class="muted">(يتولد تلقائياً من التصنيف والتفاصيل)</span>
              <input v-model="form.name" @input="form.nameAuto=false" :placeholder="autoName || 'اسم الصنف'" />
            </label>
            <div class="cols">
              <label>الوحدة<input v-model="form.unit" placeholder="قطعة، متر، لتر…" /></label>
              <label v-if="!form.id">الكمية الحالية<input v-model.number="form.qty" type="number" min="0" /></label>
              <label v-else>السعر (₪)<input v-model.number="form.price" type="number" min="0" /></label>
            </div>
            <label v-if="!form.id">السعر (₪)<input v-model.number="form.price" type="number" min="0" /></label>
            <label>ملاحظة<input v-model="form.notes" /></label>
          </div>
        </div>
        <footer><button class="btn primary" @click="saveItem" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button></footer>
      </div>
    </div>

    <!-- Restock modal -->
    <div v-if="restock.show" class="modal-wrap in" @click.self="restock.show=false">
      <div class="modal" style="max-width:380px">
        <header><h3>إضافة كمية</h3><button class="icon-btn" @click="restock.show=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الصنف<input :value="restock.name" disabled /></label>
            <label>الكمية المضافة<input v-model.number="restock.qty" type="number" min="1" @keyup.enter="doRestock" /></label>
          </div>
        </div>
        <footer><button class="btn primary" @click="doRestock" :disabled="saving">{{ saving?'جاري…':'إضافة' }}</button></footer>
      </div>
    </div>

    <!-- Categories modal -->
    <div v-if="showCats" class="modal-wrap in" @click.self="closeCats">
      <div class="modal">
        <header><h3>تصنيفات المخزون</h3><button class="icon-btn" @click="closeCats" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <p class="muted" style="margin:0 0 10px">لكل تصنيف حقول، وكل حقل قائمة قيم يختار منها المدير عند إضافة الصنف. مثال: راوتر ← النوع (TP-Link، Huawei)، نوع السوفت (v1، v2). وتقدر تضيف قيمة جديدة وقت إضافة الصنف فتنحفظ بالقائمة.</p>

          <div v-if="!categories.length" class="empty-state" style="min-height:60px">لا توجد تصنيفات</div>
          <div v-else class="list" style="margin-bottom:14px">
            <div v-for="c in categories" :key="c.id" class="list-row">
              <div class="list-info">
                <b>{{ c.name }}</b>
                <small>{{ c.fields.length ? c.fields.map(f => f.name + (f.options.length ? ` (${f.options.length})` : '')).join(' · ') : 'بدون حقول' }}</small>
              </div>
              <button class="icon-btn" @click="editCat(c)" title="تعديل" v-html="icon('edit',18)" />
              <button class="icon-btn" @click="delCat(c)" title="حذف" v-html="icon('trash',18)" />
            </div>
          </div>

          <div class="form">
            <div class="section-hd">{{ catForm.id ? 'تعديل تصنيف' : 'تصنيف جديد' }}</div>
            <label>اسم التصنيف<input v-model="catForm.name" placeholder="راوتر" /></label>
            <div class="cat-field" v-for="(f, idx) in catForm.fields" :key="idx">
              <div class="cat-field-hd">
                <input v-model="f.name" placeholder="اسم الحقل (مثل: النوع)" />
                <button class="icon-btn" @click="catForm.fields.splice(idx, 1)" title="حذف الحقل" v-html="icon('trash',16)" />
              </div>
              <input v-model="f.options" placeholder="القيم، افصل بينها بفاصلة (TP-Link، Huawei)" />
            </div>
            <button class="btn sm" type="button" @click="catForm.fields.push({ name: '', options: '' })"><span v-html="icon('plus',14)" /> إضافة حقل</button>
            <small v-if="catForm.id" class="muted">تغيير اسم حقل ما بيغيّر القيم المحفوظة للأصناف القديمة. حذف قيمة من القائمة ما بيأثر على الأصناف الموجودة.</small>
          </div>
        </div>
        <footer>
          <button v-if="catForm.id" class="btn" @click="resetCat">إلغاء التعديل</button>
          <button class="btn primary" @click="saveCat" :disabled="saving">{{ saving?'جاري…':(catForm.id?'حفظ التعديل':'إضافة التصنيف') }}</button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fNum } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const loading = ref(true)
const saving  = ref(false)
const rows       = ref([])
const categories = ref([])

const NO_CAT = '__none__'
const q         = ref('')
const filterCat = ref('')

const categoryNames = computed(() => {
  const set = new Set(categories.value.map(c => c.name))
  rows.value.forEach(r => { if (r.category) set.add(r.category) })
  return [...set].sort((a, b) => a.localeCompare(b, 'ar'))
})

const fieldsOf = (catName) => categories.value.find(c => c.name === catName)?.fields || []

// "key: value" pairs of an item's details, in its category's field order.
function detailsOf(i) {
  const a = i.attrs || {}
  const order = fieldsOf(i.category).map(f => f.name)
  const keys = [...order.filter(k => a[k]), ...Object.keys(a).filter(k => !order.includes(k) && a[k])]
  return keys.map(k => `${k}: ${a[k]}`).join(' · ')
}

const groups = computed(() => {
  const s = q.value.trim().toLowerCase()
  const map = new Map()
  for (const i of rows.value) {
    if (filterCat.value === NO_CAT ? i.category : (filterCat.value && i.category !== filterCat.value)) continue
    if (s && !(`${i.name} ${i.category} ${detailsOf(i)}`.toLowerCase().includes(s))) continue
    const k = i.category || ''
    if (!map.has(k)) map.set(k, [])
    map.get(k).push(i)
  }
  return [...map.entries()]
    .sort(([a], [b]) => (a === '' ? 1 : b === '' ? -1 : a.localeCompare(b, 'ar')))
    .map(([name, items]) => ({ name, items }))
})

async function load() {
  loading.value = true
  try {
    const r = await api('/admin/inventory')
    rows.value       = r.rows || []
    categories.value = r.categories || []
  } catch (e) { fail(e) } finally { loading.value = false }
}

// --- Item add / edit ---
const showItem = ref(false)
// `adding[field]` = the admin chose "new value" for a list field and is typing it.
const emptyForm = () => ({ id: null, category: '', attrs: {}, adding: {}, name: '', nameAuto: true, unit: 'قطعة', qty: 0, price: 0, notes: '' })
const form = ref(emptyForm())
const NEW = '__new__'

// Fields of the chosen category, plus any extra detail keys the item already has.
const formFields = computed(() => {
  const defined = fieldsOf(form.value.category).map(f => f.name)
  const extra = Object.keys(form.value.attrs || {}).filter(k => !defined.includes(k))
  return [...defined, ...extra]
})
const optionsOf = (field) => fieldsOf(form.value.category).find(f => f.name === field)?.options || []

// Switching category drops the details that belong to the previous one.
function onCategoryChange() {
  const defined = fieldsOf(form.value.category).map(f => f.name)
  for (const k of Object.keys(form.value.attrs)) if (!defined.includes(k)) delete form.value.attrs[k]
  form.value.adding = {}
}

function pickValue(field, v) {
  if (v === NEW) { form.value.adding[field] = true; form.value.attrs[field] = ''; return }
  form.value.adding[field] = false
  form.value.attrs[field] = v
}
const autoName = computed(() =>
  [form.value.category, ...formFields.value.map(f => (form.value.attrs[f] || '').trim())].filter(Boolean).join(' · '))

// Keep the name in sync with category/details until the admin types their own.
watch(autoName, v => { if (form.value.nameAuto) form.value.name = v })

function openAdd() {
  form.value = emptyForm()
  showItem.value = true
}
function openEdit(i) {
  const attrs = { ...(i.attrs || {}) }
  form.value = { id: i.id, category: i.category || '', attrs, adding: {}, name: i.name, nameAuto: false,
                 unit: i.unit || 'قطعة', qty: 0, price: Number(i.price) || 0, notes: i.notes || '' }
  // The name counts as auto-generated when it matches what the details would produce.
  const order = fieldsOf(i.category).map(f => f.name)
  const gen = [i.category, ...[...order, ...Object.keys(attrs).filter(k => !order.includes(k))].map(k => attrs[k])].filter(Boolean).join(' · ')
  form.value.nameAuto = !!gen && gen === i.name
  showItem.value = true
}

async function saveItem() {
  const f = form.value
  const name = f.name.trim() || autoName.value
  if (!name) return fail({ message: 'أدخل اسم الصنف أو اختر تصنيفاً وعبّي تفاصيله' })
  const attrs = {}
  for (const k of formFields.value) { const v = (f.attrs[k] || '').trim(); if (v) attrs[k] = v }
  const data = { name, category: f.category, attrs, unit: f.unit, price: f.price || 0, notes: f.notes }
  saving.value = true
  try {
    if (f.id) {
      await api(`/admin/inventory/${f.id}`, { method: 'PUT', data })
    } else {
      await api('/admin/inventory', { method: 'POST', data: { ...data, qty: f.qty || 0 } })
    }
    toast('تم الحفظ')
    showItem.value = false
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

async function del(i) {
  if (!confirm(`حذف الصنف «${i.name}»؟ لو إله سحوبات سابقة بيتوقّف بدل ما ينحذف.`)) return
  try { await api(`/admin/inventory/${i.id}`, { method: 'DELETE' }); toast('تم'); load() } catch (e) { fail(e) }
}

// --- Restock ---
const restock = ref({ show: false, id: null, name: '', qty: 1 })
function openRestock(i) { restock.value = { show: true, id: i.id, name: i.name, qty: 1 } }
async function doRestock() {
  if (!(restock.value.qty >= 1)) return fail({ message: 'أدخل كمية صحيحة' })
  saving.value = true
  try {
    await api(`/admin/inventory/${restock.value.id}/restock`, { method: 'POST', data: { qty: restock.value.qty } })
    toast('تمت إضافة الكمية')
    restock.value.show = false
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

// --- Categories ---
const showCats = ref(false)
// Field values are edited as one comma-separated text per field.
const catForm  = ref({ id: null, name: '', fields: [] })
const splitList = (s) => s.split(/[,،\n]/).map(x => x.trim()).filter(Boolean)

function resetCat() { catForm.value = { id: null, name: '', fields: [] } }
function closeCats() { showCats.value = false; resetCat() }
function editCat(c) {
  catForm.value = { id: c.id, name: c.name, fields: c.fields.map(f => ({ name: f.name, options: f.options.join('، ') })) }
}

async function saveCat() {
  const name = catForm.value.name.trim()
  if (!name) return fail({ message: 'أدخل اسم التصنيف' })
  const data = {
    name,
    fields: catForm.value.fields
      .map(f => ({ name: f.name.trim(), options: splitList(f.options) }))
      .filter(f => f.name),
  }
  saving.value = true
  try {
    if (catForm.value.id) await api(`/admin/inventory-categories/${catForm.value.id}`, { method: 'PUT', data })
    else                  await api('/admin/inventory-categories', { method: 'POST', data })
    toast('تم الحفظ')
    resetCat()
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

async function delCat(c) {
  if (!confirm(`حذف التصنيف «${c.name}»؟ الأصناف الموجودة بتحتفظ بتفاصيلها.`)) return
  try { await api(`/admin/inventory-categories/${c.id}`, { method: 'DELETE' }); toast('تم'); if (catForm.value.id === c.id) resetCat(); load() } catch (e) { fail(e) }
}

onMounted(load)
</script>

<style scoped>
.inv-group     { margin-bottom: 14px }
.inv-off       { opacity: .55 }
.list-row      { gap: 6px }
.muted         { color: var(--muted); font-weight: 400; font-size: 12px }
.cat-field     { display:flex; flex-direction:column; gap:6px; padding:8px; border:1px solid var(--line); border-radius:8px; margin-bottom:8px }
.cat-field-hd  { display:flex; gap:6px; align-items:center }
.cat-field-hd input { flex:1 }
.filter-bar    { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:12px }
.search-wrap   { position:relative; flex:1 1 0; min-width:160px; display:flex; align-items:center }
.search-icon   { position:absolute; right:9px; color:var(--muted); pointer-events:none; display:flex }
.search-input  { width:100%; border:1px solid var(--line); border-radius:8px; padding:7px 32px 7px 30px; background:var(--surface); color:var(--ink); font-size:13px; outline:none; transition:border-color .15s; box-sizing:border-box }
.search-clear  { position:absolute; left:8px; background:none; border:none; cursor:pointer; color:var(--muted); display:flex; padding:0 }
.filter-select { border:1px solid var(--line); border-radius:8px; padding:7px 10px; background:var(--surface); color:var(--ink); font-size:13px; flex:0 0 auto; width:auto }
@media (max-width:600px) { .search-wrap { flex:1 1 100% } .filter-select { flex:1 1 100% } }
</style>
