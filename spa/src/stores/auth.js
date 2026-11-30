import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { useApi } from '../composables/useApi'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('token') ?? '')
  const user = ref(JSON.parse(localStorage.getItem('user') ?? 'null'))

  const isAdmin = computed(() => user.value?.role === 'admin')

  function hasPerm(mod, action) {
    if (isAdmin.value) return true
    const perms = user.value?.permissions ?? []
    return perms.includes(`${mod}.${action}`) || perms.includes(`${mod}.*`)
  }

  async function login(identifier, password) {
    const { api } = useApi()
    const data = await api('/auth/login', { method: 'POST', data: { identifier, password } })
    token.value = data.token
    user.value = data.user
    localStorage.setItem('token', data.token)
    localStorage.setItem('user', JSON.stringify(data.user))
  }

  // Clear local session only — no API call (safe to call from 401 interceptor)
  function clearSession() {
    token.value = ''
    user.value = null
    localStorage.removeItem('token')
    localStorage.removeItem('user')
  }

  async function logout() {
    const prevToken = token.value
    clearSession()
    if (prevToken) {
      try {
        const { api } = useApi()
        await api('/auth/logout', { method: 'POST' })
      } catch {}
    }
  }

  function setUser(u) {
    user.value = u
    localStorage.setItem('user', JSON.stringify(u))
  }

  return { token, user, isAdmin, hasPerm, login, logout, clearSession, setUser }
})
