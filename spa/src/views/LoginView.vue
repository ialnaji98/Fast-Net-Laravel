<template>
  <main class="auth">
    <div class="auth-card">
      <div class="auth-top">
        <button class="icon-btn" @click="theme.toggle()" v-html="themeIcon" />
      </div>
      <div class="auth-brand">
        <svg width="48" height="48" viewBox="0 0 48 48" style="color:var(--primary)">
          <circle cx="24" cy="24" r="22" fill="var(--primary-soft)" stroke="var(--primary)" stroke-width="2"/>
          <text x="24" y="31" text-anchor="middle" font-size="22" font-weight="700" fill="var(--primary)">ف</text>
        </svg>
        <small>{{ settings.networkName }} · نظام الدوام</small>
      </div>
      <h1>تسجيل الدخول</h1>
      <p v-if="sessionExpired" class="session-notice">انتهت صلاحية الجلسة، يرجى إعادة تسجيل الدخول.</p>
      <p v-else class="muted">ادخل برقم جوالك أو بريدك الإلكتروني وكلمة السر.</p>
      <form class="form" @submit.prevent="submit">
        <label>رقم الجوال أو البريد الإلكتروني<input v-model="identifier" autocomplete="username" required placeholder="059xxxxxxx أو name@example.com" /></label>
        <label>كلمة السر<input v-model="password" type="password" autocomplete="current-password" required /></label>
        <p v-if="error" class="form-err">{{ error }}</p>
        <button class="btn primary block lg" type="submit" :disabled="loading">
          <span v-html="icon('login', 20)" />
          {{ loading ? 'جاري…' : 'دخول' }}
        </button>
      </form>
      <div style="text-align:center;margin-top:18px">
        <router-link to="/store" style="font-size:13.5px;color:var(--primary);font-weight:600">🛒 متجر البطاقات العام</router-link>
      </div>
    </div>
  </main>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useSettingsStore } from '../stores/settings'
import { useThemeStore } from '../stores/theme'
import { icon } from '../composables/icons'

const router = useRouter()
const auth = useAuthStore()
const settings = useSettingsStore()
const theme = useThemeStore()

const identifier = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)
const themeIcon = computed(() => icon(theme.mode === 'dark' ? 'sun' : 'moon', 20))

const sessionExpired = ref(sessionStorage.getItem('sessionExpired') === '1')
if (sessionExpired.value) sessionStorage.removeItem('sessionExpired')

async function submit() {
  error.value = ''
  loading.value = true
  try {
    await auth.login(identifier.value, password.value)
    router.push('/')
  } catch (e) {
    error.value = e.response?.data?.message ?? 'بيانات الدخول غير صحيحة'
  } finally {
    loading.value = false
  }
}
</script>
