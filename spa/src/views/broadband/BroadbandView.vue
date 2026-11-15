<template>
  <div class="page">
    <div class="page-hd">
      <h2>مشتركو البرودباند</h2>
      <button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> مشترك</button>
    </div>
    <div class="search-bar">
      <span v-html="icon('search',18)" /><input v-model="q" placeholder="بحث…" @input="load" />
    </div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا توجد نتائج</div>
    <div v-else class="list">
      <div v-for="s in rows" :key="s.id" class="list-row">
        <div class="list-info"><b>{{ s.name }}</b><small>{{ s.phone }} · ₪{{ fMoney(s.price) }}/شهر</small></div>
        <span class="badge" :class="s.active?'green':'red'">{{ s.active?'نشط':'موقوف' }}</span>
      </div>
    </div>
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>مشترك برودباند</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الاسم<input v-model="form.name" required /></label>
            <label>الجوال<input v-model="form.phone" inputmode="tel" /></label>
            <label>الرسوم الشهرية (₪)<input v-model.number="form.price" type="number" min="0" /></label>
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
import { fMoney } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const saving = ref(false)
const q = ref(''); const rows = ref([]); const showAdd = ref(false)
const form = ref({ name:'', phone:'', price:0 })

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/broadband', { params: { q: q.value } })).rows || [] }
  catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/broadband', { method:'POST', data: form.value }); toast('تمت الإضافة'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
