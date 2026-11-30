<template>
  <div class="page">
    <div class="page-hd">
      <h2>الإعدادات</h2>
    </div>

    <div v-if="loading" class="empty-state">جاري التحميل…</div>

    <template v-else>
      <!-- Tabs -->
      <div class="tabs">
        <button :class="{ on: tab === 'general' }" @click="tab='general'">
          <span v-html="icon('settings', 15)" /> عام
        </button>
        <button :class="{ on: tab === 'cards' }" @click="tab='cards'">
          <span v-html="icon('card', 15)" /> البطاقات
        </button>
        <button :class="{ on: tab === 'sms' }" @click="tab='sms'">
          <span v-html="icon('phone', 15)" /> SMS
        </button>
      </div>

      <!-- General -->
      <div v-if="tab === 'general'" class="set-section">
        <div class="set-group">
          <h3 class="set-group-title">الشبكة</h3>
          <div class="set-row">
            <label class="set-label">اسم الشبكة</label>
            <input v-model="form.network_name" class="set-input" placeholder="Fast Net" />
          </div>
        </div>

        <div class="set-group">
          <h3 class="set-group-title">الدوام والرواتب</h3>
          <div class="set-row">
            <label class="set-label">ساعات الدوام في اليوم</label>
            <div class="set-input-wrap">
              <input v-model.number="form.shift_hours" class="set-input" type="number" min="1" max="24" />
              <span class="set-unit">ساعة</span>
            </div>
          </div>
          <div class="set-row">
            <label class="set-label">معدل الأوفرتايم</label>
            <div class="set-input-wrap">
              <input v-model.number="form.overtime_rate" class="set-input" type="number" min="0" step="0.01" />
              <span class="set-unit">₪ / ساعة</span>
            </div>
          </div>
        </div>

        <div class="set-footer">
          <button class="btn primary" @click="save" :disabled="saving">
            {{ saving ? 'جاري الحفظ…' : 'حفظ' }}
          </button>
        </div>
      </div>

      <!-- Cards -->
      <div v-if="tab === 'cards'" class="set-section">
        <div class="set-group">
          <h3 class="set-group-title">التكاليف والأرباح</h3>
          <div class="set-row">
            <div>
              <label class="set-label">حصة المزود من كل بطاقة</label>
              <p class="set-desc">تُحفظ مع كل دفعة استيراد — تغييرها لا يؤثر على الدفعات السابقة</p>
            </div>
            <div class="set-input-wrap">
              <input v-model.number="form.provider_share_pct" class="set-input" type="number" min="0" max="100" step="0.01" />
              <span class="set-unit">%</span>
            </div>
          </div>
        </div>

        <div class="set-group">
          <h3 class="set-group-title">ورق الصفحات (الافتراضي)</h3>
          <div class="set-row">
            <label class="set-label">عدد البطاقات في الصفحة</label>
            <div class="set-input-wrap">
              <input v-model.number="form.sheet_cards" class="set-input" type="number" min="1" />
              <span class="set-unit">بطاقة</span>
            </div>
          </div>
          <div class="set-row">
            <label class="set-label">سعر بطاقة الصفحة</label>
            <div class="set-input-wrap">
              <input v-model.number="form.sheet_card_price" class="set-input" type="number" min="0" step="0.01" />
              <span class="set-unit">₪</span>
            </div>
          </div>
          <div class="set-row">
            <label class="set-label">سعر الصفحة الكاملة</label>
            <div class="set-input-wrap">
              <input v-model.number="form.sheet_price" class="set-input" type="number" min="0" step="0.01" />
              <span class="set-unit">₪</span>
            </div>
          </div>
        </div>

        <div class="set-footer">
          <button class="btn primary" @click="save" :disabled="saving">
            {{ saving ? 'جاري الحفظ…' : 'حفظ' }}
          </button>
        </div>
      </div>

      <!-- SMS -->
      <div v-if="tab === 'sms'" class="set-section">
        <div class="set-group">
          <h3 class="set-group-title">بيانات الحساب (HotSMS)</h3>
          <div class="set-row">
            <label class="set-label">اسم المستخدم</label>
            <input v-model="form.sms_username" class="set-input" placeholder="username" autocomplete="off" />
          </div>
          <div class="set-row">
            <label class="set-label">كلمة المرور</label>
            <input v-model="form.sms_password" class="set-input" type="password" placeholder="••••••" autocomplete="new-password" />
          </div>
        </div>

        <div class="set-group">
          <h3 class="set-group-title">إعدادات الإرسال</h3>
          <div class="set-row">
            <div>
              <label class="set-label">المُرسِل الافتراضي (Sender ID)</label>
              <p class="set-desc">يظهر للمستلم بدلاً من رقم الهاتف — 11 حرف كحد أقصى</p>
            </div>
            <input v-model="form.sms_sender" class="set-input" placeholder="FASTNET" maxlength="11" style="max-width:160px" />
          </div>
        </div>

        <div class="set-footer">
          <button class="btn primary" @click="save" :disabled="saving">
            {{ saving ? 'جاري الحفظ…' : 'حفظ' }}
          </button>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useSettingsStore } from '../../stores/settings'
