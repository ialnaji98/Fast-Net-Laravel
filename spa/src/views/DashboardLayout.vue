<template>
  <div class="layout" :class="{ rtl: true }">
    <aside class="sidebar">
      <div class="brand">FastNet</div>
      <nav>
        <router-link to="/">الرئيسية</router-link>
      </nav>
      <button class="logout-btn" @click="auth.logout(); router.push('/login')">خروج</button>
    </aside>
    <main class="content">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
const auth = useAuthStore()
const router = useRouter()
</script>

<style scoped>
.layout { display:flex; min-height:100vh; direction:rtl }
.sidebar { width:220px; background:#1e293b; color:#e2e8f0; display:flex; flex-direction:column; padding:20px 0; flex-shrink:0 }
.brand { font-size:20px; font-weight:700; padding:0 20px 20px; color:#fff; border-bottom:1px solid #334155 }
nav { display:flex; flex-direction:column; padding:16px 0; flex:1 }
nav a { padding:10px 20px; color:#94a3b8; text-decoration:none; font-size:14px; border-right:3px solid transparent }
nav a.router-link-active { color:#fff; background:#334155; border-right-color:#6366f1 }
.logout-btn { margin:0 12px 20px; padding:8px; background:#334155; color:#94a3b8; border:none; border-radius:6px; cursor:pointer; font-size:13px }
.logout-btn:hover { color:#fff }
.content { flex:1; padding:24px; background:#f8fafc; overflow-y:auto }
</style>
