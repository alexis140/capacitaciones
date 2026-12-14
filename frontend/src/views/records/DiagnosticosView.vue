<script setup>
import { ref, onMounted, reactive } from 'vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'
import DataTable from '@/components/data/DataTable.vue'
import FormField from '@/components/forms/FormField.vue'

import { gruposDiagnostico, fechaLocal } from '@/services/diagnosticos'
const { showToast } = useToast()
const loading = ref(false)
const diagnosticos = ref([])
const catalogos = ref({ prioridades: [], estados: [], categorias: [], areas: [] })
const pagination = ref({ current_page: 1, per_page: 15, total: 0, last_page: 1 })
const searchQuery = ref('')
const showForm = ref(false)
const editingItem = ref(null)

const form = reactive({
  colaborador_id: '',
  area: '',
  tema: '', competencias: '', duracion_horas: '', dirigido_a: '', grupo: '',
  categoria_id: '',
  prioridad: 'media',
  justificacion: '',
  fecha: '',
  estado: 'registrado',
})

const errors = ref({})

const fetch = async (page = 1) => {
  loading.value = true
  const params = { page, per_page: pagination.value.per_page }
  if (searchQuery.value) params.search = searchQuery.value
  try {
    const response = await api.get('/diagnosticos', { params })
    const resource = response.data.data
    diagnosticos.value = Array.isArray(resource) ? resource : resource?.data || []
    const meta = response.data.meta || resource?.meta
    if (meta) {
      pagination.value = {
        current_page: meta.current_page,
        per_page: meta.per_page,
        total: meta.total,
        last_page: meta.last_page,
      }
    }
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudieron cargar los diagnósticos', 'error')
  } finally {
    loading.value = false
  }
}

const fetchCatalogos = async () => {
  try {
    const r = await api.get('/catalogos/diagnostico')
    catalogos.value = r.data.data
    if (!form.prioridad && catalogos.value.prioridades.length) {
      form.prioridad = catalogos.value.prioridades[0]
    }
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudieron cargar los catálogos', 'error')
  }
}

const fetchColaboradores = async () => {
  try {
    const r = await api.get('/colaboradores', { params: { per_page: 100 } })
    colaboradores.value = r.data.data.data || r.data.data
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudieron cargar los colaboradores', 'error')
  }
}

const colaboradores = ref([])

onMounted(async () => {
  await Promise.all([fetch(), fetchCatalogos(), fetchColaboradores()])
})

const handleSearch = (q) => {
  searchQuery.value = q
  fetch(1)
}

const handlePageChange = (page) => fetch(page)

const handlePerPageChange = (perPage) => {
  pagination.value.per_page = perPage
  fetch(1)
}

const editItem = (item) => {
  editingItem.value = { ...item }
  Object.assign(form, item)
  if (form.fecha) form.fecha = form.fecha.split('T')[0]
  showForm.value = true
}

const newItem = () => {
  editingItem.value = null
  Object.assign(form, {
    colaborador_id: '', area: '', tema: '', categoria_id: '', competencias: '', duracion_horas: '', dirigido_a: '', grupo: '',
    prioridad: catalogos.value.prioridades[0] || 'media',
    justificacion: '', fecha: fechaLocal(),
    estado: 'registrado',
  })
  showForm.value = true
}

const submit = async () => {
  errors.value = {}
  loading.value = true
  try {
    if (editingItem.value) {
      await api.put(`/diagnosticos/${editingItem.value.id}`, form)
    } else {
      await api.post('/diagnosticos', form)
    }
    fetch()
    showToast('Diagnóstico guardado', 'success')
    showForm.value = false
  } catch (error) {
    if (error.response?.data?.errors) errors.value = error.response.data.errors
    else showToast(error.response?.data?.message || 'Error', 'error')
  } finally {
    loading.value = false
  }
}

const destroy = async (item) => {
  if (!confirm(`¿Eliminar "${item.tema}"?`)) return
  try {
    await api.delete(`/diagnosticos/${item.id}`)
    fetch()
    showToast('Diagnóstico eliminado', 'info')
  } catch { showToast('Error', 'error') }
}

const headers = [
  { key: 'id', label: 'N.º' },
  { key: 'tema', label: 'Tema de formación' },
  { key: 'competencias', label: 'Competencias a mejorar' },
  { key: 'dirigido_a', label: 'Dirigido a' },
  { key: 'grupo', label: 'Grupo' },
  { key: 'duracion_horas', label: 'Duración promedio (h)' },
  { key: 'area', label: 'Área' },
  { key: 'prioridad', label: 'Prioridad' },
  { key: 'fecha', label: 'Fecha de solicitud' },
  { key: 'estado', label: 'Estado' },
]
</script>

