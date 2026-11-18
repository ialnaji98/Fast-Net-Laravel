<template>
  <router-view />
</template>

<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from './stores/auth'
import { useSettingsStore } from './stores/settings'
import { useThemeStore } from './stores/theme'
import { useApi } from './composables/useApi'

const router = useRouter()
const auth = useAuthStore()
const settings = useSettingsStore()
const theme = useThemeStore()
const { api } = useApi()

theme.set(theme.mode)

onMounted(async () => {
  try {
    const st = await api('/state')
    settings.today = st.today
    settings.setFromState(st.settings)
    document.title = `${settings.networkName} · دوام`
    if (st.setup_needed) { router.push('/setup'); return }
    if (!st.user) {
      const hadToken = !!auth.token
      auth.clearSession()
      if (hadToken) sessionStorage.setItem('sessionExpired', '1')
      router.push('/login')
      return
    }
    auth.setUser(st.user)
    const path = router.currentRoute.value.path
    if (path === '/login' || path === '/setup') router.push('/')
  } catch (e) {
    console.error('Boot error', e)
  }
})
</script>
