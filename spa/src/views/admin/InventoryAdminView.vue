<template>
  <div class="page">
    <div class="page-hd"><h2>المخزون</h2><button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> صنف جديد</button></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">المخزون فارغ</div>
    <div v-else class="list">
      <div v-for="i in rows" :key="i.id" class="list-row">
        <div class="list-info"><b>{{ i.name }}</b><small>وحدة: {{ i.unit }}</small></div>
        <span class="badge" :class="i.qty_in_stock>0?'green':'red'">{{ i.qty_in_stock }}</span>
      </div>
    </div>
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>صنف جديد</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الاسم<input v-model="form.name" required /></label>
            <label>الوحدة<input v-model="form.unit" placeholder="قطعة، متر، لتر…" /></label>
            <label>الكمية الافتراضية<input v-model.number="form.qty" type="number" min="0" /></label>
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
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const saving = ref(false)
const rows = ref([]); const showAdd = ref(false); const form = ref({ name:'', unit:'قطعة', qty:0 })

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/inventory')).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/inventory', { method:'POST', data: form.value }); toast('تمت الإضافة'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
