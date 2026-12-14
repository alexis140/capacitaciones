<script setup>
import { ref, onMounted, reactive } from 'vue'
import api from '@/services/api'
import DataTable from '@/components/data/DataTable.vue'
import { useToast } from '@/composables/useToast'

const { showToast } = useToast()
const loading = ref(false)
const usuarios = ref([])
const pagination = ref({
  current_page: 1,
  per_page: 15,
  total: 0,
  last_page: 1,
})
const searchQuery = ref('')
const showForm = ref(false)
const editingItem = ref(null)
const errors = ref({})

const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  rol: 'usuario',
  activo: true,
})

const fetch = (page = 1) => {
  loading.value = true
  const params = { page, per_page: pagination.value.per_page }
  if (searchQuery.value) params.search = searchQuery.value
  api.get('/usuarios', { params })
    .then(r => {
      const resource = r.data.data
      usuarios.value = Array.isArray(resource) ? resource : resource?.data || []
      const meta = r.data.meta || resource?.meta
      if (meta) {
        pagination.value = {
          current_page: meta.current_page,
          per_page: meta.per_page,
          total: meta.total,
          last_page: meta.last_page,
        }
      }
    })
    .catch((error) => showToast(error.response?.data?.message || 'No se pudieron cargar los usuarios', 'error'))
    .finally(() => { loading.value = false })
}

onMounted(() => fetch())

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
  errors.value = {}
  editingItem.value = { ...item }
  Object.assign(form, item)
  form.password = ''
  form.password_confirmation = ''
  showForm.value = true
}

const newItem = () => {
  errors.value = {}
  editingItem.value = null
  Object.assign(form, {
    name: '', email: '', password: '', password_confirmation: '',
    rol: 'usuario', activo: true,
  })
  showForm.value = true
}

const closeForm = () => {
  showForm.value = false
  editingItem.value = null
}

const submit = async () => {
  loading.value = true
  errors.value = {}
  try {
    if (editingItem.value) {
      await api.put(`/usuarios/${editingItem.value.id}`, form)
      showToast('Usuario actualizado', 'success')
    } else {
      await api.post('/usuarios', form)
      showToast('Usuario creado', 'success')
    }
    fetch()
    closeForm()
  } catch (error) {
    errors.value = error.response?.data?.errors || {}
    showToast(error.response?.data?.message || 'Error', 'error')
  } finally {
    loading.value = false
  }
}

const toggleActivo = async (item) => {
  if (item.rol === 'admin') return
  try {
    if (item.activo) {
      await api.delete(`/usuarios/${item.id}`)
      showToast('Usuario desactivado', 'info')
    } else {
      await api.post(`/usuarios/${item.id}/activate`)
      showToast('Usuario activado', 'success')
    }
    fetch()
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudo cambiar el estado del usuario', 'error')
  }
}

const changeRol = async (item) => {
  const newRol = item.rol === 'admin' ? 'usuario' : 'admin'
  try {
    await api.post(`/usuarios/${item.id}/change-rol`, { rol: newRol })
    showToast('Rol actualizado', 'success')
    fetch()
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudo cambiar el rol del usuario', 'error')
  }
}

const headers = [
  { key: 'name', label: 'Nombre' },
  { key: 'email', label: 'Correo' },
  { key: 'rol', label: 'Rol' },
  { key: 'activo', label: 'Estado' },
]
</script>

<template>
  <div class="space-y-4">
    <div class="responsive-page-heading flex justify-between items-center">
      <h1 class="text-2xl font-bold text-gray-900">Usuarios</h1>
      <button
        @click="newItem"
        class="px-4 py-2 bg-itcha-yellow text-gray-800 rounded-md font-semibold hover:bg-yellow-400 transition-colors"
      >
        + Nuevo Usuario
      </button>
    </div>

    <DataTable
      :headers="headers"
      :items="usuarios"
      :loading="loading"
      :searchable="true"
      :server-pagination="true"
      :pagination="pagination"
      @search="handleSearch"
      @page-change="handlePageChange"
      @per-page-change="handlePerPageChange"
    >
      <template #rol="{ item }">
        <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800 capitalize">
          {{ item.rol }}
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
          v-if="item.rol !== 'admin'"
          @click="toggleActivo(item)"
          :class="item.activo ? 'text-red-600 hover:text-red-800' : 'text-green-600 hover:text-green-800'"
        >
          {{ item.activo ? 'Desactivar' : 'Activar' }}
        </button>
      </template>
    </DataTable>

    <ModalForm
      v-if="showForm"
      :title="editingItem ? 'Editar Usuario' : 'Nuevo Usuario'"
      :loading="loading"
      @cancel="closeForm"
      @submit="submit"
    >
      <form @submit.prevent="submit" class="space-y-4">
        <FormField label="Nombre" v-model="form.name" :required="true" :error="errors.name?.[0]" />
        <FormField label="Correo institucional (@itcha.edu.sv)" v-model="form.email" type="email" placeholder="nombre@itcha.edu.sv" :required="true" :error="errors.email?.[0]" />
        <FormField label="Contraseña" v-model="form.password" type="password" placeholder="Dejar vacío para no cambiar" :required="!editingItem" :error="errors.password?.[0]" />
        <FormField label="Confirmar Contraseña" v-model="form.password_confirmation" type="password" :required="!editingItem" />
        <FormField label="Rol" v-model="form.rol" type="select" :options="[
          { value: 'admin', label: 'Administrador' },
          { value: 'usuario', label: 'Usuario' }
        ]" :required="true" :error="errors.rol?.[0]" />
        <div class="flex items-center mt-4">
          <input v-model="form.activo" type="checkbox" id="activo" class="h-4 w-4 rounded text-itcha-yellow focus:ring-itcha-yellow" />
          <label for="activo" class="ml-2 text-sm text-gray-700">Usuario activo</label>
        </div>
      </form>
    </ModalForm>
  </div>
</template>

<script>
import FormField from '@/components/forms/FormField.vue'
import ModalForm from '@/components/forms/ModalForm.vue'
export default {
  components: { FormField, ModalForm }
}
</script>
