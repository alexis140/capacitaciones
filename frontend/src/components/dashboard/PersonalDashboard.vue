<script setup>
import { RouterLink } from 'vue-router'
import { ref } from 'vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'
const emit = defineEmits(['refresh'])
const busy = ref(false)
const { showToast } = useToast()
const horasEditadas = ref({})
const formatDate = date => date?.split('-').reverse().join('/') || '—'
const porcentaje = item => item.estado === 'completado' ? 100
  : item.horas_programadas > 0 ? Math.min(100, Math.round(item.horas / item.horas_programadas * 100)) : 0

async function cambiar(item, accion, horas) {
  if (busy.value) return
  busy.value = true
  try { await api.post(`/docente/inscripciones/${item.id}/progreso`, { accion, horas }); showToast('Estado actualizado','success'); emit('refresh') }
  catch(e) { showToast(e.response?.data?.message || 'No se pudo actualizar','error') }
  finally { busy.value = false }
}
defineProps({ data: { type: Object, required: true } })
const labels = { pendiente: 'En espera', asistiendo: 'En proceso', completado: 'Completada', cancelado: 'Cancelada' }
const colors = { pendiente: 'en_espera', asistiendo: 'en_proceso', completado: 'completo', cancelado: 'faltante' }
</script>

<template>
  <div class="personal-dashboard">
    <div class="overview-strip"><div><span class="eyebrow">MI FORMACIÓN</span><h2>Progreso de mis capacitaciones</h2><p>Consulta tus inscripciones y las horas registradas en tu formación.</p></div><div class="hours-highlight"><strong>{{ data.resumen.horas }}</strong><span>horas registradas</span></div></div>
    <div class="summary-grid">
      <article v-for="(label, key) in { inscripciones: 'Mis inscripciones', en_espera: 'En espera', en_proceso: 'En proceso', completadas: 'Completadas' }" :key="key" class="personal-stat"><span>{{ label }}</span><strong>{{ data.resumen[key] }}</strong></article>
    </div>
    <article class="panel table-panel">
      <div class="panel-title-row"><h2>Mis capacitaciones</h2><RouterLink to="/mis-evidencias" class="text-sm text-blue-700">Mis evidencias</RouterLink><RouterLink to="/mis-diplomas" class="text-sm text-green-700">Mis diplomas</RouterLink></div>
      <div v-if="data.mis_capacitaciones.length" class="table-scroll">
        <table class="training-progress-table" role="table">
          <thead>
            <tr>
              <th>Capacitación</th>
              <th>Período programado</th>
              <th>Finalización real</th>
              <th>Horas y avance</th>
              <th>Estado</th>
              <th>Documentos</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in data.mis_capacitaciones" :key="item.id">
              <td data-label="Capacitación">
                <strong>{{ item.nombre }}</strong>
                <p class="text-gray-500">{{ item.categoria }}</p>
              </td>
              <td data-label="Período programado">
                <span>{{ formatDate(item.fecha_inicio) }} – {{ formatDate(item.fecha_fin_programada) }}</span>
              </td>
              <td data-label="Finalización real">{{ formatDate(item.fecha_finalizacion) }}</td>
              <td data-label="Horas y avance">
                <span v-if="item.estado === 'completado'">{{ item.horas }} horas totales</span>
                <span v-else>{{ item.horas }} / {{ item.horas_programadas }} horas</span>
                <div>{{ porcentaje(item) }} %</div>
                <progress class="w-full min-w-20" :value="porcentaje(item)" max="100" aria-label="Avance de la capacitación"></progress>
                <form v-if="item.estado === 'asistiendo'" class="mt-2 flex flex-wrap items-end gap-2"
                  @submit.prevent="cambiar(item, 'registrar_horas', horasEditadas[item.id] ?? item.horas)">
                  <label class="text-sm">Horas acumuladas
                    <input type="number" min="0" :max="item.horas_programadas" required
                      :value="horasEditadas[item.id] ?? item.horas"
                      @input="horasEditadas[item.id] = $event.target.value"
                      class="block w-24 rounded border p-1">
                  </label>
                  <button class="rounded border px-2 py-1" :disabled="busy">Guardar</button>
                </form>
              </td>
              <td data-label="Estado">
                <span class="state-pill" :class="`state-${colors[item.estado]}`">{{ labels[item.estado] }}</span>
              </td>
              <td data-label="Documentos">{{ item.diplomas }} diplomas / {{ item.evidencias }} evidencias</td>
              <td data-label="Acciones">
                <div class="flex flex-wrap items-center gap-2">
                  <button v-if="item.estado === 'pendiente'" :disabled="busy"
                    class="rounded bg-blue-700 px-3 py-2 text-white" @click="cambiar(item, 'iniciar')">Iniciar</button>
                  <RouterLink v-if="item.estado === 'asistiendo'" :to="{ path: '/mis-evidencias', query: { inscripcion: item.id } }"
                    class="text-blue-700">Subir evidencia</RouterLink>
                  <RouterLink v-if="item.estado === 'completado'" :to="{ path: '/mis-diplomas', query: { inscripcion: item.id } }"
                    class="text-green-700">Subir diploma</RouterLink>
                  <button v-if="item.estado === 'asistiendo'" :disabled="busy || !item.evidencias"
                    class="rounded bg-green-700 px-3 py-2 text-white disabled:opacity-40"
                    @click="cambiar(item, 'finalizar')">Finalizar</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="table-empty"><div><strong>Aún no tienes inscripciones.</strong><p>Cuando se registre una capacitación a tu nombre, aparecerá aquí.</p></div></div>
    </article>
  </div>
</template>
