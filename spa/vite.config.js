import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [vue()],
  base: '/fast-net-laravel/',
  build: {
    outDir: '../api/public',
    emptyOutDir: false,
  },
})
