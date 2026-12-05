<template>
  <div class="page">
    <div class="page-hd"><h2>أنواع البطاقات</h2><button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> نوع جديد</button></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else class="list">
      <div v-for="c in rows" :key="c.id" class="list-row">
        <div class="list-info">
          <b>{{ c.name }}</b>
          <small>
            سعر {{ fMoney(c.price) }}
            <span v-if="c.speed"> · {{ c.speed }}</span>
            <span v-if="c.store_enabled" class="pill ok" style="margin-inline-start:6px">متجر {{ fMoney(c.store_price) }}</span>
          </small>
        </div>
        <button class="icon-btn" @click="startEdit(c)" v-html="icon('edit',18)" />
      </div>
    </div>
    <div v-if="showAdd||editing" class="modal-wrap in" @click.self="cancel">
      <div class="modal">
        <header><h3>{{ editing?'تعديل':'نوع جديد' }}</h3><button class="icon-btn" @click="cancel" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الاسم<input v-model="form.name" required /></label>
            <label>سعر البيع للمستخدم (₪)<input v-model.number="form.price" type="number" min="0" step="0.01" /></label>
            <label>السرعة<input v-model="form.speed" placeholder="مثال: 1MB أو 512K" dir="ltr" /></label>
            <div class="span2" style="border-top:1px solid var(--line);padding-top:14px;margin-top:4px">
              <b style="font-size:13px;color:var(--muted)">إعدادات المتجر العام</b>
            </div>
            <label class="span2" style="display:flex;align-items:center;gap:8px;cursor:pointer">
              <input type="checkbox" v-model="form.store_enabled" style="width:auto" />
              عرض هذا النوع في المتجر العام
            </label>
            <label>سعر البيع في المتجر (₪)<input v-model.number="form.store_price" type="number" min="0" step="0.01" placeholder="اتركه فارغاً لإخفائه" /></label>
            <div class="span2" style="border-top:1px solid var(--line);padding-top:14px;margin-top:4px">
              <b style="font-size:13px;color:var(--muted)">إعدادات متجر PalPay</b>
            </div>
            <label class="span2" style="display:flex;align-items:center;gap:8px;cursor:pointer">
              <input type="checkbox" v-model="form.palpay_enabled" style="width:auto" />
              عرض هذا النوع في متجر PalPay
            </label>
          </div>
        </div>
        <footer><button class="btn primary" @click="save" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button></footer>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const saving = ref(false)
const rows = ref([]); const showAdd = ref(false); const editing = ref(null)
const emptyForm = () => ({ name:'', price:0, speed:'', store_enabled:false, store_price:null, palpay_enabled:true })
const form = ref(emptyForm())

function startEdit(c) {
  editing.value = c
  form.value = { name: c.name, price: c.price, speed: c.speed ?? '',
    store_enabled: !!c.store_enabled, store_price: c.store_price ?? null,
    palpay_enabled: c.palpay_enabled !== 0 }
}
function cancel() { showAdd.value=false; editing.value=null; form.value=emptyForm() }

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/card-categories')).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function save() {
  saving.value = true
  try {
    if (editing.value) await api(`/admin/card-categories/${editing.value.id}`, { method:'PUT', data: form.value })
    else await api('/admin/card-categories', { method:'POST', data: form.value })
    toast('تم الحفظ'); cancel(); load()
  } catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
