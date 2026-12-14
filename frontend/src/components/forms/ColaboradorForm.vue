<script setup>
import { ref, onMounted, computed } from 'vue'
import FormField from '@/components/forms/FormField.vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'

const props = defineProps({
  item: { type: Object, default: null },
})
const emit = defineEmits(['saved', 'cancel', 'loading'])
const { showToast } = useToast()

const form = ref({
  nombre: '',
  apellidos: '',
  correo: '',
  telefono: '',
  cargo: '',
  carrera_departamento: '',
  area_id: '',
  activo: true,
})

const errors = ref({})
const saving = ref(false)
const areas = ref([])
const formElement = ref(null)

onMounted(async () => {
  try {
    const response = await api.get('/catalogos/colaborador')
    areas.value = response.data.data.areas || []
    if (props.item?.area_id && !areas.value.some(area => String(area.id) === String(props.item.area_id))) {
      areas.value.push({ id: props.item.area_id, nombre: props.item.area || 'Área actual' })
    }
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudieron cargar las áreas', 'error')
  }
})

if (props.item) {
  Object.keys(form.value).forEach(key => {
    if (props.item[key] !== undefined) {
      form.value[key] = props.item[key]
    }
  })
}

const submit = async () => {
  if (saving.value) return
  if (formElement.value && !formElement.value.reportValidity()) return
  errors.value = {}
  const payload = {
    ...form.value,
    estado: form.value.activo ? 'activo' : 'inactivo',
  }
  saving.value = true
  emit('loading', true)
  try {
    if (props.item) {
      await api.put(`/colaboradores/${props.item.id}`, payload)
    } else {
      await api.post('/colaboradores', payload)
    }
    emit('saved')
  } catch (error) {
    if (error.response?.data?.errors) {
      errors.value = error.response.data.errors
    }
    showToast(error.response?.data?.message || 'Error al guardar', 'error')
  } finally {
    saving.value = false
    emit('loading', false)
  }
}

defineExpose({ submit })
</script>

<template>
  <form ref="formElement" @submit.prevent="submit" class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <FormField label="Nombre" v-model="form.nombre" :required="true" :error="errors.nombre?.[0]" />
      <FormField label="Apellidos" v-model="form.apellidos" :required="true" :error="errors.apellidos?.[0]" />
      <FormField label="Correo" v-model="form.correo" inputmode="email" :required="true" :error="errors.correo?.[0]" />
      <FormField label="Teléfono" v-model="form.telefono" :error="errors.telefono?.[0]" />
      <FormField label="Cargo" v-model="form.cargo" :error="errors.cargo?.[0]" />

      <FormField label="Área" v-model="form.area_id" type="select" :options="areas.map(a => ({ value: a.id, label: a.nombre }))" :error="errors.area_id?.[0]" />

      <FormField label="Carrera/Departamento" v-model="form.carrera_departamento" />
    </div>

    <div class="flex items-center mt-4">
      <input v-model="form.activo" type="checkbox" id="colaborador-activo" class="h-4 w-4 rounded text-itcha-yellow focus:ring-itcha-yellow" />
      <label for="colaborador-activo" class="ml-2 text-sm text-gray-700">Colaborador activo</label>
    </div>
  </form>
</template>
