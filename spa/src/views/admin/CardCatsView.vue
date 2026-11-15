<template>
  <div class="page">
    <div class="page-hd"><h2>أنواع البطاقات</h2><button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> نوع جديد</button></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else class="list">
      <div v-for="c in rows" :key="c.id" class="list-row">
        <div class="list-info"><b>{{ c.name }}</b><small>سعر ₪{{ fMoney(c.price) }} · ورقة {{ c.sheet_size ?? 60 }} بطاقة</small></div>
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
            <label>بطاقات الورقة الواحدة<input v-model.number="form.sheet_size" type="number" min="1" /></label>
            <label>الخصم (%)<input v-model.number="form.discount" type="number" min="0" max="100" step="0.01" /></label>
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
const form = ref({ name:'', price:0, sheet_size:60, discount:0 })

function startEdit(c) { editing.value = c; form.value = { name: c.name, price: c.price, sheet_size: c.sheet_size??60, discount: c.discount } }
function cancel() { showAdd.value=false; editing.value=null; form.value={name:'',price:0,sheet_size:60,discount:0} }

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
