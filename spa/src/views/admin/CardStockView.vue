<template>
  <div class="page">
    <div class="page-hd"><h2>مخزون البطاقات</h2><button class="btn sm" @click="load" v-html="icon('refresh',16)" /></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <div v-else-if="!rows.length" class="empty-state">لا يوجد مخزون</div>
    <div v-else class="list">
      <div v-for="r in rows" :key="r.id" class="list-row">
        <div class="list-info"><b>{{ r.category_name }}</b><small>سعر البيع ₪{{ fMoney(r.price) }}</small></div>
        <span class="badge" :class="r.qty>0?'green':'red'">{{ r.qty }} قطعة</span>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney } from '../../composables/format'
import { fail } from '../../composables/toast'

const { api } = useApi(); const loading = ref(true); const rows = ref([])
async function load() {
  loading.value = true
  try { rows.value = (await api('/admin/card-stock')).stock || [] } catch (e) { fail(e) } finally { loading.value = false }
}
onMounted(load)
</script>
