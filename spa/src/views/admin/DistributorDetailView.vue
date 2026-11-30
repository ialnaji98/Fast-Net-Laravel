<template>
  <div class="page">
    <div class="page-hd"><button class="btn sm" @click="router.push({name:'adist'})" v-html="icon('arrow-right',16)" /><h2>تفاصيل الموزع</h2></div>
    <div class="empty-state muted">اختر موزعاً من القائمة لعرض تفاصيله</div>
  </div>
</template>
<script setup>
import { useRouter } from 'vue-router'
import { icon } from '../../composables/icons'
const router = useRouter()
</script>
