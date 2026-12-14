<script setup>
import { reactive, ref, onMounted } from 'vue'
import FormField from '@/components/forms/FormField.vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'

const props = defineProps({ diploma: { type: Object, default: null } })
const emit = defineEmits(['saved', 'cancel'])
const { showToast } = useToast()
const loading = ref(false)
const colaboradores = ref([])
const capacitaciones = ref([])
const archivo = ref(null)
const errors = ref({})
const form = reactive({
  colaborador_id: props.diploma?.colaborador_id || '',
  capacitacion_id: props.diploma?.capacitacion_id || '',
  tipo: props.diploma?.tipo || 'diploma',
  fecha_recepcion: props.diploma?.fecha_recepcion || new Date().toLocaleDateString('en-CA'),
  observaciones: props.diploma?.observaciones || '',
})

onMounted(async () => {
  try {
    const [colaboradoresResponse, capacitacionesResponse] = await Promise.all([
      api.get('/colaboradores', { params: { per_page: 100 } }),
      api.get('/capacitaciones', { params: { per_page: 100, activo: true } }),
    ])
    const colaboradoresData = colaboradoresResponse.data.data
    const capacitacionesData = capacitacionesResponse.data.data
    colaboradores.value = colaboradoresData?.data || colaboradoresData || []
    capacitaciones.value = capacitacionesData?.data || capacitacionesData || []
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudieron cargar los catálogos', 'error')
  }
})

const submit = async () => {
  errors.value = {}
  if (!props.diploma && !archivo.value) {
    showToast('Selecciona el archivo del diploma', 'error')
    return
  }

  loading.value = true
  try {
    const payload = new FormData()
    Object.entries(form).forEach(([key, value]) => payload.append(key, value ?? ''))
    if (archivo.value) payload.append('archivo', archivo.value)

    if (props.diploma) {
      payload.append('_method', 'PUT')
      await api.post(`/diplomas/${props.diploma.id}`, payload)
    } else {
      await api.post('/diplomas', payload)
    }
    showToast(props.diploma ? 'Diploma actualizado' : 'Diploma guardado', 'success')
    emit('saved')
  } catch (error) {
    errors.value = error.response?.data?.errors || {}
    showToast(error.response?.data?.message || 'No se pudo guardar el diploma', 'error')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="responsive-modal-overlay fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div class="responsive-modal-panel max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-lg bg-white p-6 shadow-xl">
      <h2 class="mb-4 text-xl font-bold">{{ diploma ? 'Editar diploma o certificado' : 'Nuevo diploma o certificado' }}</h2>
      <form @submit.prevent="submit" class="space-y-2">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <FormField label="Colaborador" v-model="form.colaborador_id" type="select"
            :options="colaboradores.map(c => ({ value: c.id, label: c.nombre_completo }))" :required="true" :error="errors.colaborador_id?.[0]" />
          <FormField label="Capacitación" v-model="form.capacitacion_id" type="select"
            :options="capacitaciones.map(c => ({ value: c.id, label: c.nombre }))" :required="true" :error="errors.capacitacion_id?.[0]" />
          <FormField label="Tipo" v-model="form.tipo" type="select"
            :options="[{ value: 'diploma', label: 'Diploma' }, { value: 'certificado', label: 'Certificado' }]" :required="true" :error="errors.tipo?.[0]" />
          <FormField label="Fecha de recepción" v-model="form.fecha_recepcion" type="date" :error="errors.fecha_recepcion?.[0]" />
          <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium text-gray-700">Archivo (PDF, JPG o PNG) {{ diploma ? '— opcional para conservar el actual' : '' }}</label>
            <input type="file" accept=".pdf,.jpg,.jpeg,.png" :required="!diploma" @change="archivo = $event.target.files?.[0] || null" class="w-full rounded-md border border-gray-300 p-2 text-sm" />
            <p v-if="errors.archivo" class="mt-1 text-sm text-red-600">{{ errors.archivo[0] }}</p>
          </div>
          <div class="md:col-span-2">
            <FormField label="Observaciones" v-model="form.observaciones" type="textarea" :error="errors.observaciones?.[0]" />
          </div>
        </div>
        <div class="flex justify-end gap-3 border-t pt-4">
          <button type="button" @click="emit('cancel')" class="rounded-md bg-gray-100 px-4 py-2">Cancelar</button>
          <button type="submit" :disabled="loading" class="rounded-md bg-itcha-yellow px-4 py-2 font-semibold disabled:opacity-50">{{ loading ? 'Guardando...' : 'Guardar' }}</button>
        </div>
      </form>
    </div>
  </div>
</template>
