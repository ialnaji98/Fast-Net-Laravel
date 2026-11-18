import axios from 'axios'
import { useAuthStore } from '../stores/auth'

const BASE = import.meta.env.VITE_API_URL || ''
const http = axios.create({ baseURL: BASE })

http.interceptors.request.use((cfg) => {
  const token = localStorage.getItem('token')
  if (token) cfg.headers.Authorization = `Bearer ${token}`
  return cfg
})

let _verifying = false

http.interceptors.response.use(
  (r) => r,
  async (e) => {
    // Only act on 401, only when we have a stored token, and not already verifying
    if (e.response?.status === 401 && !_verifying && localStorage.getItem('token')) {
      _verifying = true
      try {
        // Verify: is the token genuinely invalid, or was this a transient 401?
        const check = await http.get('/api/state')
        if (!check.data?.user) {
          // Token truly invalid — clear session and go to login
          useAuthStore().clearSession()
          sessionStorage.setItem('sessionExpired', '1')
          window.location.hash = '#/login'
        }
        // If check.data.user exists the token is still valid — transient 401, ignore
      } catch {
        // Network/server error during verification — don't logout, may be temporary
      } finally {
        _verifying = false
      }
    }
    return Promise.reject(e)
  }
)

export function useApi() {
  async function api(url, opts = {}) {
    const cfg = {
      url: '/api' + url,
      method: opts.method || (opts.data || opts.body ? 'POST' : 'GET'),
      data: opts.data ?? opts.body,
      params: opts.params,
    }
    const res = await http(cfg)
    return res.data
  }
  return { api, http }
}

export default http
