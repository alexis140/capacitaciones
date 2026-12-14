<script setup>
import { onMounted, ref } from 'vue'
import DataTable from '@/components/data/DataTable.vue'
import { useToast } from '@/composables/useToast'
import api from '@/services/api'
import { fechaLocal } from '@/services/diagnosticos'
import { useAuthStore } from '@/stores/auth'

const props = defineProps({ administracion: Boolean })
const auth = useAuthStore()
const { showToast } = useToast()
const inicial = () => ({ capacitacion: '', fecha: fechaLocal(), horas: '' })
const form = ref(inicial())
const items = ref([])
const pagination = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const loading = ref(true)
const saving = ref(false)
const loadError = ref('')
const formError = ref('')
const headers = [
  { key: 'nombre_colaborador', label: 'Colaborador' },
  { key: 'capacitacion', label: 'Capacitación' },
  { key: 'fecha', label: 'Fecha' },
  { key: 'horas', label: 'Total de horas' },
]

async function load(page = 1, perPage = pagination.value.per_page) {
  loading.value = true
  loadError.value = ''
  try {
    const { data: { data } } = await api.get('/registros-capacitacion', { params: { page, per_page: perPage } })
    const { data: registros, ...meta } = data
    items.value = registros
    pagination.value = meta
  } catch {
    loadError.value = 'No se pudieron cargar los registros de capacitación.'
  } finally {
    loading.value = false
  }
}

async function save() {
  if (saving.value) return
  saving.value = true
  formError.value = ''
  try {
    await api.post('/registros-capacitacion', form.value)
    form.value = inicial()
    showToast('Capacitación registrada', 'success')
    await load()
  } catch (error) {
    formError.value = error.response?.data?.message || 'No se pudo registrar la capacitación.'
  } finally {
    saving.value = false
  }
}

onMounted(() => load())
</script>

<template>
  <section class="space-y-4 rounded-xl bg-white p-4 shadow-sm sm:p-6">
    <h2 v-if="props.administracion" class="text-xl font-bold">Capacitaciones registradas por colaboradores</h2>
    <template v-else>
      <h2 class="text-lg font-semibold">Registrar una capacitación</h2>
      <form class="space-y-4" @submit.prevent="save">
        <fieldset :disabled="saving" class="grid gap-4 sm:grid-cols-2">
          <label>Nombre del colaborador
            <input :value="auth.nombreUsuario" readonly class="mt-1 block w-full rounded border bg-gray-50 p-2">
          </label>
          <label>Nombre de la capacitación
            <input v-model.trim="form.capacitacion" required maxlength="255" class="mt-1 block w-full rounded border p-2">
          </label>
          <label>Fecha de la capacitación
            <input v-model="form.fecha" required type="date" class="mt-1 block w-full rounded border p-2">
          </label>
          <label>Total de horas
            <input v-model="form.horas" required type="number" min="0.01" max="99999.99" step="0.01" class="mt-1 block w-full rounded border p-2">
          </label>
        </fieldset>
        <p v-if="formError" role="alert" class="text-red-700">{{ formError }}</p>
        <button type="submit" :disabled="saving" class="primary-button">{{ saving ? 'Guardando…' : 'Registrar capacitación' }}</button>
      </form>
      <h3 class="text-base font-semibold">Mis registros de capacitación</h3>
    </template>
    <p v-if="loadError" role="alert" class="text-red-700">
      {{ loadError }} <button type="button" class="underline" @click="load()">Reintentar</button>
    </p>
    <DataTable
      v-else
      :headers="headers"
      :items="items"
      :loading="loading"
      :show-actions="false"
      :server-pagination="true"
      :pagination="pagination"
      @page-change="load"
      @per-page-change="load(1, $event)"
    >
      <template #horas="{ item }">{{ Number(item.horas) }}</template>
    </DataTable>
  </section>
</template>
