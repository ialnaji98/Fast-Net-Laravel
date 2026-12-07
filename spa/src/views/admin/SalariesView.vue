<template>
  <div class="page">
    <div class="page-hd">
      <h2>الرواتب</h2>
      <div class="page-hd-actions">
        <button class="btn sm" @click="shiftPeriod(-1)" v-html="icon('arrow-right',16)" />
        <span class="date-label">{{ fPeriod(month) }}</span>
        <button class="btn sm" @click="shiftPeriod(1)" v-html="icon('arrow-left',16)" />
        <button class="btn sm" @click="load" v-html="icon('refresh',16)" />
      </div>
    </div>

    <!-- Pay cycle: weekly employees (default) or monthly employees -->
    <div class="period-tabs">
      <button v-for="(label, key) in PAY_PERIOD" :key="key" class="btn sm" :class="{ primary: period === key }" @click="setPeriod(key)">{{ label }}</button>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <!-- KPIs -->
      <div class="kpi-grid" style="--cols:3">
        <div class="kpi-card">
          <div class="kpi-label">إجمالي الرواتب</div>
          <div class="kpi-val">{{ fMoney(totalNet) }}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">تم الصرف</div>
          <div class="kpi-val">{{ paidCount }} / {{ emps.length }}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">المتبقي</div>
          <div class="kpi-val">{{ emps.length - paidCount }} موظف</div>
        </div>
      </div>

      <!-- Employee list -->
      <div class="list" style="margin-top:16px">
        <div v-for="emp in emps" :key="emp.id" class="list-row" style="align-items:center">
          <div class="list-info">
            <b>{{ emp.name }}</b>
            <small>{{ emp.job_title || '—' }} · قاعدة {{ fMoney(emp.base_salary) }} / {{ period === 'monthly' ? 'شهر' : 'أسبوع' }}</small>
          </div>
          <template v-if="paidMap[emp.id]">
            <div style="text-align:left">
              <div class="badge green">{{ fMoney(paidMap[emp.id].net) }}</div>
              <small style="color:var(--muted);display:block;font-size:11px">
                {{ fDate(paidMap[emp.id].paid_at) }} · {{ accountLabel(paidMap[emp.id]) }}
                <template v-if="paidMap[emp.id].transfer_ref"> · {{ paidMap[emp.id].transfer_ref }}</template>
                <template v-if="paidMap[emp.id].transfer_account"> · {{ paidMap[emp.id].transfer_account }}</template>
                <template v-if="paidMap[emp.id].transfer_note"> · {{ paidMap[emp.id].transfer_note }}</template>
              </small>
            </div>
            <button class="btn danger sm" @click="del(paidMap[emp.id])" v-html="icon('trash',14)" />
          </template>
          <button v-else class="btn primary sm" @click="openPay(emp)">صرف الراتب</button>
        </div>
      </div>
      <div v-if="!emps.length" class="empty-state">لا يوجد موظفون برواتب {{ PAY_PERIOD[period] }}</div>
    </template>

    <!-- Pay modal -->
    <div v-if="showModal" class="modal-wrap in" @click.self="showModal=false">
      <div class="modal" style="max-width:420px">
        <header>
          <h3>صرف راتب {{ PAY_PERIOD[period] }} — {{ form.name }}</h3>
          <button class="icon-btn" @click="showModal=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div v-if="suggesting" style="text-align:center;padding:20px;color:var(--muted)">جاري الحساب…</div>
          <template v-else>
            <div class="form">
              <label>الراتب الأساسي (₪)
                <input v-model.number="form.base" type="number" min="0" @input="calcNet" />
              </label>
              <div class="cols">
                <label>ساعات الإضافي
                  <input v-model.number="form.overtime_hours" type="number" min="0" step="0.5" @input="calcNet" />
                </label>
                <label>قيمة الإضافي (₪)
                  <input v-model.number="form.overtime_pay" type="number" min="0" @input="calcNet" readonly style="background:var(--bg-soft)" />
                </label>
              </div>
              <label>مكافأة (₪)
                <input v-model.number="form.bonus" type="number" min="0" @input="calcNet" />
              </label>
              <label>خصومات (₪)
                <input v-model.number="form.deductions" type="number" min="0" @input="calcNet" />
              </label>

              <!-- Advances -->
              <div v-if="advances.length" class="advances-block">
                <div class="advances-hd">سلف مستحقة ({{ fMoney(advancesTotal) }})</div>
                <label v-for="adv in advances" :key="adv.id" class="adv-row">
                  <input type="checkbox" v-model="selectedAdvIds" :value="adv.id" @change="calcNet" />
                  {{ adv.reason }} — {{ fMoney(adv.amount) }}
                </label>
              </div>

              <div class="net-row">
                <span>الصافي</span>
                <strong style="font-size:18px;color:var(--primary)">{{ fMoney(form.net) }}</strong>
              </div>
              <label>طريقة الصرف
                <select v-model="form.pay_account_id">
                  <option value="">نقداً</option>
                  <option v-for="a in accounts" :key="a.id" :value="a.id">
                    {{ a.name }} — {{ a.bank || TYPE_LABELS[a.type] || a.type }}
                  </option>
                </select>
              </label>
              <template v-if="form.pay_account_id">
                <div class="cols">
                  <label>الرقم المرجعي
                    <input v-model="form.transfer_ref" placeholder="رقم الحوالة أو المرجع" />
                  </label>
                  <label>الحساب المحوّل له
                    <input v-model="form.transfer_account" placeholder="رقم الحساب أو IBAN" />
                  </label>
                </div>
                <label>الإشعار <span style="font-weight:400;color:var(--muted)">(اختياري)</span>
                  <input v-model="form.transfer_note" placeholder="ملاحظة أو رقم الإشعار" />
                </label>
              </template>
              <label>ملاحظة<input v-model="form.note" /></label>
            </div>
          </template>
        </div>
        <footer v-if="!suggesting">
          <button class="btn primary" @click="pay" :disabled="saving">{{ saving?'جاري…':'تأكيد الصرف' }}</button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { fMoney, fDate, fPeriod, PAY_PERIOD, shiftWeek, weekOf } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const settings = useSettingsStore()

