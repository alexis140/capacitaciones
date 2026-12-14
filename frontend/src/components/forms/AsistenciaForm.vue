<script setup>
import { ref } from 'vue'
import { useInscripcionStore } from '@/stores/inscripcion'
import { useToast } from '@/composables/useToast'

const props = defineProps({
  inscripcion: { type: Object, required: true },
})
const emit = defineEmits(['saved', 'cancel'])
const store = useInscripcionStore()
const { showToast } = useToast()
const loading = ref(false)
const errors = ref({})
const today = new Date()
const year = today.getFullYear()
const month = today.getMonth() + 1
const day = Math.min(today.getDate(), new Date(year, month, 0).getDate())
const fechaPorDefecto = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
const firstDayOfYear = `${year}-01-01`
const lastDayOfYear = `${year}-12-31`
const form = ref({
  fecha: fechaPorDefecto,
  horas: 0,
  estado: 'presente',
  observaciones: '',
})

const submit = async () => {
  errors.value = {}
  loading.value = true

  try {
    await store.registrarAsistencia(props.inscripcion.id, form.value)
    showToast('Asistencia registrada correctamente', 'success')
    emit('saved')
  } catch (error) {
    errors.value = error.errors || {}
    showToast(error.message || 'No se pudo registrar la asistencia', 'error')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="responsive-modal-overlay fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div class="responsive-modal-panel w-full max-w-xl rounded-lg bg-white p-6 shadow-xl">
      <h2 class="mb-1 text-xl font-bold text-gray-900">Registrar asistencia</h2>
      <p class="mb-5 text-sm text-gray-600">
        {{ inscripcion.colaborador?.nombre_completo }} · {{ inscripcion.capacitacion?.nombre }}
      </p>

      <form class="space-y-2" @submit.prevent="submit">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <FormField :label="`Fecha (${year})`" v-model="form.fecha" type="date" :min="firstDayOfYear" :max="lastDayOfYear" :required="true" :error="errors.fecha?.[0]" />
          <FormField label="Horas registradas" v-model="form.horas" type="number" :required="true" :error="errors.horas?.[0]" />
          <FormField label="Estado" v-model="form.estado" type="select" :required="true" :options="[
            { value: 'presente', label: 'Presente' },
            { value: 'ausente', label: 'Ausente' },
            { value: 'justificado', label: 'Justificado' },
          ]" :error="errors.estado?.[0]" />
        </div>
        <FormField label="Observaciones" v-model="form.observaciones" type="textarea" :error="errors.observaciones?.[0]" />

        <div class="flex justify-end gap-3 border-t border-gray-200 pt-4">
          <button type="button" class="rounded-md bg-gray-100 px-4 py-2 text-gray-700 hover:bg-gray-200" @click="emit('cancel')">Cancelar</button>
          <button type="submit" :disabled="loading" class="rounded-md bg-itcha-yellow px-4 py-2 font-semibold text-gray-900 hover:bg-yellow-400 disabled:opacity-50">
            {{ loading ? 'Guardando…' : 'Guardar asistencia' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
