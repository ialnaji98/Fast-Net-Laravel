<template>
  <div class="page">
    <div class="page-hd"><h2>الإعدادات</h2></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div class="form" style="max-width:480px">
        <label>اسم الشبكة<input v-model="form.network_name" /></label>
        <label>ساعات الدوام في اليوم<input v-model.number="form.shift_hours" type="number" min="1" max="24" /></label>
        <label>معدل الأوفرتايم (₪/ساعة)<input v-model.number="form.overtime_rate" type="number" min="0" step="0.01" /></label>
        <hr />
        <h3>إعدادات التكاليف والأرباح</h3>
        <label>
          نسبة حصة المزود من كل بطاقة (%)
          <small>تُحفظ مع كل دفعة استيراد تلقائياً — تغييرها لا يؤثر على الدفعات السابقة</small>
          <input v-model.number="form.provider_share_pct" type="number" min="0" max="100" step="0.01" />
        </label>
        <hr />
        <h3>إعدادات ورق الصفحات (افتراضي)</h3>
        <label>بطاقات الصفحة<input v-model.number="form.sheet_cards" type="number" min="1" /></label>
        <label>سعر بطاقة الصفحة (₪)<input v-model.number="form.sheet_card_price" type="number" min="0" step="0.01" /></label>
        <label>سعر الصفحة الكاملة (₪)<input v-model.number="form.sheet_price" type="number" min="0" step="0.01" /></label>
        <hr />
        <h3>إعدادات SMS (HotSMS)</h3>
        <label>اسم المستخدم (HotSMS)<input v-model="form.sms_username" placeholder="username" /></label>
        <label>كلمة المرور (HotSMS)<input v-model="form.sms_password" type="password" placeholder="••••••" /></label>
        <label>المُرسِل الافتراضي (Sender ID)<input v-model="form.sms_sender" placeholder="FASTNET" maxlength="11" /></label>
        <button class="btn primary block" @click="save" :disabled="saving">{{ saving?'جاري الحفظ…':'حفظ الإعدادات' }}</button>
      </div>
    </template>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const settings = useSettingsStore()
const loading = ref(true); const saving = ref(false)
const form = ref({ network_name:'', shift_hours:8, overtime_rate:0, provider_share_pct:40, sheet_cards:60, sheet_card_price:0, sheet_price:0, sms_username:'', sms_password:'', sms_sender:'' })

async function load() {
  loading.value = true
  try {
    const s = await api('/admin/settings')
    form.value = { network_name: s.network_name||'', shift_hours: +s.shift_hours||8, overtime_rate: +s.overtime_rate||0,
      provider_share_pct: +s.provider_share_pct||40,
      sheet_cards: +s.sheet_cards||60, sheet_card_price: +s.sheet_card_price||0, sheet_price: +s.sheet_price||0,
      sms_username: s.sms_username||'', sms_password: s.sms_password||'', sms_sender: s.sms_sender||'' }
  } catch (e) { fail(e) } finally { loading.value = false }
}
async function save() {
  saving.value = true
  try {
    await api('/admin/settings', { method:'PUT', data: form.value })
    settings.networkName = form.value.network_name
    document.title = `${form.value.network_name} · دوام`
    toast('تم حفظ الإعدادات')
  } catch (e) { fail(e) } finally { saving.value = false }
}
onMounted(load)
</script>
