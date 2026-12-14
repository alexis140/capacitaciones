<script setup>
import { computed, defineAsyncComponent, onMounted, onUnmounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import api from '@/services/api'
import AppIcon from '@/components/AppIcon.vue'
import PersonalDashboard from '@/components/dashboard/PersonalDashboard.vue'
import RegistrosCapacitacionView from '@/views/training/RegistrosCapacitacionView.vue'
import { useAuthStore } from '@/stores/auth'

const Bar = defineAsyncComponent(() => import('@/components/dashboard/charts').then(charts => charts.Bar))
const Doughnut = defineAsyncComponent(() => import('@/components/dashboard/charts').then(charts => charts.Doughnut))

const authStore = useAuthStore()
const stats = ref(null)
const loading = ref(true)
const errorMessage = ref('')
const currentYear = new Date().getFullYear()

const estadoLabels = {
  faltante: 'Faltante',
  en_espera: 'En espera',
  en_proceso: 'En proceso',
  completo: 'Completo',
}
const estadoColors = ['#f0645d', '#f7c843', '#3489e8', '#34ad68']
const totalEstados = computed(() => Object.values(stats.value?.capacitaciones_por_estado || {}).reduce((total, value) => total + Number(value), 0))

const estadoChart = computed(() => {
  const rows = stats.value?.capacitaciones_por_estado || {}
  return {
    labels: Object.keys(estadoLabels).map(key => estadoLabels[key]),
    datasets: [{
      data: Object.keys(estadoLabels).map(key => Number(rows[key] || 0)),
      backgroundColor: estadoColors,
      borderWidth: 0,
      hoverOffset: 5,
    }],
  }
})

const areaChart = computed(() => {
  const rows = stats.value?.horas_por_area || []
  return {
    labels: rows.map(row => row.area),
    datasets: [{
      label: 'Horas registradas',
      data: rows.map(row => Number(row.horas || 0)),
      backgroundColor: ['#3989e9', '#f7c843', '#35ad68', '#8d5bd1', '#ef6b61'],
      borderRadius: 6,
      maxBarThickness: 52,
    }],
  }
})

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false }, tooltip: { intersect: false } },
}

const collaboratorRows = computed(() => {
  const counts = stats.value?.colaboradores_por_estado || {}
  const total = Number(stats.value?.estadisticas?.total_colaboradores || 0)
  return [
    { label: 'Completas', count: Number(counts.completado || 0), color: '#35ad68' },
    { label: 'En proceso', count: Number(counts.asistiendo || 0), color: '#3989e9' },
    { label: 'En espera', count: Number(counts.pendiente || 0), color: '#f7c843' },
    { label: 'Sin inscripción', count: Number(counts.sin_inscripcion || 0), color: '#ef6b61' },
  ].map(row => ({ ...row, percent: total ? Math.min(100, Math.round(row.count / total * 100)) : 0 }))
})

