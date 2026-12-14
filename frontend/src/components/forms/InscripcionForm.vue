<script setup>
import { ref, onMounted, watch } from 'vue'
import api from '@/services/api'
import { useInscripcionStore } from '@/stores/inscripcion'
import { useToast } from '@/composables/useToast'

const props = defineProps({
  inscripcion: { type: Object, default: null },
  capacitaciones: { type: Array, default: () => [] },
  colaboradores: { type: Array, default: () => [] },
})
const emit = defineEmits(['saved', 'cancel'])
const { showToast } = useToast()

const inscripcionStore = useInscripcionStore()
const loading = ref(false)
const errors = ref({})
const currentYear = new Date().getFullYear()
const firstDayOfYear = `${currentYear}-01-01`
const lastDayOfYear = `${currentYear}-12-31`

const form = ref({
  capacitacion_id: props.inscripcion?.capacitacion_id || '',
  colaborador_id: props.inscripcion?.colaborador_id || '',
  fecha: props.inscripcion?.fecha || '',
  horas: props.inscripcion?.horas || '',
  observaciones: props.inscripcion?.observaciones || '',
})

watch(() => form.value.capacitacion_id, (capacitacionId) => {
  if (props.inscripcion || !capacitacionId) return
  const capacitacion = props.capacitaciones.find(item => String(item.id) === String(capacitacionId))
  if (capacitacion?.fecha_inicio) form.value.fecha = capacitacion.fecha_inicio.slice(0, 10)
})

const getCapacitacionHoras = () => {
  const cap = props.capacitaciones.find(c => c.id == form.value.capacitacion_id)
  return cap ? cap.horas : 0
}

const submit = async () => {
  if (loading.value) return
  errors.value = {}
  loading.value = true
  try {
    const payload = { ...form.value }
    payload.horas = payload.horas === '' ? 0 : Number(payload.horas)

    if (props.inscripcion) {
      await inscripcionStore.update(props.inscripcion.id, payload)
    } else {
      await inscripcionStore.store(payload)
    }
    emit('saved')
    showToast('Inscripción guardada correctamente', 'success')
  } catch (error) {
    if (error.errors) {
      errors.value = error.errors
      showToast(Object.values(error.errors).flat()[0] || 'Revisa los campos del formulario', 'error')
    } else {
      showToast(error.message || 'Error al guardar', 'error')
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="responsive-modal-overlay fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="responsive-modal-panel bg-white rounded-lg shadow-xl w-full max-w-2xl mx-4">
      <div class="p-6">
        <h2 class="text-xl font-bold text-gray-900 mb-4">
          {{ props.inscripcion ? 'Editar Inscripción' : 'Nueva Inscripción' }}
        </h2>

        <form @submit.prevent="submit" class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <FormField label="Capacitación" v-model="form.capacitacion_id" type="select"
              :options="capacitaciones.filter(c => c.activo).map(c => ({ value: c.id, label: c.nombre }))" :required="true" :error="errors.capacitacion_id?.[0]" />
            <FormField label="Colaborador" v-model="form.colaborador_id" type="select"
              :options="colaboradores.filter(c => c.activo).map(c => ({ value: c.id, label: c.nombre_completo }))" :required="true" :error="errors.colaborador_id?.[0]" />
            <FormField :label="`Fecha (${currentYear})`" v-model="form.fecha" type="date" :min="firstDayOfYear" :max="lastDayOfYear" :error="errors.fecha?.[0]" />
            <FormField label="Horas" v-model="form.horas" type="number" min="0" :error="errors.horas?.[0]" />
          </div>

          <FormField label="Observaciones" v-model="form.observaciones" type="textarea" :error="errors.observaciones?.[0]" />

          <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
            <button type="button" @click="$emit('cancel')" class="px-4 py-2 text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Cancelar</button>
            <button type="submit" :disabled="loading" class="px-4 py-2 bg-itcha-yellow text-gray-800 rounded-md font-semibold hover:bg-yellow-400 disabled:opacity-50">{{ loading ? 'Guardando...' : 'Guardar' }}</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import FormField from '@/components/forms/FormField.vue'
export default { components: { FormField } }
</script>
