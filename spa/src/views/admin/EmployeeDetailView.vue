<template>
  <div class="page">
    <div class="page-hd"><button class="btn sm" @click="$emit('navigate','emps')" v-html="icon('arrow-right',16)" /><h2>بيانات الموظف</h2></div>
    <div class="empty-state muted">اختر موظفاً من قائمة الموظفين لعرض تفاصيله</div>
  </div>
</template>
<script setup>
import { icon } from '../../composables/icons'
defineEmits(['navigate'])
</script>