const loading   = ref(true)
const saving    = ref(false)
const suggesting = ref(false)
const showModal  = ref(false)

const todayStr = settings.today || new Date().toISOString().slice(0,10)
// Weekly employees (default) are paid per week, monthly ones per month.
// `month` is the period key: week start date (weekly) or YYYY-MM (monthly).
const period  = ref('weekly')
const month   = ref(weekOf(todayStr))
const allEmps = ref([])
const emps    = computed(() => allEmps.value.filter(e => (e.pay_period || 'weekly') === period.value))
const paid    = ref([])
const accounts = ref([])
const advances     = ref([])
const advancesTotal = ref(0)
const selectedAdvIds = ref([])
const overtimeRate = ref(12)

const TYPE_LABELS = { jawwal: 'جوال باي', palpay: 'بال باي', bank: 'بنكي' }

const form = ref({ user_id:0, name:'', base:0, overtime_hours:0, overtime_pay:0, bonus:0, deductions:0, net:0, pay_account_id:'', transfer_ref:'', transfer_account:'', transfer_note:'', note:'' })

const paidMap   = computed(() => Object.fromEntries(paid.value.map(s => [s.user_id, s])))
// Only count payments of the employees listed for the selected pay cycle.
const listedPaid = computed(() => emps.value.filter(e => paidMap.value[e.id]).map(e => paidMap.value[e.id]))
const paidCount = computed(() => listedPaid.value.length)
const totalNet  = computed(() => listedPaid.value.reduce((s,r) => s + parseFloat(r.net), 0))

function shiftPeriod(d) {
  if (period.value === 'weekly') {
    month.value = shiftWeek(month.value, d)
  } else {
    const [y, m] = month.value.split('-').map(Number)
    month.value = new Date(Date.UTC(y, m - 1 + d, 1)).toISOString().slice(0,7)
  }
  load()
}

function setPeriod(p) {
  if (period.value === p) return
  period.value = p
  month.value  = p === 'weekly' ? weekOf(todayStr) : todayStr.slice(0,7)
  load()
}