const formatDate = (date) => {
  if (!date) return '—'
  const parsed = new Date(`${date.slice(0, 10)}T12:00:00`)
  return Number.isNaN(parsed.getTime()) ? date : new Intl.DateTimeFormat('es-SV', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(parsed)
}

let dashboardRequest

const fetchDashboard = async (silent = false) => {
  dashboardRequest?.abort()
  const request = new AbortController()
  dashboardRequest = request
  if (!silent) loading.value = true
  errorMessage.value = ''
  try {
    const response = await api.get('/dashboard', { signal: request.signal, timeout: 90000 })
    stats.value = response.data?.data || null
    if (!stats.value) errorMessage.value = 'No se recibió información del panel.'
  } catch (error) {
    if (request.signal.aborted || (silent && stats.value)) return
    errorMessage.value = error.response?.data?.message || 'No se pudo conectar con el servidor. Revisa la conexión e inténtalo de nuevo.'
  } finally {
    if (dashboardRequest === request) {
      dashboardRequest = undefined
      loading.value = false
    }
  }
}

let timer
onMounted(() => {
  fetchDashboard()
  timer = setInterval(() => {
    if (!document.hidden && !dashboardRequest) fetchDashboard(true)
  }, 30000)
})
onUnmounted(() => {
  clearInterval(timer)
  dashboardRequest?.abort()
})
</script>


<template>
  <section class="dashboard-page">
    <div class="dashboard-heading">
      <div><span class="eyebrow">CAPACITACIONES ITCHA</span><h1>{{ authStore.isAdmin ? 'Panel de seguimiento' : 'Mi formación' }}</h1><p>{{ authStore.isAdmin ? 'Una mirada al avance de la formación de nuestro equipo.' : 'Tus capacitaciones y tu avance, en un solo lugar.' }}</p></div>
      <button class="refresh-button" :disabled="loading" @click="fetchDashboard"><AppIcon name="refresh" /> Actualizar</button>
    </div>
    <nav v-if="authStore.isAdmin" class="management-links dashboard-catalogs" aria-label="Catálogos de capacitación">
      <RouterLink to="/instituciones">
        <AppIcon name="home" />
        <div><strong>Instituciones facilitadoras</strong><span>Administrar las instituciones de capacitación</span></div>
        <AppIcon name="arrow" />
      </RouterLink>
      <RouterLink to="/facilitadores">
        <AppIcon name="users" />
        <div><strong>Facilitadores</strong><span>Administrar a quienes imparten las capacitaciones</span></div>
        <AppIcon name="arrow" />
      </RouterLink>
      <RouterLink to="/capacitaciones#registros-colaboradores">
        <AppIcon name="book" />
        <div><strong>Registros de capacitación</strong><span>Consulta las capacitaciones declaradas por colaboradores</span></div>
        <AppIcon name="arrow" />
      </RouterLink>
    </nav>
    <RegistrosCapacitacionView v-else />
    <div v-if="loading" class="dashboard-message" role="status"><span class="loading-spinner"></span>Cargando información…</div>
    <div v-else-if="errorMessage" class="dashboard-message dashboard-error" role="alert"><p>{{ errorMessage }}</p><button class="primary-button" @click="fetchDashboard">Intentar de nuevo</button></div>
    <PersonalDashboard v-else-if="stats && !authStore.isAdmin" :data="stats" @refresh="fetchDashboard(true)" />
    <template v-else-if="stats && authStore.isAdmin">
      <div class="overview-strip"><div><span class="eyebrow">DIRECCIÓN ACADÉMICA · {{ stats.anio }}</span><h2>Formación que nos hace crecer.</h2><p>{{ stats.estadisticas.total_capacitaciones }} capacitaciones activas · {{ stats.estadisticas.total_colaboradores }} colaboradores</p></div><RouterLink class="create-training" to="/capacitaciones?nueva=1"><AppIcon name="plus" /> Nueva capacitación</RouterLink></div>
      <div class="summary-grid">
        <RouterLink v-for="(label, key, index) in estadoLabels" :key="key" :to="'/capacitaciones?estado=' + key" class="metric-card" :style="{ '--metric-color': estadoColors[index] }"><div class="metric-label"><span>{{ label === 'Completo' ? 'Completas' : label === 'Faltante' ? 'Faltantes' : label }}</span><AppIcon :name="key === 'completo' ? 'check' : key === 'en_espera' ? 'clock' : 'book'" /></div><strong>{{ stats.capacitaciones_por_estado[key] || 0 }}</strong><div class="metric-footer"><span>Ver capacitaciones</span><AppIcon name="arrow" /></div></RouterLink>
      </div>
      <div class="dashboard-panels refined-panels">
        <article class="panel status-panel"><h2>Estado de la formación</h2><p class="panel-subtitle">Distribución de las capacitaciones activas</p><div v-if="totalEstados" class="status-content"><div class="donut-wrap"><Doughnut :data="estadoChart" :options="{ ...chartOptions, cutout: '76%' }" /><div class="donut-total"><strong>{{ totalEstados }}</strong><span>capacitaciones</span></div></div><div class="chart-legend"><div v-for="(label, key, index) in estadoLabels" :key="key"><i :style="{ backgroundColor: estadoColors[index] }"></i><span>{{ label }}</span><strong>{{ stats.capacitaciones_por_estado[key] || 0 }}</strong></div></div></div><div v-else class="empty-chart">Registra la primera capacitación para ver el avance.</div></article>
        <article class="panel hours-panel"><h2>Horas por área</h2><p class="panel-subtitle">Horas registradas en las inscripciones del año</p><div v-if="areaChart.labels.length" class="area-chart"><Bar :data="areaChart" :options="{ ...chartOptions, indexAxis: 'y', scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#edf0f3' } }, y: { grid: { display: false } } } }" /></div><div v-else class="empty-chart">Aún no hay horas registradas por área.</div></article>
        <article class="panel table-panel recent-panel"><div class="panel-title-row"><h2>Capacitaciones del año</h2><div class="panel-title-actions"><RouterLink to="/capacitaciones">Ver todas</RouterLink></div></div><div v-if="stats.capacitaciones_recientes?.length" class="table-scroll"><table><thead><tr><th>Capacitación</th><th>Inicio</th><th>Estado</th><th>Inscritos</th></tr></thead><tbody><tr v-for="item in stats.capacitaciones_recientes" :key="item.id"><td><strong>{{ item.nombre }}</strong><p class="text-gray-500">{{ item.categoria?.nombre }}</p></td><td>{{ formatDate(item.fecha_inicio) }}</td><td><span class="state-pill" :class="'state-' + item.estado">{{ estadoLabels[item.estado] }}</span></td><td>{{ item.inscripciones_count || 0 }}</td></tr></tbody></table></div><div v-else class="table-empty">Todavía no hay capacitaciones registradas este año.</div></article>
        <article class="panel agenda-panel"><div class="panel-title-row"><h2>En agenda</h2><AppIcon name="clock" /></div><div v-for="item in stats.proximas_capacitaciones" :key="item.id" class="agenda-item"><time>{{ formatDate(item.fecha_inicio) }}</time><strong>{{ item.nombre }}</strong><span>{{ item.inscripciones_count || 0 }} personas inscritas</span></div><div v-if="!stats.proximas_capacitaciones?.length" class="table-empty">No hay próximas capacitaciones programadas.</div></article>
      </div>
      <div class="management-links"><RouterLink to="/inscripciones?nueva=1"><AppIcon name="users" /><div><strong>Inscribir colaboradores</strong><span>Organiza la participación del equipo</span></div><AppIcon name="arrow" /></RouterLink><RouterLink to="/reportes"><AppIcon name="chart" /><div><strong>Consultar reportes</strong><span>Revisa resultados y exporta informes</span></div><AppIcon name="arrow" /></RouterLink><RouterLink to="/diagnosticos"><AppIcon name="file" /><div><strong>Necesidades de formación</strong><span>Planifica las próximas capacitaciones</span></div><AppIcon name="arrow" /></RouterLink></div>
    </template>
  </section>
</template>
