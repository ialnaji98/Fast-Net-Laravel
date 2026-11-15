<template>
  <div class="page">
    <div class="page-hd"><h2>حسابي</h2></div>
    <div v-if="loading" class="empty-state">جاري التحميل…</div>
    <template v-else>
      <div class="form" style="max-width:420px">
        <label>الاسم<input v-model="form.name" /></label>
        <label>رقم الجوال<input v-model="form.phone" inputmode="tel" /></label>
        <label>كلمة السر الجديدة (اتركها فارغة إن لم تريد تغييرها)<input v-model="form.password" type="password" autocomplete="new-password" /></label>
        <button class="btn primary block" @click="save" :disabled="saving">{{ saving?'جاري الحفظ…':'حفظ التغييرات' }}</button>
      </div>
      <hr style="margin:24px 0" />
      <button class="btn danger" @click="logout">تسجيل الخروج</button>
    </template>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useAuthStore } from '../../stores/auth'
import { toast, fail } from '../../composables/toast'
import { useRouter } from 'vue-router'

const { api } = useApi(); const auth = useAuthStore(); const router = useRouter()
const loading = ref(true); const saving = ref(false)
const form = ref({ name:'', phone:'', password:'' })

async function load() {
  loading.value = true
  try {
    const u = await api('/auth/me')
    form.value = { name: u.name, phone: u.phone, password: '' }
  } catch (e) { fail(e) } finally { loading.value = false }
}
async function save() {
  saving.value = true
  const payload = { name: form.value.name, phone: form.value.phone }
  if (form.value.password) payload.password = form.value.password
  try { await api('/me/profile', { method:'PUT', data: payload }); toast('تم الحفظ') }
  catch (e) { fail(e) } finally { saving.value = false }
}
async function logout() {
  await auth.logout()
  router.push('/login')
}
onMounted(load)
</script>
