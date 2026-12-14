<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useInscripcionStore } from '@/stores/inscripcion'
import { useCapacitacionStore } from '@/stores/capacitacion'
import InscripcionForm from '@/components/forms/InscripcionForm.vue'
import AsistenciaForm from '@/components/forms/AsistenciaForm.vue'
import DataTable from '@/components/data/DataTable.vue'
import { useToast } from '@/composables/useToast'
import api from '@/services/api'

const inscripcionStore = useInscripcionStore()
const capacitacionStore = useCapacitacionStore()
const colaboradoresDisponibles = ref([])
const { showToast } = useToast()

const route = useRoute()
const searchQuery = ref('')
const estadoFilter = ref('')
const capacitacionFilter = ref('')
const showAsistenciaForm = ref(false)
const showInscripcionForm = ref(false)
const selectedInscripcion = ref(null)

const fetch = async (page = 1) => {
  const params = {
    page,
    per_page: inscripcionStore.pagination.per_page,
  }
  if (searchQuery.value) params.search = searchQuery.value
  if (estadoFilter.value) params.estado = estadoFilter.value
  if (capacitacionFilter.value) params.capacitacion_id = capacitacionFilter.value
  try {
    await inscripcionStore.fetch(params)
  } catch (error) {
    showToast(error.message || 'No se pudieron cargar las inscripciones', 'error')
  }
}

const handlePerPageChange = (perPage) => {
  inscripcionStore.pagination.per_page = perPage
  fetch(1)
}

onMounted(() => {
  capacitacionStore.fetch({ per_page: 100 }).catch((error) => {
    showToast(error.message || 'No se pudieron cargar las capacitaciones', 'error')
  })
  api.get('/reportes/colaboradores', { params: { activos: true } })
    .then(({ data }) => {
      colaboradoresDisponibles.value = data.data.map(colaborador => ({
        ...colaborador,
        activo: true,
        nombre_completo: [colaborador.nombre, colaborador.apellidos].filter(Boolean).join(' '),
      }))
    })
    .catch(() => showToast('No se pudieron cargar los colaboradores', 'error'))
  fetch()
  if (route.query.nueva === '1') showInscripcionForm.value = true
})

const handleSearch = (q) => {
  searchQuery.value = q
  fetch(1)
}

const handlePageChange = (page) => {
  fetch(page)
}

const handleDelete = async (item) => {
  if (!confirm('¿Está seguro de eliminar esta inscripción?')) return
  try {
    await inscripcionStore.destroy(item.id)
    fetch()
    showToast('Inscripción eliminada', 'info')
  } catch (error) {
    showToast(error.message || 'Error', 'error')
  }
}

const abrirAsistencia = (item) => {
  selectedInscripcion.value = { ...item }
  showAsistenciaForm.value = true
}

const handleAsistenciaSaved = async () => {
  showAsistenciaForm.value = false
  selectedInscripcion.value = null
  await fetch()
}

const handleInscripcionSaved = async () => {
  showInscripcionForm.value = false
  selectedInscripcion.value = null
  await fetch()
}

const estados = { pendiente: 'En espera', asistiendo: 'En proceso', completado: 'Completado', cancelado: 'Cancelado' }

const headers = [
  { key: 'capacitacion', label: 'Capacitación' },
  { key: 'colaborador', label: 'Colaborador' },
  { key: 'fecha', label: 'Fecha de inscripción' },
  { key: 'fecha_finalizacion', label: 'Finalización real' },
  { key: 'horas', label: 'Horas' },
  { key: 'estado', label: 'Estado' },
  { key: 'evidencias_count', label: 'Evidencias' },
  { key: 'diplomas_count', label: 'Diplomas' },
]
</script>

<template>
  <div class="space-y-4">
    <div class="responsive-page-heading flex justify-between items-center">
      <h1 class="text-2xl font-bold text-gray-900">Inscripciones</h1>
      <button
        @click="selectedInscripcion = null; showInscripcionForm = true"
        class="px-4 py-2 bg-itcha-yellow text-gray-800 rounded-md font-semibold hover:bg-yellow-400 transition-colors"
      >
        + Nueva Inscripción
      </button>
    </div>

    <div class="responsive-filter-row flex flex-wrap gap-4 mb-4">
      <select
        v-model="capacitacionFilter"
        @change="fetch(1)"
        class="px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-itcha-yellow"
      >
        <option value="">Todas las capacitaciones</option>
        <option v-for="c in capacitacionStore.capacitaciones" :key="c.id" :value="c.id">
          {{ c.nombre }}
        </option>
      </select>

      <select
        v-model="estadoFilter"
        @change="fetch(1)"
        class="px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-itcha-yellow"
      >
        <option value="">Todos los estados</option>
        <option v-for="(label, estado) in estados" :key="estado" :value="estado">{{ label }}</option>
      </select>
    </div>

    <DataTable
      :headers="headers"
      :items="inscripcionStore.inscripciones"
      :loading="inscripcionStore.loading"
      :searchable="true"
      :server-pagination="true"
      :pagination="inscripcionStore.pagination"
      @search="handleSearch"
      @page-change="handlePageChange"
      @per-page-change="handlePerPageChange"
    >
      <template #capacitacion="{ item }">
        <div>
          <p class="font-medium text-gray-900">{{ item.capacitacion?.nombre }}</p>
          <p class="text-xs text-gray-500">{{ item.capacitacion?.categoria?.nombre }}</p>
        </div>
      </template>
      <template #colaborador="{ item }">
        {{ item.colaborador?.nombre_completo }}
      </template>
      <template #fecha_finalizacion="{ item }">
        {{ item.fecha_finalizacion?.split('-').reverse().join('/') || '—' }}
      </template>
      <template #estado="{ item }">
        <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800 capitalize">
          {{ estados[item.estado] || item.estado }}
        </span>
      </template>
      <template #actions="{ item }">
        <button @click="selectedInscripcion = item; showInscripcionForm = true" class="text-blue-600 hover:text-blue-800">Editar</button>
        <button @click="abrirAsistencia(item)" class="text-blue-600 hover:text-blue-800">Asistencia</button>
        <button @click="handleDelete(item)" class="text-red-600 hover:text-red-800">Eliminar</button>
      </template>
    </DataTable>

    <InscripcionForm
      v-if="showInscripcionForm"
      :inscripcion="selectedInscripcion"
      :capacitaciones="capacitacionStore.capacitaciones"
      :colaboradores="colaboradoresDisponibles"
      @saved="handleInscripcionSaved"
      @cancel="showInscripcionForm = false"
    />

    <AsistenciaForm
      v-if="showAsistenciaForm && selectedInscripcion"
      :inscripcion="selectedInscripcion"
      @saved="handleAsistenciaSaved"
      @cancel="showAsistenciaForm = false; selectedInscripcion = null"
    />
  </div>
</template>
