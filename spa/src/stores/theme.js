import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useThemeStore = defineStore('theme', () => {
  const mode = ref(localStorage.getItem('theme') || 'auto')

  function set(m) {
    mode.value = m
    localStorage.setItem('theme', m)
    const dark = m === 'dark' || (m === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches)
    document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light')
  }

  function toggle() {
    set(mode.value === 'dark' ? 'light' : 'dark')
  }

  return { mode, set, toggle }
})
