<script setup>
const props = defineProps({
  title: { type: String, required: true },
  loading: { type: Boolean, default: false },
  width: { type: String, default: 'max-w-4xl' },
})

const emit = defineEmits(['cancel', 'submit'])

const handleCancel = () => {
  emit('cancel')
}
</script>

<template>
  <div class="responsive-modal-overlay fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div
      :class="['responsive-modal-panel responsive-modal-shell bg-white rounded-lg shadow-xl w-full mx-4', width]"
    >
      <div class="p-6">
        <h2 class="text-xl font-bold text-gray-900 mb-4">{{ title }}</h2>

        <div class="responsive-modal-content max-h-[60vh] overflow-y-auto">
          <slot />
        </div>

        <div class="flex justify-end space-x-3 pt-6 border-t border-gray-200">
          <button
            type="button"
            @click="handleCancel"
            class="px-4 py-2 text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200 transition-colors"
          >
            Cancelar
          </button>
          <button
            type="button"
            :disabled="loading"
            @click="emit('submit')"
            class="px-4 py-2 bg-itcha-yellow text-gray-800 rounded-md hover:bg-yellow-500 transition-colors font-semibold disabled:opacity-50"
          >
            {{ loading ? 'Guardando...' : 'Guardar' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
