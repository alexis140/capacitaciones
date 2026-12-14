<script setup>
import { ref, onMounted } from 'vue'
import { useColaboradorStore } from '@/stores/colaborador'
import DataTable from '@/components/data/DataTable.vue'
import ModalForm from '@/components/forms/ModalForm.vue'
import ColaboradorForm from '@/components/forms/ColaboradorForm.vue'
import { useToast } from '@/composables/useToast'

const store = useColaboradorStore()
const { showToast } = useToast()

const searchQuery = ref('')
const activoFilter = ref('1')
const showForm = ref(false)
const formSaving = ref(false)
const editingItem = ref(null)
const formRef = ref(null)

const fetch = async (page = 1) => {
  const params = {
    page,
    per_page: store.pagination.per_page,
  }
  if (searchQuery.value) params.search = searchQuery.value
  params.activo = activoFilter.value === 'all' ? 'todos' : activoFilter.value
  try {
    await store.fetch(params)
  } catch (error) {
    showToast(error.message || 'No se pudieron cargar los colaboradores', 'error')
  }
}

onMounted(() => {
  fetch()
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
  editingItem.value = { ...item }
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
  showToast('Colaborador guardado correctamente', 'success')
}

const submitForm = () => formRef.value?.submit()

const handleDelete = async (item) => {
  if (!confirm(`¿Está seguro de desactivar a "${item.nombre_completo}"?`)) return
  try {
    await store.destroy(item.id)
    await fetch()
    showToast('Colaborador desactivado', 'info')
  } catch (error) {
    showToast(error.message || 'Error', 'error')
  }
}

const handleActivate = async (item) => {
  try {
    await store.activate(item.id)
    await fetch()
    showToast('Colaborador activado', 'success')
  } catch (error) {
    showToast(error.message || 'Error', 'error')
  }
}

const headers = [
  { key: 'nombre_completo', label: 'Nombre' },
  { key: 'correo', label: 'Correo' },
  { key: 'cargo', label: 'Cargo' },
  { key: 'area', label: 'Área' },
]
</script>

<template>
  <div class="space-y-4">
    <div class="responsive-page-heading flex justify-between items-center">
      <h1 class="text-2xl font-bold text-gray-900">Colaboradores</h1>
      <button
        @click="newItem"
        class="px-4 py-2 bg-itcha-yellow text-gray-800 rounded-md font-semibold hover:bg-yellow-400 transition-colors"
      >
        + Nuevo Colaborador
      </button>
    </div>

    <label class="flex w-fit items-center gap-2 text-sm text-gray-700">
      Mostrar
      <select v-model="activoFilter" @change="fetch(1)" class="rounded-md border border-gray-300 px-3 py-2">
        <option value="1">Activos</option>
        <option value="0">Inactivos</option>
        <option value="all">Todos</option>
      </select>
    </label>

    <DataTable
      :headers="headers"
      :items="store.colaboradores"
      :loading="store.loading || formSaving"
      :searchable="true"
      :server-pagination="true"
      :pagination="store.pagination"
      @search="handleSearch"
      @page-change="handlePageChange"
      @per-page-change="handlePerPageChange"
    >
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

    <ModalForm
      v-if="showForm"
      :title="editingItem ? 'Editar Colaborador' : 'Nuevo Colaborador'"
      :loading="store.loading"
      @cancel="closeForm"
      @submit="submitForm"
    >
      <ColaboradorForm
        ref="formRef"
        v-if="showForm"
        :item="editingItem"
        @loading="formSaving = $event"
        @saved="handleSaved"
        @cancel="closeForm"
      />
    </ModalForm>
  </div>
</template>
