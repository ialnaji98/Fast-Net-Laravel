import axios from 'axios'
import { useAuthStore } from '../stores/auth'

const http = axios.create({ baseURL: import.meta.env.VITE_API_URL ?? 'http://localhost:8000' })

http.interceptors.request.use((cfg) => {
  const token = localStorage.getItem('token')
  if (token) cfg.headers.Authorization = `Bearer ${token}`
  return cfg
})

http.interceptors.response.use(
  (r) => r,
  (e) => {
    if (e.response?.status === 401) {
      try { useAuthStore().logout() } catch {}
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
