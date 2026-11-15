<template>
  <div class="page">
    <div class="page-hd"><h2>الرسائل SMS</h2></div>
    <p class="muted" style="padding:16px">لإرسال رسائل للمشتركين المنتهين أو المقبلين على الانتهاء.</p>
    <div class="form" style="max-width:480px;padding:0 16px">
      <label>المجموعة
        <select v-model="form.group">
          <option value="expired">منتهو الاشتراك</option>
          <option value="expiring_soon">ينتهي خلال 3 أيام</option>
          <option value="all">الكل</option>
        </select>
      </label>
      <label>نص الرسالة<textarea v-model="form.message" rows="4" /></label>
      <button class="btn primary" @click="send" :disabled="sending">{{ sending?'جاري الإرسال…':'إرسال' }}</button>
    </div>
  </div>
</template>
<script setup>
import { ref } from 'vue'
import { useApi } from '../../composables/useApi'
import { toast, fail } from '../../composables/toast'

const { api } = useApi(); const sending = ref(false)
const form = ref({ group:'expired', message:'' })

async function send() {
  if (!form.value.message) return
  sending.value = true
  try { const r = await api('/sms/send', { method:'POST', data: form.value }); toast(`تم الإرسال إلى ${r.sent} مشترك`) }
  catch (e) { fail(e) } finally { sending.value = false }
}
</script>
