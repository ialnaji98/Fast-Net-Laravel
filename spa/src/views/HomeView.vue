<template>
  <div>
    <h2>لوحة التحكم</h2>
    <p class="muted">مرحباً {{ auth.user?.name ?? auth.user?.phone }}</p>
  </div>
</template>

<script setup>
import { useAuthStore } from '../stores/auth'
const auth = useAuthStore()
</script>

<style scoped>
h2 { margin: 0 0 8px; font-size: 24px }
.muted { color: #64748b }
</style>
