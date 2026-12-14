<script setup>
import { onMounted, ref } from 'vue'
import api from '@/services/api'
import { hasDocumentFile, openProtectedFile } from '@/services/files'
import { useToast } from '@/composables/useToast'
import DataTable from '@/components/data/DataTable.vue'
import EvidenciaUploadForm from '@/components/forms/EvidenciaUploadForm.vue'

const { showToast } = useToast()
const loading = ref(false)
const evidencias = ref([])
const pagination = ref({ current_page: 1, per_page: 15, total: 0, last_page: 1 })
const searchQuery = ref('')
const showUpload = ref(false)
const attaching = ref(false)

const fetch = async (page = 1) => {
  loading.value = true
  const params = { page, per_page: pagination.value.per_page }
  if (searchQuery.value) params.search = searchQuery.value

  try {
    const response = await api.get('/evidencias', { params })
    const resource = response.data.data
    const meta = response.data.meta || resource?.meta
    evidencias.value = resource?.data || resource || []
    if (meta) pagination.value = {
      current_page: meta.current_page,
      per_page: meta.per_page,
      total: meta.total,
      last_page: meta.last_page,
    }
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudieron cargar las evidencias', 'error')
  } finally {
    loading.value = false
  }
}

onMounted(() => fetch())

const handleSearch = (query) => {
  searchQuery.value = query
  fetch(1)
}

const handlePerPageChange = (perPage) => {
  pagination.value.per_page = perPage
  fetch(1)
}

const download = async (item, preview = false) => {
  try {
    await openProtectedFile(`/evidencias/${item.id}/download`, item.archivo?.split('/').pop() || 'evidencia', preview)
  } catch (error) {
    showToast(error.message || 'No se pudo abrir el archivo', 'error')
  }
}

const view = (item) => download(item, true)

const attach = async (item, event) => {
  const input = event.target
  const file = input.files?.[0]
  if (!file || attaching.value) return

  attaching.value = true
  const body = new FormData()
  body.append('archivo', file)
  try {
    await api.post(`/evidencias/${item.id}/archivo`, body)
    showToast('Archivo adjuntado', 'success')
    await fetch(pagination.value.current_page)
  } catch (error) {
    showToast(error.response?.data?.errors?.archivo?.[0] || error.response?.data?.message || 'No se pudo adjuntar el archivo', 'error')
  } finally {
    input.value = ''
    attaching.value = false
  }
}

const handleSaved = async () => {
  showUpload.value = false
  await fetch(1)
}

const headers = [
  { key: 'colaborador', label: 'Colaborador' },
  { key: 'capacitacion', label: 'Capacitación' },
  { key: 'tipo', label: 'Tipo' },
  { key: 'descripcion', label: 'Descripción' },
  { key: 'fecha_subida', label: 'Fecha Subida' },
]
</script>

<template>
  <div class="space-y-4">
    <div class="responsive-page-heading flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Evidencias</h1>
      <button class="rounded-md bg-itcha-yellow px-4 py-2 font-semibold text-gray-800 hover:bg-yellow-400" @click="showUpload = true">
        + Subir Evidencia
      </button>
    </div>

    <DataTable
      :headers="headers"
      :items="evidencias"
      :loading="loading"
      :searchable="true"
      :server-pagination="true"
      :pagination="pagination"
      @search="handleSearch"
      @page-change="fetch"
      @per-page-change="handlePerPageChange"
    >
      <template #colaborador="{ item }">{{ item.colaborador?.nombre_completo || '—' }}</template>
      <template #capacitacion="{ item }">{{ item.capacitacion?.nombre || '—' }}</template>
      <template #actions="{ item }">
        <template v-if="hasDocumentFile(item.archivo)">
          <button class="mr-2 text-blue-600 hover:text-blue-800" @click="view(item)">Ver</button>
          <button class="text-green-600 hover:text-green-800" @click="download(item)">Descargar</button>
        </template>
        <div v-else class="space-y-1">
          <p class="text-gray-600">Archivo pendiente</p>
          <label class="block text-sm text-blue-700">
            Adjuntar original
            <input type="file" class="block max-w-52" accept=".pdf,.jpg,.jpeg,.png,.mp4,.avi,.mov" :disabled="attaching" @change="attach(item, $event)">
          </label>
        </div>
      </template>
    </DataTable>

    <EvidenciaUploadForm v-if="showUpload" @saved="handleSaved" @cancel="showUpload = false" />
  </div>
</template>
