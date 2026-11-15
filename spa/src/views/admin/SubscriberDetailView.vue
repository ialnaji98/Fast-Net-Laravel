<template>
  <div class="page">
    <div class="page-hd"><button class="btn sm" @click="$emit('navigate','asubs')" v-html="icon('arrow-right',16)" /><h2>تفاصيل المشترك</h2></div>
    <div class="empty-state muted">اختر مشتركاً من القائمة لعرض تفاصيله</div>
  </div>
</template>
<script setup>
import { icon } from '../../composables/icons'
defineEmits(['navigate'])
</script>
