<template>
  <div class="page">
    <div class="page-hd"><h2>حسابات الحوالات</h2><button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> حساب جديد</button></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else class="list">
      <div v-for="a in rows" :key="a.id" class="list-row">
        <div class="list-info"><b>{{ a.name }}</b><small>{{ a.account_number || a.type }}</small></div>
        <span class="badge" :class="a.active?'green':'red'">{{ a.active?'نشط':'موقوف' }}</span>
      </div>
    </div>
    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>حساب جديد</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الاسم<input v-model="form.name" required /></label>
            <label>رقم الحساب<input v-model="form.account_number" inputmode="tel" /></label>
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
const rows = ref([]); const showAdd = ref(false); const form = ref({ name:'', account_number:'' })

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/pay-accounts')).rows || [] } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/pay-accounts', { method:'POST', data: form.value }); toast('تمت الإضافة'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
