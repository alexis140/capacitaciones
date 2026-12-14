<script setup>
import { useToast } from '@/composables/useToast'
const { toasts } = useToast()
</script>

<template>
  <div class="fixed top-4 right-4 z-50 space-y-2">
    <div
      v-for="toast in toasts"
      :key="toast.id"
      class="max-w-sm p-4 rounded-md shadow-lg text-sm transition-transform duration-300"
      :class="[
        toast.type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' : '',
        toast.type === 'error' ? 'bg-red-100 text-red-800 border border-red-200' : '',
        toast.type === 'info' ? 'bg-blue-100 text-blue-800 border border-blue-200' : '',
      ]"
    >
      {{ toast.message }}
    </div>
  </div>
</template>
