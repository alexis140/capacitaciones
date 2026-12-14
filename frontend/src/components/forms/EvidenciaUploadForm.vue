<script setup>
import { ref, onMounted } from 'vue'
import FormField from '@/components/forms/FormField.vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'

const emit = defineEmits(['saved', 'cancel'])
const { showToast } = useToast()

const loading = ref(false)
const form = ref({
  colaborador_id: '',
  capacitacion_id: '',
  archivo: null,
  tipo: 'evidencia',
  descripcion: '',
  fecha_subida: new Date().toISOString().split('T')[0],
})
const colaboradores = ref([])
const capacitaciones = ref([])

onMounted(async () => {
  try {
    const [cRes, capRes] = await Promise.all([
      api.get('/colaboradores', { params: { per_page: 100 } }),
      api.get('/capacitaciones', { params: { per_page: 100 } }),
    ])
    const collaboratorData = cRes.data.data
    const trainingData = capRes.data.data
    colaboradores.value = Array.isArray(collaboratorData) ? collaboratorData : collaboratorData?.data || []
    capacitaciones.value = Array.isArray(trainingData) ? trainingData : trainingData?.data || []
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudieron cargar los catálogos', 'error')
  }
})

const onFileChange = (e) => {
  form.value.archivo = e.target.files[0]
}

const submit = async () => {
  if (!form.value.archivo) {
    showToast('Selecciona un archivo', 'error')
    return
  }
  loading.value = true
  try {
    const formData = new FormData()
    formData.append('colaborador_id', form.value.colaborador_id)
    formData.append('capacitacion_id', form.value.capacitacion_id)
    formData.append('archivo', form.value.archivo)
    formData.append('tipo', form.value.tipo)
    formData.append('descripcion', form.value.descripcion)
    formData.append('fecha_subida', form.value.fecha_subida)

    await api.post('/evidencias', formData)
    emit('saved')
    showToast('Evidencia subida correctamente', 'success')
  } catch (error) {
    showToast(error.response?.data?.message || 'Error al subir', 'error')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="responsive-modal-overlay fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="responsive-modal-panel bg-white rounded-lg shadow-xl w-full max-w-2xl mx-4 p-6">
      <h2 class="text-xl font-bold mb-4">Subir Evidencia</h2>
      <form @submit.prevent="submit" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <FormField label="Colaborador" v-model="form.colaborador_id" type="select"
            :options="colaboradores.map(c => ({ value: c.id, label: c.nombre_completo }))" :required="true" />
          <FormField label="Capacitación" v-model="form.capacitacion_id" type="select"
            :options="capacitaciones.filter(c => c.estado === 'completo').map(c => ({ value: c.id, label: c.nombre }))" :required="true" />
          <FormField label="Tipo" v-model="form.tipo" :required="true" />
          <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Archivo (PDF, JPG, PNG, MP4, AVI, MOV)</label>
            <input type="file" @change="onFileChange" accept=".pdf,.jpg,.jpeg,.png,.mp4,.avi,.mov" class="w-full text-sm text-gray-500" required />
          </div>
          <div class="md:col-span-2">
            <FormField label="Descripción" v-model="form.descripcion" type="textarea" />
          </div>
          <FormField label="Fecha Subida" v-model="form.fecha_subida" type="date" />
        </div>
        <div class="flex justify-end gap-3 pt-4 border-t">
          <button type="button" @click="$emit('cancel')" class="px-4 py-2 bg-gray-100 rounded-md">Cancelar</button>
          <button type="submit" :disabled="loading" class="px-4 py-2 bg-itcha-yellow text-gray-800 rounded-md font-semibold">{{ loading ? 'Subiendo...' : 'Guardar' }}</button>
        </div>
      </form>
    </div>
  </div>
</template>
