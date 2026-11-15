<template>
  <div class="page">
    <div class="page-hd"><h2>مشتريات البطاقات</h2><button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> شراء</button></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد مشتريات</div>
    <div v-else class="list">
      <div v-for="r in rows" :key="r.id" class="list-row">
        <div class="list-info"><b>{{ r.category_name }} × {{ r.qty }}</b><small>{{ fDay(r.day) }}</small></div>
        <span>₪{{ fMoney(r.total) }}</span>
      </div>
    </div>
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>شراء بطاقات</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>النوع<select v-model="form.category_id"><option value="">— اختر —</option><option v-for="c in cats" :key="c.id" :value="c.id">{{ c.name }}</option></select></label>
            <label>الكمية<input v-model.number="form.qty" type="number" min="1" /></label>
            <label>سعر التكلفة للقطعة (₪)<input v-model.number="form.unit_price" type="number" min="0" step="0.01" /></label>
            <label>التاريخ<input v-model="form.day" type="date" /></label>
          </div>
        </div>
        <footer><button class="btn primary" @click="add" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button></footer>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney, fDay } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const loading = ref(true); const saving = ref(false)
const rows = ref([]); const cats = ref([]); const showAdd = ref(false)
const form = ref({ category_id:'', qty:1, unit_price:0, day: new Date().toISOString().slice(0,10) })

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/card-purchases')).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/card-purchases', { method:'POST', data: form.value }); toast('تم'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(async () => {
  try { cats.value = (await api('/admin/card-categories')).rows || [] } catch {}
  load()
})
</script>
