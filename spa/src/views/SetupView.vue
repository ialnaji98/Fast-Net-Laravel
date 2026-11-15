<template>
  <main class="auth">
    <div class="auth-card">
      <div class="auth-top">
        <button class="icon-btn" @click="theme.toggle()" v-html="themeIcon" />
      </div>
      <div class="auth-brand">
        <svg width="48" height="48" viewBox="0 0 48 48">
          <circle cx="24" cy="24" r="22" fill="var(--primary-soft)" stroke="var(--primary)" stroke-width="2"/>
          <text x="24" y="31" text-anchor="middle" font-size="22" font-weight="700" fill="var(--primary)">ف</text>
        </svg>
        <small>نظام الدوام والموظفين</small>
      </div>
      <h1>أهلاً فيك 👋</h1>
      <p class="muted">أول مرة بتفتح النظام. اعمل حساب الإدارة (صاحب الشبكة).</p>
      <form class="form" @submit.prevent="submit">
        <label>اسم الشبكة<input v-model="form.network_name" required /></label>
        <label>اسمك<input v-model="form.name" required /></label>
        <label>رقم جوالك <small>(للدخول)</small><input v-model="form.phone" inputmode="tel" required placeholder="059xxxxxxx" /></label>
        <label>كلمة السر<input v-model="form.password" type="password" minlength="6" required autocomplete="new-password" /></label>
        <p v-if="error" class="form-err">{{ error }}</p>
        <button class="btn primary block lg" type="submit" :disabled="loading">
          {{ loading ? 'جاري…' : 'إنشاء حساب الإدارة' }}
        </button>
      </form>
    </div>
  </main>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useSettingsStore } from '../stores/settings'
import { useThemeStore } from '../stores/theme'
import { useApi } from '../composables/useApi'
import { icon } from '../composables/icons'

const router = useRouter()
const auth = useAuthStore()
const settings = useSettingsStore()
const theme = useThemeStore()
const { api } = useApi()

const form = ref({ network_name: 'فاست نت', name: '', phone: '', password: '' })
const error = ref('')
const loading = ref(false)
const themeIcon = computed(() => icon(theme.mode === 'dark' ? 'sun' : 'moon', 20))

async function submit() {
  error.value = ''
  loading.value = true
  try {
    const data = await api('/setup', { method: 'POST', data: form.value })
    auth.token = data.token
    auth.user = data.user
    localStorage.setItem('token', data.token)
    localStorage.setItem('user', JSON.stringify(data.user))
    settings.networkName = form.value.network_name
    document.title = `${settings.networkName} · دوام`
    router.push('/')
  } catch (e) {
    error.value = e.response?.data?.message ?? 'صار خطأ، جرّب كمان مرة.'
  } finally {
    loading.value = false
  }
}
</script>
