<template>
  <div class="page">
    <div class="page-hd">
      <h2>الرواتب والعهدة</h2>
      <button class="btn primary sm" @click="showAdd=true"><span v-html="icon('plus',16)" /> طلب عهدة</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div class="kpi-grid" style="--cols:1;margin-bottom:16px">
        <div class="kpi-card"><div class="kpi-label">عهدة معلّقة</div><div class="kpi-val">₪{{ fMoney(data.advances||0) }}</div></div>
      </div>

      <h3 style="margin:16px 0 8px">طلبات العهدة</h3>
      <div v-if="!requests.length" class="empty-state" style="min-height:80px">لا توجد طلبات</div>
      <div v-else class="list">
        <div v-for="r in requests" :key="r.id" class="list-row">
          <div class="list-info"><b>₪{{ fMoney(r.amount) }}</b><small>{{ r.reason }}</small></div>
          <span class="badge" :class="r.status==='approved'?'green':r.status==='rejected'?'red':'amber'">
            {{ r.status==='approved'?'مقبول':r.status==='rejected'?'مرفوض':'معلّق' }}
          </span>
        </div>
      </div>

      <h3 style="margin:16px 0 8px">الرواتب</h3>
      <div v-if="!salaries.length" class="empty-state" style="min-height:80px">لا توجد رواتب</div>
      <div v-else class="list">
        <div v-for="s in salaries" :key="s.id" class="list-row">
          <div class="list-info"><b>{{ s.week }}</b><small>{{ s.note }}</small></div>
          <span>₪{{ fMoney(s.net) }}</span>
        </div>
      </div>
    </template>

    <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
      <div class="modal">
        <header><h3>طلب عهدة</h3><button class="icon-btn" @click="showAdd=false" v-html="icon('close',22)" /></header>
        <div class="modal-body">
          <div class="form">
            <label>المبلغ (₪)<input v-model.number="form.amount" type="number" min="1" /></label>
            <label>السبب<input v-model="form.reason" /></label>
          </div>
        </div>
        <footer><button class="btn primary" @click="add" :disabled="saving">{{ saving?'جاري…':'إرسال' }}</button></footer>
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

const { api } = useApi()
const loading = ref(true); const saving = ref(false)
const data = ref({}); const requests = ref([]); const salaries = ref([])
const showAdd = ref(false); const form = ref({ amount:'', reason:'' })

async function load() {
  loading.value = true
  try {
    const r = await api('/me/money')
    data.value = r; requests.value = r.requests || []; salaries.value = r.salaries || []
  } catch (e) { fail(e) } finally { loading.value = false }
}
async function add() {
  saving.value = true
  try { await api('/money', { method:'POST', data: form.value }); toast('تم الإرسال'); showAdd.value=false; load() }
  catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
