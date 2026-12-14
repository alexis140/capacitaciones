<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import FormField from '@/components/forms/FormField.vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'

const props = defineProps({
  item: { type: Object, default: null },
  catalogos: { type: Object, default: () => {} },
})
const emit = defineEmits(['saved', 'cancel', 'loading'])
const { showToast } = useToast()

const form = ref({
  nombre: '',
  descripcion: '',
  categoria_id: '',
  area_formacion_detalle: '',
  tipo_formacion_id: '',
  especialidad_id: '',
  instructor_id: '',
  institucion_id: '',
  fecha_inicio: '',
  fecha_fin: '',
  horas: '',
  modalidad: 'Virtual',
  observaciones: '',
  activo: true,
})

const errors = ref({})
const saving = ref(false)
const formElement = ref(null)
const currentYear = new Date().getFullYear()
const firstDayOfYear = `${currentYear}-01-01`
const lastDayOfYear = `${currentYear}-12-31`
const catalogosLocal = ref({
  categorias: [],
  tipos_formacion: [],
  especialidades: [],
  instructores: [],
  instituciones: [],
  modalidades: [],
})

onMounted(async () => {
  try {
    const response = await api.get('/catalogos/capacitacion')
    catalogosLocal.value = response.data.data
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudieron cargar los catálogos', 'error')
  }
})

const effectiveCatalogos = computed(() => {
  return props.catalogos.categorias?.length
    ? props.catalogos
    : catalogosLocal.value
})

const incluirAsignado = (opciones, asignado) => {
  if (!asignado?.id || opciones.some(opcion => opcion.id === asignado.id)) return opciones

  return [...opciones, { ...asignado, label: `${getOptionLabel(asignado)} (inactivo)` }]
}

const facilitadores = computed(() => incluirAsignado(effectiveCatalogos.value.instructores, props.item?.instructor))
const instituciones = computed(() => incluirAsignado(effectiveCatalogos.value.instituciones, props.item?.institucion))

const isOtherArea = computed(() => {
  const selectedArea = effectiveCatalogos.value.categorias?.find(
    area => String(area.id) === String(form.value.categoria_id),
  )
  return selectedArea?.nombre === 'Otros'
})

watch(() => form.value.categoria_id, () => {
  const selectedArea = effectiveCatalogos.value.categorias?.find(
    area => String(area.id) === String(form.value.categoria_id),
  )
  if (selectedArea && selectedArea.nombre !== 'Otros') form.value.area_formacion_detalle = ''
})

if (props.item) {
  Object.keys(form.value).forEach(key => {
    if (props.item[key] !== undefined) {
      form.value[key] = props.item[key]
    }
  })
  if (props.item.fecha_inicio) {
    form.value.fecha_inicio = props.item.fecha_inicio.split('T')[0]
  }
  if (props.item.fecha_fin) {
    form.value.fecha_fin = props.item.fecha_fin.split('T')[0]
  }
}

const modalidades = ['Virtual', 'Semipresencial', 'Presencial']
if (props.item?.modalidad && !modalidades.includes(props.item.modalidad)) {
  modalidades.push(props.item.modalidad)
}
const opcionesModalidad = modalidades.map(value => ({ value, label: value }))

const getOptionLabel = (item) => {
  if (item.nombre_completo) return item.nombre_completo
  if (item.nombre && item.apellidos) return item.nombre + ' ' + item.apellidos
  return item.nombre || ''
}

const submit = async () => {
  if (saving.value) return
  if (formElement.value && !formElement.value.reportValidity()) return
  errors.value = {}
  saving.value = true
  emit('loading', true)
  try {
    if (props.item) {
      await api.put(`/capacitaciones/${props.item.id}`, form.value)
    } else {
      await api.post('/capacitaciones', form.value)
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
      <FormField label="Área de formación" v-model="form.categoria_id" type="select" :options="effectiveCatalogos.categorias"
        :required="true" :error="errors.categoria_id?.[0]" />
      <FormField v-if="isOtherArea" label="Especifique el área de formación" v-model="form.area_formacion_detalle"
        :required="true" :error="errors.area_formacion_detalle?.[0]" />
      <FormField label="Tipo de Formación" v-model="form.tipo_formacion_id" type="select" :options="effectiveCatalogos.tipos_formacion"
        :required="true" :error="errors.tipo_formacion_id?.[0]" />
      <FormField label="Especialidad" v-model="form.especialidad_id" type="select" :options="effectiveCatalogos.especialidades" />
      <FormField label="Facilitador (opcional)" placeholder="Por definir" v-model="form.instructor_id" type="select" :options="facilitadores" />
      <FormField label="Institución facilitadora" v-model="form.institucion_id" type="select" :options="instituciones" />
      <FormField label="Modalidad" v-model="form.modalidad" type="select" :options="opcionesModalidad" :required="true" :error="errors.modalidad?.[0]" />
      <FormField label="Fecha de inicio" v-model="form.fecha_inicio" type="date" :required="true" :error="errors.fecha_inicio?.[0]" />
      <FormField label="Fecha Fin" v-model="form.fecha_fin" type="date" :min="form.fecha_inicio || undefined" :required="true" :error="errors.fecha_fin?.[0]" />
      <FormField label="Horas" v-model="form.horas" type="number" min="1" :required="true" :error="errors.horas?.[0]" />
    </div>


    <FormField label="Observaciones" v-model="form.observaciones" type="textarea" />

    <div class="flex items-center mt-4">
      <input v-model="form.activo" type="checkbox" id="activo" class="h-4 w-4 rounded text-itcha-yellow focus:ring-itcha-yellow" />
      <label for="activo" class="ml-2 text-sm text-gray-700">Activo</label>
    </div>
  </form>
</template>