async function load() {
  loading.value = true
  try {
    const [e, s, a] = await Promise.all([
      api('/admin/employees'),
      api('/admin/salaries', { params: { period: period.value, month: month.value } }),
      accounts.value.length ? Promise.resolve({ rows: accounts.value }) : api('/admin/pay-accounts'),
    ])
    allEmps.value  = e.rows || []
    paid.value     = s.rows || []
    accounts.value = a.rows || accounts.value
  } catch(e) { fail(e) } finally { loading.value = false }
}

async function openPay(emp) {
  form.value = { user_id: emp.id, name: emp.name, base: emp.base_salary || 0, overtime_hours: 0, overtime_pay: 0, bonus: 0, deductions: 0, net: emp.base_salary || 0, pay_account_id: '', transfer_ref: '', transfer_account: '', transfer_note: '', note: '' }
  advances.value = []
  advancesTotal.value = 0
  selectedAdvIds.value = []
  showModal.value = true
  suggesting.value = true
  try {
    const s = await api('/admin/salaries/suggest', { params: { user_id: emp.id, period: period.value, month: month.value } })
    form.value.base           = s.base
    form.value.overtime_hours = s.overtime_hours
    overtimeRate.value        = s.overtime_rate
    form.value.overtime_pay   = s.overtime_pay
    form.value.pay_account_id = ''
    advances.value      = s.advances || []
    advancesTotal.value = s.advances_total || 0
    selectedAdvIds.value = advances.value.map(a => a.id)
    calcNet()
  } catch(e) { fail(e) } finally { suggesting.value = false }
}

function accountLabel(row) {
  if (!row.pay_account_id) return 'نقداً'
  const acc = accounts.value.find(a => a.id === row.pay_account_id)
  return acc ? (acc.name + (acc.bank ? ' — ' + acc.bank : '')) : 'حوالة'
}

function calcNet() {
  const advSel = advances.value.filter(a => selectedAdvIds.value.includes(a.id)).reduce((s,a)=>s+parseFloat(a.amount),0)
  form.value.overtime_pay = parseFloat((form.value.overtime_hours * overtimeRate.value).toFixed(2))
  form.value.net = parseFloat((
    form.value.base + form.value.overtime_pay + form.value.bonus - form.value.deductions - advSel
  ).toFixed(2))
}

async function pay() {
  saving.value = true
  try {
    await api('/admin/salaries', { method:'POST', data: {
      user_id:        form.value.user_id,
      period:         period.value,
      month:          month.value,
      base:           form.value.base,
      overtime_hours: form.value.overtime_hours,
      overtime_pay:   form.value.overtime_pay,
      bonus:          form.value.bonus,
      deductions:     form.value.deductions + advances.value.filter(a=>selectedAdvIds.value.includes(a.id)).reduce((s,a)=>s+parseFloat(a.amount),0),
      net:            form.value.net,
      pay_account_id: form.value.pay_account_id || null,
      transfer_ref:     form.value.pay_account_id ? (form.value.transfer_ref     || null) : null,
      transfer_account: form.value.pay_account_id ? (form.value.transfer_account || null) : null,
      transfer_note:    form.value.pay_account_id ? (form.value.transfer_note    || null) : null,
      note:           form.value.note,
      advance_ids:    selectedAdvIds.value,
    }})
    toast('تم صرف الراتب')
    showModal.value = false
    load()
  } catch(e) { fail(e) } finally { saving.value = false }
}

async function del(row) {
  if (!confirm(`حذف راتب ${row.name}؟`)) return
  try { await api(`/admin/salaries/${row.id}`, { method:'DELETE' }); load() } catch(e) { fail(e) }
}

onMounted(load)
</script>

<style scoped>
.period-tabs    { display:flex; gap:8px; margin:0 0 12px }
.advances-block { background:var(--bg-soft); border-radius:8px; padding:10px 12px; margin:4px 0 8px }
.advances-hd    { font-size:12px; font-weight:600; color:var(--muted); margin-bottom:6px }
.adv-row        { display:flex; align-items:center; gap:8px; font-size:13px; padding:3px 0; cursor:pointer; color:var(--text) }
.adv-row input  { width:auto; margin:0 }
.net-row        { display:flex; justify-content:space-between; align-items:center; padding:10px 0 6px; border-top:1px solid var(--border) }
</style>
