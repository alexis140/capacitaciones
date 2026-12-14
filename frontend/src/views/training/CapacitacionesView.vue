<script setup>
import { ref, onMounted, watch, computed } from 'vue'
import { useRoute } from 'vue-router'
import { useCapacitacionStore } from '@/stores/capacitacion'
import { useAuthStore } from '@/stores/auth'
import DataTable from '@/components/data/DataTable.vue'
import RegistrosCapacitacionView from '@/views/training/RegistrosCapacitacionView.vue'
import ModalForm from '@/components/forms/ModalForm.vue'
import CapacitacionForm from '@/components/forms/CapacitacionForm.vue'
import { useToast } from '@/composables/useToast'

const store = useCapacitacionStore()
const authStore = useAuthStore()
const { showToast } = useToast()
const route = useRoute()

const searchQuery = ref('')
const estadoFilter = ref('')
const activoFilter = ref('1')
const showForm = ref(false)
const formSaving = ref(false)
const editingItem = ref(null)
const formRef = ref(null)

const fetch = (page = 1) => {
  const params = {
    page,
    per_page: store.pagination.per_page,
  }
  if (searchQuery.value) params.search = searchQuery.value
  if (estadoFilter.value) params.estado = estadoFilter.value
  params.activo = activoFilter.value === 'all' ? 'todos' : activoFilter.value
  store.fetch(params).catch((error) => {
    showToast(error.message || 'No se pudieron cargar las capacitaciones', 'error')
  })
}

onMounted(() => {
  estadoFilter.value = typeof route.query.estado === 'string' ? route.query.estado : ''
  if (authStore.isAdmin) {
    store.fetchCatalogos().catch((error) => {
      showToast(error.message || 'No se pudieron cargar los catálogos', 'error')
    })
  }
  fetch()
  if (authStore.isAdmin && route.query.nueva === '1') newItem()
})

watch(() => route.query.estado, (estado) => {
  estadoFilter.value = typeof estado === 'string' ? estado : ''
  fetch(1)
})

const handleSearch = (q) => {
  searchQuery.value = q
  fetch(1)
}

const handlePageChange = (page) => {
  fetch(page)
}

const handlePerPageChange = (perPage) => {
  store.pagination.per_page = perPage
  fetch(1)
}

const editItem = (item) => {
  editingItem.value = item
  showForm.value = true
}

const newItem = () => {
  editingItem.value = null
  showForm.value = true
}

const closeForm = () => {
  showForm.value = false
  editingItem.value = null
}

const handleSaved = () => {
  fetch()
  closeForm()
  showToast('Capacitación guardada correctamente', 'success')
}

const submitForm = () => formRef.value?.submit()

const handleDelete = async (item) => {
  if (!confirm(`¿Está seguro de desactivar "${item.nombre}"?`)) return
  try {
    await store.destroy(item.id)
    fetch()
    showToast('Capacitación desactivada', 'info')
  } catch (error) {
    showToast(error.message || 'Error', 'error')
  }
}

const handleActivate = async (item) => {
  try {
    await store.activate(item.id)
    fetch()
    showToast('Capacitación activada', 'success')
  } catch (error) {
    showToast(error.message || 'Error', 'error')
  }
}

const headers = computed(() => [
  { key: 'nombre', label: 'Nombre' },
  { key: 'categoria', label: 'Área de formación' },
  { key: 'tipo_formacion', label: 'Tipo' },
  { key: 'fecha_inicio', label: 'Fecha Inicio' },
  { key: 'horas', label: 'Horas' },
  { key: 'estado', label: 'Estado' },
  ...(authStore.isAdmin ? [{ key: 'activo', label: 'Activo' }] : []),
])
</script>

<template>
  <div class="space-y-4">
    <div class="responsive-page-heading flex justify-between items-center">
      <h1 class="text-2xl font-bold text-gray-900">Capacitaciones</h1>
      <RouterLink to="/capacitaciones#registros-colaboradores" class="text-sm font-semibold text-blue-700">
        Registros de colaboradores
      </RouterLink>
      <button
        v-if="authStore.isAdmin"
        @click="newItem"
        class="px-4 py-2 bg-itcha-yellow text-gray-800 rounded-md font-semibold hover:bg-yellow-400 transition-colors"
      >
        + Nueva Capacitación
      </button>
    </div>

    <div class="responsive-filter-row flex flex-wrap gap-4 mb-4">
      <select
        v-if="authStore.isAdmin"
        v-model="activoFilter"
        @change="fetch(1)"
        aria-label="Filtrar capacitaciones por activación"
        class="px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-itcha-yellow"
      >
        <option value="1">Capacitaciones activas</option>
        <option value="0">Capacitaciones inactivas</option>
        <option value="all">Todas las capacitaciones</option>
      </select>
      <select
        v-model="estadoFilter"
        @change="fetch(1)"
        class="px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-itcha-yellow"
      >
        <option value="">Todos los estados</option>
        <option value="faltante">Faltante</option>
        <option value="en_espera">En Espera</option>
        <option value="en_proceso">En Proceso</option>
        <option value="completo">Completo</option>
      </select>
    </div>

    <DataTable
      :headers="headers"
      :items="store.capacitaciones"
      :loading="store.loading || formSaving"
      :show-actions="authStore.isAdmin"
      :searchable="true"
      :server-pagination="true"
      :pagination="store.pagination"
      @search="handleSearch"
      @page-change="handlePageChange"
      @per-page-change="handlePerPageChange"
    >
      <template #categoria="{ item }">
        {{ item.categoria?.nombre || '—' }}
        <span v-if="item.area_formacion_detalle" class="text-gray-500"> — {{ item.area_formacion_detalle }}</span>
      </template>
      <template #tipo_formacion="{ item }">{{ item.tipo_formacion?.nombre || '—' }}</template>
      <template #estado="{ item }">
        <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800 capitalize">
          {{ { faltante: 'Faltante', en_espera: 'En espera', en_proceso: 'En proceso', completo: 'Completa' }[item.estado] || 'Sin estado' }}
        </span>
      </template>
      <template #activo="{ item }">
        <span :class="item.activo ? 'text-green-600' : 'text-red-600'">
          {{ item.activo ? 'Activo' : 'Inactivo' }}
        </span>
      </template>
      <template #actions="{ item }">
        <button @click="editItem(item)" class="text-blue-600 hover:text-blue-800 mr-2">Editar</button>
        <button
          v-if="item.activo"
          @click="handleDelete(item)"
          class="text-red-600 hover:text-red-800"
        >Desactivar</button>
        <button
          v-else
          @click="handleActivate(item)"
          class="text-green-600 hover:text-green-800"
        >Activar</button>
      </template>
    </DataTable>
    <RegistrosCapacitacionView id="registros-colaboradores" administracion class="scroll-mt-24" />

    <ModalForm
      v-if="showForm"
      :title="editingItem ? 'Editar Capacitación' : 'Nueva Capacitación'"
      :loading="formSaving"
      @cancel="closeForm"
      @submit="submitForm"
    >
      <CapacitacionForm
        ref="formRef"
        v-if="showForm"
        :item="editingItem"
        :catalogos="store.catalogos"
        @loading="formSaving = $event"
        @saved="handleSaved"
        @cancel="closeForm"
      />
    </ModalForm>
  </div>
</template>
