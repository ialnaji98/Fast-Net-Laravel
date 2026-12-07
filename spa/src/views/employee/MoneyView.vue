<template>
  <div class="page">
    <div class="page-hd">
      <h2>الرواتب والمالية</h2>
      <button class="btn primary sm" @click="openAdd">
        <span v-html="icon('plus', 16)" /> طلب جديد
      </button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div class="kpi-grid" style="--cols:1;margin-bottom:16px">
        <div class="kpi-card">
          <div class="kpi-label">سلف شخصية مستحقة</div>
          <div class="kpi-val">{{ fMoney(data.advances || 0) }}</div>
        </div>
      </div>

      <h3 style="margin:16px 0 8px">طلباتي المالية</h3>
      <div v-if="!requests.length" class="empty-state" style="min-height:80px">لا توجد طلبات</div>
      <div v-else class="req-list">
        <div v-for="r in requests" :key="r.id" class="req-card">
          <div class="req-top">
            <div>
              <div class="req-reason">{{ r.reason }}</div>
              <div class="req-sub">
                <span class="type-badge" :class="r.type === 'advance' ? 'type-advance' : 'type-expense'">
                  {{ r.type === 'advance' ? 'سلفة شخصية' : 'عهدة شركة' }}
                </span>
                <template v-if="r.type !== 'advance'">
                  <span v-if="r.category"> · {{ r.category }}</span>
                  <span v-if="r.paid_to"> · {{ r.paid_to }}</span>
                </template>
              </div>
            </div>
            <div class="req-right">
              <span class="req-amount">{{ fMoney(r.amount) }}</span>
              <span v-if="r.day" class="req-date">{{ r.day }}</span>
            </div>
          </div>
          <div class="req-foot">
            <span class="badge" :class="r.status==='approved'?'green':r.status==='rejected'?'red':'yellow'">
              {{ r.status==='approved' ? 'مسوّى' : r.status==='rejected' ? 'مرفوض' : 'معلّق' }}
            </span>
            <button v-if="r.status === 'pending'" class="btn sm" @click="openEdit(r)">
              <span v-html="icon('edit', 13)" /> تعديل
            </button>
          </div>
        </div>
      </div>

      <h3 style="margin:20px 0 8px">الرواتب</h3>
      <div v-if="!salaries.length" class="empty-state" style="min-height:80px">لا توجد رواتب</div>
      <div v-else class="list">
        <div v-for="s in salaries" :key="s.id" class="list-row">
          <div class="list-info"><b>{{ fPeriod(s.month) }}</b><small>{{ s.note }}</small></div>
          <span>{{ fMoney(s.net) }}</span>
        </div>
      </div>
    </template>

    <!-- Add request modal -->
    <Teleport to="body">
      <div v-if="showAdd" class="modal-wrap in" @click.self="showAdd=false">
        <div class="modal">
          <header>
            <h3>{{ editId ? 'تعديل الطلب' : 'طلب جديد' }}</h3>
            <button class="icon-btn" @click="showAdd=false" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body">
            <div class="form">
              <!-- Type selector -->
              <div class="type-seg">
                <button type="button" :class="['type-opt', form.type === 'advance' && 'active']"
                  @click="form.type = 'advance'">
                  سلفة شخصية
                </button>
                <button type="button" :class="['type-opt', form.type === 'expense' && 'active']"
                  @click="form.type = 'expense'">
                  عهدة شركة
                </button>
              </div>
              <p v-if="form.type === 'advance'" class="type-hint">
                تُخصم من راتبك عند الصرف
              </p>
              <label>الوصف <span class="req-star">*</span>
                <input v-model="form.reason"
                  :placeholder="form.type === 'advance' ? 'سبب السلفة' : 'وصف العهدة أو سببها'" />
              </label>
              <div class="cols">
                <label>المبلغ (₪) <span class="req-star">*</span>
                  <input v-model.number="form.amount" type="number" min="1" />
                </label>
                <label>التاريخ <span class="req-star">*</span>
                  <input v-model="form.day" type="date" />
                </label>
              </div>
              <template v-if="form.type === 'expense'">
                <div class="cols">
                  <label>الفئة
                    <select v-model="form.category">
                      <option v-for="c in CATEGORIES" :key="c" :value="c">{{ c }}</option>
                    </select>
                  </label>
                  <label>الجهة المستفيدة
                    <input v-model="form.paid_to" placeholder="المورد أو الجهة" />
                  </label>
                </div>
              </template>
            </div>
          </div>
          <footer>
            <button class="btn" @click="showAdd=false">إلغاء</button>
            <button class="btn primary" @click="add"
              :disabled="saving || !form.reason || !form.amount || !form.day">
              {{ saving ? 'جاري…' : editId ? 'حفظ التعديل' : 'إرسال الطلب' }}
            </button>
          </footer>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney, fPeriod } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const loading  = ref(true)
