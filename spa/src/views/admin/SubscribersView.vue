<template>
  <div class="page">
    <div class="page-hd">
      <h2>المشتركون</h2>
      <button class="btn primary sm" @click="showAdd=true">
        <span v-html="icon('plus',16)" /> مشترك جديد
      </button>
    </div>

    <div class="search-bar">
      <span v-html="icon('search',18)" />
      <input v-model="q" placeholder="بحث بالاسم أو الجوال…" @input="load" />
    </div>

    <div class="tabs">
      <button :class="{on:tab==='active'}" @click="tab='active';load()">نشطون</button>
      <button :class="{on:tab==='expired'}" @click="tab='expired';load()">منتهون</button>
      <button :class="{on:tab==='all'}" @click="tab='all';load()">الكل</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div v-if="!rows.length" class="empty-state">لا توجد نتائج</div>
      <div v-else class="list">
        <div v-for="s in rows" :key="s.id" class="list-row clickable" @click="$emit('navigate','asub');selected=s.id">
          <div class="list-info">
            <b>{{ s.name }}</b>
            <small>{{ s.phone }} · {{ s.speed }}</small>
          </div>
          <span class="badge" :class="s.active?'green':'red'">{{ s.active?'نشط':'موقوف' }}</span>
        </div>
      </div>
    </template>

    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>مشترك جديد</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>الاسم<input v-model="form.name" required /></label>
            <label>الجوال<input v-model="form.phone" inputmode="tel" /></label>
            <label>الباقة
              <select v-model="form.card_category_id">
                <option value="">— اختر —</option>
                <option v-for="c in cats" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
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
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

defineEmits(['navigate'])
const { api } = useApi()
const loading = ref(true); const saving = ref(false)
const tab = ref('active'); const q = ref(''); const rows = ref([]); const cats = ref([])
const showAdd = ref(false); const selected = ref(null)
const form = ref({ name:'', phone:'', card_category_id:'' })

async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/subscribers', { params: { status: tab.value === 'all' ? undefined : tab.value, q: q.value } })).rows || [] }
  catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/admin/subscribers', { method:'POST', data: form.value }); toast('تم الإضافة'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(async () => {
  try { cats.value = (await api('/admin/card-categories')).rows || [] } catch {}
  load()
})
</script>
