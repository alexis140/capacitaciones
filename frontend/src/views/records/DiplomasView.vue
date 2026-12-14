<script setup>
import { ref, reactive, onMounted } from 'vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'
import DataTable from '@/components/data/DataTable.vue'
import { hasDocumentFile, openProtectedFile } from '@/services/files'
import DiplomaForm from '@/components/forms/DiplomaForm.vue'

const { showToast } = useToast()
const loading = ref(false)
const diplomas = ref([])
const pagination = ref({ current_page: 1, per_page: 15, total: 0, last_page: 1 })
const searchQuery = ref('')
const editingDiploma = ref(null)
const showUpload = ref(false)
const colaboradores = ref([])
const capacitaciones = ref([])
const filters = reactive({ colaborador_id: '', capacitacion_id: '', tipo: '', fecha_desde: '', fecha_hasta: '' })

const fetch = async (page = 1) => {
  loading.value = true
  const params = { page, per_page: pagination.value.per_page }
  if (searchQuery.value) params.search = searchQuery.value
  Object.entries(filters).forEach(([key, value]) => { if (value) params[key] = value })
  try {
    const response = await api.get('/diplomas', { params })
    const resource = response.data.data
    const meta = response.data.meta || resource?.meta
    diplomas.value = resource?.data || resource || []
    if (meta) pagination.value = {
      current_page: meta.current_page,
      per_page: meta.per_page,
      total: meta.total,
      last_page: meta.last_page,
    }
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudieron cargar los diplomas', 'error')
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  const [colaboradoresResponse, capacitacionesResponse] = await Promise.allSettled([
    api.get('/colaboradores', { params: { per_page: 100 } }),
    api.get('/capacitaciones', { params: { per_page: 100 } }),
  ])
  if (colaboradoresResponse.status === 'fulfilled') {
    const data = colaboradoresResponse.value.data.data
    colaboradores.value = data?.data || data || []
  }
  if (capacitacionesResponse.status === 'fulfilled') {
    const data = capacitacionesResponse.value.data.data
    capacitaciones.value = data?.data || data || []
  }
  await fetch()
})

const handleSearch = (q) => {
  searchQuery.value = q
  fetch(1)
}

const handlePerPageChange = (perPage) => {
  pagination.value.per_page = perPage
  fetch(1)
}

const download = async (item, preview = false) => {
  try {
    await openProtectedFile(`/diplomas/${item.id}/download`, item.archivo?.split('/').pop() || 'diploma', preview)
  } catch (error) {
    showToast(error.message || 'No se pudo abrir el archivo', 'error')
  }
}

const view = (item) => download(item, true)

const handleSaved = async () => {
  showUpload.value = false
  editingDiploma.value = null
  await fetch(1)
}

const edit = (item) => {
  editingDiploma.value = item
  showUpload.value = true
}

const remove = async (item) => {
  if (!confirm(`¿Eliminar el diploma de ${item.colaborador?.nombre_completo || 'este colaborador'}?`)) return
  try {
    await api.delete(`/diplomas/${item.id}`)
    showToast('Diploma eliminado correctamente', 'success')
    await fetch()
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudo eliminar el diploma', 'error')
  }
}

const headers = [
  { key: 'colaborador', label: 'Colaborador' },
  { key: 'capacitacion', label: 'Capacitación' },
  { key: 'tipo', label: 'Tipo' },
  { key: 'fecha_recepcion', label: 'Fecha Recepción' },
]
</script>

<template>
  <div class="space-y-4">
    <div class="responsive-page-heading flex justify-between items-center">
      <h1 class="text-2xl font-bold text-gray-900">Diplomas y Certificados</h1>
      <button @click="showUpload = true" class="px-4 py-2 bg-itcha-yellow text-gray-800 rounded-md font-semibold hover:bg-yellow-400">
        + Subir Diploma
      </button>
    </div>

    <div class="grid grid-cols-1 gap-3 rounded-lg border border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
      <select v-model="filters.colaborador_id" class="rounded-md border border-gray-300 px-3 py-2">
        <option value="">Todos los colaboradores</option>
        <option v-for="colaborador in colaboradores" :key="colaborador.id" :value="colaborador.id">{{ colaborador.nombre_completo }}</option>
      </select>
      <select v-model="filters.capacitacion_id" class="rounded-md border border-gray-300 px-3 py-2">
        <option value="">Todas las capacitaciones</option>
        <option v-for="capacitacion in capacitaciones" :key="capacitacion.id" :value="capacitacion.id">{{ capacitacion.nombre }}</option>
      </select>
      <select v-model="filters.tipo" class="rounded-md border border-gray-300 px-3 py-2">
        <option value="">Todos los tipos</option>
        <option value="diploma">Diploma</option>
        <option value="certificado">Certificado</option>
      </select>
      <input v-model="filters.fecha_desde" type="date" aria-label="Fecha desde" class="rounded-md border border-gray-300 px-3 py-2" />
      <div class="flex gap-2">
        <input v-model="filters.fecha_hasta" type="date" aria-label="Fecha hasta" class="min-w-0 flex-1 rounded-md border border-gray-300 px-3 py-2" />
        <button @click="fetch(1)" class="rounded-md bg-itcha-yellow px-3 py-2 font-semibold">Filtrar</button>
      </div>
    </div>

    <DataTable
      :headers="headers"
      :items="diplomas"
      :loading="loading"
      :searchable="true"
      :server-pagination="true"
      :pagination="pagination"
      @search="handleSearch"
      @page-change="fetch"
      @per-page-change="handlePerPageChange"
    >
      <template #colaborador="{ item }">
        {{ item.colaborador?.nombre_completo || '-' }}
      </template>
      <template #capacitacion="{ item }">
        {{ item.capacitacion?.nombre || '-' }}
      </template>
      <template #actions="{ item }">
        <template v-if="hasDocumentFile(item.archivo)">
          <button @click="view(item)" class="text-blue-600 hover:text-blue-800 mr-2">Ver</button>
          <button @click="download(item)" class="text-green-600 hover:text-green-800 mr-2">Descargar</button>
        </template>
        <span v-else class="mr-2 text-gray-600">Archivo pendiente</span>
        <button @click="edit(item)" class="text-amber-600 hover:text-amber-800 mr-2">{{ hasDocumentFile(item.archivo) ? 'Editar' : 'Adjuntar original' }}</button>
        <button @click="remove(item)" class="text-red-600 hover:text-red-800">Eliminar</button>
      </template>
    </DataTable>

    <DiplomaForm
      v-if="showUpload"
      :diploma="editingDiploma"
      @saved="handleSaved"
      @cancel="showUpload = false; editingDiploma = null"
    />
  </div>
</template>