const saving   = ref(false)
const data     = ref({})
const requests = ref([])
const salaries = ref([])
const showAdd  = ref(false)
const editId   = ref(null)

const CATEGORIES = ['مواصلات', 'مشتريات', 'خدمات', 'إيجار', 'رواتب', 'أدوات مكتبية', 'صيانة', 'أخرى']

const emptyForm = () => ({
  type: 'advance', reason: '', amount: '', day: new Date().toISOString().slice(0, 10),
  category: 'أخرى', paid_to: '',
})
const form = ref(emptyForm())

function openAdd() {
  editId.value  = null
  form.value    = emptyForm()
  showAdd.value = true
}

function openEdit(r) {
  editId.value = r.id
  form.value = {
    type:     r.type     || 'expense',
    reason:   r.reason   || '',
    amount:   r.amount   || '',
    day:      r.day      || new Date().toISOString().slice(0, 10),
    category: r.category || 'أخرى',
    paid_to:  r.paid_to  || '',
  }
  showAdd.value = true
}

async function load() {
  loading.value = true
  try {
    const r = await api('/me/money')
    data.value = r; requests.value = r.requests || []; salaries.value = r.salaries || []
  } catch (e) { fail(e) } finally { loading.value = false }
}

async function add() {
  if (!form.value.reason || !form.value.amount || !form.value.day) return
  saving.value = true
  try {
    if (editId.value) {
      await api(`/money/${editId.value}`, { method: 'PUT', data: form.value })
      toast('تم التعديل')
    } else {
      await api('/money', { method: 'POST', data: form.value })
      toast('تم إرسال الطلب')
    }
    showAdd.value = false
    editId.value  = null
    load()
  } catch (e) { fail(e) } finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.req-list { display: flex; flex-direction: column; gap: 8px; }
.req-card {
  background: var(--surface); border: 1px solid var(--line); border-radius: 10px;
  padding: 12px 14px; display: flex; flex-direction: column; gap: 6px;
}
.req-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
.req-reason { font-size: 14px; font-weight: 600; color: var(--ink); }
.req-sub { font-size: 12px; color: var(--muted); margin-top: 2px; }
.req-right { display: flex; flex-direction: column; align-items: flex-end; gap: 2px; flex-shrink: 0; }
.req-amount { font-size: 16px; font-weight: 700; color: var(--primary); }
.req-date { font-size: 11px; color: var(--muted); }
.req-foot { display: flex; align-items: center; justify-content: space-between; padding-top: 6px; border-top: 1px solid var(--line); }

.req-star { color: var(--danger, #dc2626); }

/* Type segmented control */
.type-seg { display: flex; border: 1px solid var(--line); border-radius: 8px; overflow: hidden; }
.type-opt {
  flex: 1; padding: 8px 0; font-size: 13px; font-weight: 600;
  background: none; border: none; cursor: pointer; color: var(--muted); transition: all .15s;
}
.type-opt.active { background: var(--primary); color: #fff; }
.type-opt:not(.active):hover { background: var(--surface-2, var(--line)); }
.type-hint { font-size: 12px; color: var(--muted); margin: -4px 0 0; text-align: center; }

/* Type badge on cards */
.type-badge { display: inline-block; font-size: 11px; font-weight: 600; padding: 1px 7px; border-radius: 20px; }
.type-advance { background: color-mix(in srgb, var(--primary) 12%, transparent); color: var(--primary); }
.type-expense { background: color-mix(in srgb, var(--muted) 12%, transparent); color: var(--muted); }
.form { display: flex; flex-direction: column; gap: 12px; }
.form label { display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 600; color: var(--muted); }
.form input, .form select {
  border: 1px solid var(--line); border-radius: 8px; padding: 8px 10px;
  background: var(--bg, #fff); color: var(--ink); font-size: 14px;
  outline: none; transition: border-color .15s; font-family: inherit;
}
.form input:focus, .form select:focus { border-color: var(--primary); }
</style>
