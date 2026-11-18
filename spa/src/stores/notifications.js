import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { useApi } from '../composables/useApi'

export const useNotificationsStore = defineStore('notifications', () => {
  const { api } = useApi()
  const items  = ref([])
  const loaded = ref(false)
  let pollTimer = null

  const unread = computed(() => items.value.filter(n => !n.read_at).length)

  async function fetch() {
    try {
      const r = await api('/me/notifications')
      items.value  = r.items  || []
      loaded.value = true
    } catch {}
  }

  async function markRead(id) {
    const n = items.value.find(x => x.id === id)
    if (n) n.read_at = Date.now()
    try { await api(`/me/notifications/${id}/read`, { method: 'POST' }) } catch {}
  }

  async function markAllRead() {
    items.value.forEach(n => { if (!n.read_at) n.read_at = Date.now() })
    try { await api('/me/notifications/read-all', { method: 'POST' }) } catch {}
  }

  function startPolling() {
    fetch()
    pollTimer = setInterval(fetch, 60000)
    document.addEventListener('visibilitychange', onVisible)
  }

  function stopPolling() {
    clearInterval(pollTimer)
    document.removeEventListener('visibilitychange', onVisible)
  }

  function onVisible() {
    if (!document.hidden) fetch()
  }

  return { items, unread, loaded, fetch, markRead, markAllRead, startPolling, stopPolling }
})
