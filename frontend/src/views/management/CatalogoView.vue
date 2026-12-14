<script setup>
import { onMounted, ref } from 'vue'
import DataTable from '@/components/data/DataTable.vue'
import FormField from '@/components/forms/FormField.vue'
import ModalForm from '@/components/forms/ModalForm.vue'
import { useToast } from '@/composables/useToast'
import api from '@/services/api'

const props = defineProps({ tipo: { type: String, required: true } })
const { showToast } = useToast()
const esInstitucion = props.tipo === 'instituciones'
const endpoint = esInstitucion ? '/instituciones' : '/instructores'
const titulo = esInstitucion ? 'Instituciones facilitadoras' : 'Facilitadores'
const singular = esInstitucion ? 'institución facilitadora' : 'facilitador'
const fields = [
  { key: 'nombre', label: 'Nombre', required: true },
  ...(!esInstitucion ? [{ key: 'apellidos', label: 'Apellidos', required: true }] : []),
  { key: 'email', label: 'Correo electrónico', type: 'email' },
  { key: 'telefono', label: 'Teléfono', type: 'tel' },
  esInstitucion
    ? { key: 'direccion', label: 'Dirección', type: 'textarea' }
    : { key: 'especialidad', label: 'Especialidad' },
]
const headers = [
  { key: esInstitucion ? 'nombre' : 'nombre_completo', label: 'Nombre' },
  ...fields.slice(esInstitucion ? 1 : 2),
  { key: 'activo', label: 'Estado' },
]

const items = ref([])
const loading = ref(true)
const loadError = ref('')
const saving = ref(false)
const deleting = ref(false)
const editing = ref(null)
const form = ref(null)
const formElement = ref(null)
const errors = ref({})

const load = async () => {
  loading.value = true
  loadError.value = ''
  try {
    const response = await api.get(endpoint)
    items.value = response.data.data
  } catch (error) {
    loadError.value = error.response?.data?.message || 'No se pudo cargar el catálogo.'
  } finally {
    loading.value = false
  }
}
onMounted(load)

const openForm = (item = null) => {
  editing.value = item
  errors.value = {}
  form.value = Object.fromEntries(fields.map(({ key }) => [key, item?.[key] ?? '']))
  form.value.activo = item?.activo ?? true
}

const save = async () => {
  if (saving.value || !formElement.value?.reportValidity()) return
  saving.value = true
  errors.value = {}
  try {
    const response = editing.value
      ? await api.put(`${endpoint}/${editing.value.id}`, form.value)
      : await api.post(endpoint, form.value)
    form.value = null
    showToast(response.data.message, 'success')
    await load()
  } catch (error) {
    errors.value = error.response?.data?.errors || {}
    showToast(error.response?.data?.message || 'No se pudo guardar el registro.', 'error')
  } finally {
    saving.value = false
  }
}

const remove = async (item) => {
  if (deleting.value || !window.confirm(`¿Eliminar a «${item.nombre_completo || item.nombre}» del catálogo?`)) return
  deleting.value = true
  try {
    const response = await api.delete(`${endpoint}/${item.id}`)
    items.value = items.value.filter(row => row.id !== item.id)
    showToast(response.data.message, 'success')
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudo eliminar el registro.', 'error')
  } finally {
    deleting.value = false
  }
}
</script>

<template>
  <section class="space-y-5">
    <header class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-2xl font-bold text-gray-900">{{ titulo }}</h1>
      <button type="button" class="primary-button" @click="openForm()">
        Agregar {{ singular }}
      </button>
    </header>

    <div v-if="loadError" class="flex flex-wrap items-center gap-3 text-red-700" role="alert">
      <p>{{ loadError }}</p>
      <button type="button" class="font-semibold underline" @click="load">Reintentar</button>
    </div>
    <DataTable v-else :headers="headers" :items="items" :loading="loading">
      <template #activo="{ item }">{{ item.activo ? 'Activo' : 'Inactivo' }}</template>
      <template #actions="{ item }">
        <button type="button" class="mr-4 text-blue-700 hover:underline" :disabled="deleting" @click="openForm(item)">Editar</button>
        <button type="button" class="text-red-700 hover:underline disabled:opacity-50" :disabled="deleting" @click="remove(item)">Eliminar</button>
      </template>
    </DataTable>

    <ModalForm
      v-if="form"
      :title="`${editing ? 'Editar' : 'Agregar'} ${singular}`"
      :loading="saving"
      width="max-w-lg"
      @cancel="!saving && (form = null)"
      @submit="save"
    >
      <form ref="formElement" @submit.prevent="save">
        <FormField
          v-for="field in fields"
          :key="field.key"
          v-model="form[field.key]"
          :label="field.label"
          :type="field.type"
          :required="field.required"
          :error="errors[field.key]?.[0]"
        />
        <label class="flex items-center gap-2 text-sm text-gray-700">
          <input v-model="form.activo" type="checkbox" />
          Disponible para nuevas capacitaciones
        </label>
        <p v-if="errors.activo" class="mt-1 text-sm text-red-600">{{ errors.activo[0] }}</p>
      </form>
    </ModalForm>
  </section>
</template>
