<script setup>
const props = defineProps({
  title: { type: String, required: true },
  value: { type: [String, Number], required: true },
  icon: { type: String, default: '📊' },
  color: { type: String, default: 'bg-blue-500' },
  textColor: { type: String, default: 'text-blue-600' },
  subtitle: { type: String, default: '' },
})
</script>

<template>
  <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition-shadow cursor-pointer">
    <div class="flex items-center justify-between">
      <div class="flex-1">
        <p class="text-sm font-medium text-gray-600 mb-1">{{ title }}</p>
        <p class="text-2xl font-bold text-gray-900">{{ value }}</p>
        <p v-if="subtitle" class="text-xs text-gray-500 mt-1">{{ subtitle }}</p>
      </div>
      <div :class="['w-12 h-12 rounded-lg flex items-center justify-center text-xl', color]">
        {{ icon }}
      </div>
    </div>
  </div>
</template>