import { icon } from '../../composables/icons'
import { toast, fail } from '../../composables/toast'

const { api } = useApi()
const settings = useSettingsStore()
const loading = ref(true)
const saving  = ref(false)
const tab     = ref('general')

const form = ref({
  network_name: '', shift_hours: 8, overtime_rate: 0,
  provider_share_pct: 40,
  sheet_cards: 60, sheet_card_price: 0, sheet_price: 0,
  sms_username: '', sms_password: '', sms_sender: '',
})

async function load() {
  loading.value = true
  try {
    const s = await api('/admin/settings')
    form.value = {
      network_name:       s.network_name        || '',
      shift_hours:        +s.shift_hours         || 8,
      overtime_rate:      +s.overtime_rate       || 0,
      provider_share_pct: +s.provider_share_pct  || 40,
      sheet_cards:        +s.sheet_cards         || 60,
      sheet_card_price:   +s.sheet_card_price    || 0,
      sheet_price:        +s.sheet_price         || 0,
      sms_username:       s.sms_username         || '',
      sms_password:       s.sms_password         || '',
      sms_sender:         s.sms_sender           || '',
    }
  } catch (e) { fail(e) }
  finally { loading.value = false }
}

async function save() {
  saving.value = true
  try {
    await api('/admin/settings', { method: 'PUT', data: form.value })
    settings.networkName = form.value.network_name
    document.title = `${form.value.network_name} · دوام`
    toast('تم حفظ الإعدادات')
  } catch (e) { fail(e) }
  finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.page-hd { display:flex; align-items:center; justify-content:space-between }

/* Tabs */
.tabs { display:flex; gap:4px; margin-bottom:24px; border-bottom:1px solid var(--line); padding-bottom:0 }
.tabs button {
  display:flex; align-items:center; gap:6px;
  padding:8px 18px; background:none; border:none; border-bottom:2px solid transparent;
  cursor:pointer; color:var(--muted); font-size:13px; font-weight:600;
  margin-bottom:-1px; transition:color .15s, border-color .15s;
}
.tabs button.on { color:var(--primary); border-bottom-color:var(--primary) }
.tabs button:hover:not(.on) { color:var(--ink) }

/* Section */
.set-section { max-width:560px; display:flex; flex-direction:column; gap:20px }

/* Group card */
.set-group {
  background:var(--surface); border:1px solid var(--line);
  border-radius:12px; overflow:hidden;
}
.set-group-title {
  font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.04em;
  padding:12px 20px; border-bottom:1px solid var(--line); margin:0;
  background:color-mix(in srgb, var(--line) 30%, transparent);
}

/* Row */
.set-row {
  display:flex; align-items:center; justify-content:space-between;
  gap:16px; padding:14px 20px; border-bottom:1px solid var(--line);
}
.set-row:last-child { border-bottom:none }
.set-label { font-size:13px; font-weight:500; color:var(--ink); flex-shrink:0 }
.set-desc { font-size:11px; color:var(--muted); margin:3px 0 0; line-height:1.4 }

/* Input */
.set-input {
  border:1px solid var(--line); border-radius:8px; padding:7px 10px;
  background:var(--bg, #fff); color:var(--ink); font-size:14px;
  outline:none; transition:border-color .15s; min-width:0; width:100%;
  max-width:200px; box-sizing:border-box; text-align:left; direction:ltr;
}
.set-input:focus { border-color:var(--primary) }
.set-input-wrap { display:flex; align-items:center; gap:6px; flex-shrink:0 }
.set-unit { font-size:12px; color:var(--muted); white-space:nowrap }

/* Footer */
.set-footer { display:flex; justify-content:flex-end }
</style>
