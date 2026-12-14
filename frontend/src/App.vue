<script setup>
import { RouterView } from 'vue-router'
import ToastContainer from '@/components/notifications/ToastContainer.vue'
</script>

<template>
  <RouterView />
  <ToastContainer />
</template>
