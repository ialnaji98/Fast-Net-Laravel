<template>
  <div class="page">
    <div class="page-hd">
      <h2>الموزعون</h2>
      <button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> موزع جديد</button>
    </div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا يوجد موزعون</div>
    <div v-else class="list">
      <div v-for="d in rows" :key="d.id" class="list-row clickable" @click="router.push({name:'dist'})">
        <div class="list-info">
          <b>{{ d.name }}</b>
          <small>{{ d.phone }}{{ d.sheet_price > 0 ? ` · ورقة ₪${fMoney(d.sheet_price)}` : '' }}</small>
        </div>
        <span :class="d.remaining<=0?'badge green':'badge amber'">₪{{ fMoney(d.remaining) }}</span>
      </div>
    </div>
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>موزع جديد</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الاسم<input v-model="form.name" required /></label>
            <label>الجوال<input v-model="form.phone" inputmode="tel" /></label>
            <label>
              سعر الورقة الافتراضي (₪)
              <small>يُملأ تلقائياً عند اختيار هذا الموزع في البيع</small>
              <input v-model.number="form.sheet_price" type="number" min="0" step="0.01" />
            </label>
          </div>
        </div>
        <footer><button class="btn primary" @click="add" :disabled="saving">{{ saving?'جاري…':'حفظ' }}</button></footer>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const router = useRouter()
const { api } = useApi()
const loading = ref(true); const saving = ref(false)
const rows = ref([]); const showAdd = ref(false)
const form = ref({ name:'', phone:'', sheet_price:0 })

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/distributors')).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/distributors', { method:'POST', data: form.value }); toast('تمت الإضافة'); showAdd.value=false; form.value={name:'',phone:'',sheet_price:0}; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
