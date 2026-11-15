<template>
  <div class="page">
    <div class="page-hd"><h2>المخزون</h2><button class="btn primary sm" @click="showWithdraw=true"><span v-html="icon('minus',16)" /> سحب</button></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا يوجد أصناف</div>
    <div v-else class="list">
      <div v-for="i in rows" :key="i.id" class="list-row">
        <div class="list-info"><b>{{ i.name }}</b><small>{{ i.unit }}</small></div>
        <span class="badge" :class="i.qty_in_stock>0?'green':'red'">{{ i.qty_in_stock }}</span>
      </div>
    </div>
    <div v-if="showWithdraw" class="modal-wrap in" @click.self="showWithdraw=false">
      <div class="modal">
        <header><h3>سحب من المخزون</h3><button class="icon-btn" @click="showWithdraw=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الصنف<select v-model="form.item_id"><option value="">— اختر —</option><option v-for="i in rows" :key="i.id" :value="i.id">{{ i.name }} ({{ i.qty_in_stock }})</option></select></label>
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
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const saving = ref(false)
const rows = ref([]); const showWithdraw = ref(false); const form = ref({ item_id:'', qty:1, note:'' })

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