<template>
  <div class="space-y-4">
    <div class="responsive-page-heading flex justify-between items-center">
      <h1 class="text-2xl font-bold text-gray-900">Diagnóstico de Necesidades</h1>
      <button @click="newItem" class="px-4 py-2 bg-itcha-yellow text-gray-800 rounded-md font-semibold hover:bg-yellow-400">
        + Nueva Necesidad
      </button>
    </div>

    <DataTable
      :headers="headers"
      :items="diagnosticos"
      :loading="loading"
      :searchable="true"
      :server-pagination="true"
      :pagination="pagination"
      @search="handleSearch"
      @page-change="handlePageChange"
      @per-page-change="handlePerPageChange"
    >
      <template #dirigido_a="{ item }">{{ item.dirigido_a || item.colaborador?.nombre_completo || '—' }}</template>
      <template #prioridad="{ item }">
        <span class="px-2 py-1 text-xs rounded-full capitalize"
          :class="item.prioridad === 'critica' ? 'bg-red-100 text-red-800' : item.prioridad === 'alta' ? 'bg-orange-100 text-orange-800' : item.prioridad === 'media' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800'">
          {{ item.prioridad }}
        </span>
      </template>
      <template #actions="{ item }">
        <button @click="editItem(item)" class="text-blue-600 hover:text-blue-800 mr-2">Editar</button>
        <button @click="destroy(item)" class="text-red-600 hover:text-red-800">Eliminar</button>
      </template>
    </DataTable>

    <div v-if="showForm" class="responsive-modal-overlay fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
      <div class="responsive-modal-panel bg-white rounded-lg shadow-xl w-full max-w-2xl mx-4 p-6">
        <h2 class="text-xl font-bold mb-4">{{ editingItem ? 'Editar' : 'Nueva' }} Necesidad</h2>
        <form @submit.prevent="submit" class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <FormField label="Colaborador" v-model="form.colaborador_id" type="select"
              :options="colaboradores.map(c => ({ value: c.id, label: c.nombre_completo }))" />
            <FormField label="Área" v-model="form.area" :error="errors.area?.[0]" />
            <FormField label="Tema de capacitación, taller, curso o diplomado" v-model="form.tema" :required="true" :error="errors.tema?.[0]" />
            <FormField label="Área de formación" v-model="form.categoria_id" type="select"
              :options="catalogos.categorias.map(c => ({ value: c.id, label: c.nombre }))" />
            <FormField label="Competencias a mejorar" v-model="form.competencias" type="textarea" :required="!editingItem" :error="errors.competencias?.[0]" />
            <FormField label="Dirigido a (nombre)" v-model="form.dirigido_a" :required="!editingItem" :error="errors.dirigido_a?.[0]" />
            <FormField label="Grupo" type="select" v-model="form.grupo" :required="!editingItem" :options="gruposDiagnostico.map(g => ({ value: g, label: g }))" :error="errors.grupo?.[0]" />
            <label>Duración promedio (horas)<input class="block w-full rounded border p-2" v-model="form.duracion_horas" :required="!editingItem" type="number" min="0.01" max="99999.99" step="0.01"><small>{{ errors.duracion_horas?.[0] }}</small></label>
            <FormField label="Prioridad" v-model="form.prioridad" type="select"
              :options="catalogos.prioridades.map(p => ({ value: p, label: p.charAt(0).toUpperCase() + p.slice(1) }))" :error="errors.prioridad?.[0]" />
            <FormField label="Fecha de solicitud" v-model="form.fecha" type="date" :required="true" :error="errors.fecha?.[0]" />
            <FormField label="Estado" v-model="form.estado" type="select"
              :options="catalogos.estados.map(e => ({ value: e, label: e.charAt(0).toUpperCase() + e.slice(1) }))" :error="errors.estado?.[0]" />
          </div>
          <FormField label="Justificación" v-model="form.justificacion" type="textarea" :error="errors.justificacion?.[0]" />

          <div class="flex justify-end gap-3 pt-4 border-t">
            <button type="button" @click="showForm = false" class="px-4 py-2 bg-gray-100 rounded-md">Cancelar</button>
            <button type="submit" :disabled="loading" class="px-4 py-2 bg-itcha-yellow text-gray-800 rounded-md font-semibold">{{ loading ? 'Guardando...' : 'Guardar' }}</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
