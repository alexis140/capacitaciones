<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'
import DataTable from '@/components/data/DataTable.vue'
import StatCard from '@/components/data/StatCard.vue'
import ReportChart from '@/components/data/ReportChart.vue'

const { showToast } = useToast()
const loading = ref(false)
const reporteData = ref(null)
const activeReport = ref('general')
const colaboradores = ref([])
const colaboradorId = ref('')
const appliedFilters = ref({ fecha_desde: '', fecha_hasta: '' })
const appliedColaboradorId = ref('')

const filters = reactive({
  fecha_desde: '',
  fecha_hasta: '',
})

const reports = [
  { id: 'general', name: 'Reporte General', title: 'Resumen general de capacitaciones', description: 'Indicadores principales, estado de las capacitaciones y horas por área de formación.', icon: '📊' },
  { id: 'colaborador', name: 'Por Colaborador', title: 'Formación por colaborador', description: 'Capacitaciones, horas y estados de formación de la persona seleccionada.', icon: '👤' },
  { id: 'categoria', name: 'Por Área de Formación', title: 'Capacitaciones por área de formación', description: 'Volumen de cursos, horas impartidas y distribución de estados.', icon: '📁' },
  { id: 'instructor', name: 'Por facilitador', title: 'Resultados por facilitador', description: 'Capacitaciones impartidas y horas asociadas a cada facilitador.', icon: '👨‍🏫' },
  { id: 'tipo_formacion', name: 'Por Tipo de Formación', title: 'Resultados por tipo de formación', description: 'Cantidad de capacitaciones y horas agrupadas por tipo de formación.', icon: '📚' },
  { id: 'horas', name: 'Reporte de Horas', title: 'Horas de capacitación', description: 'Horas por colaborador, área de formación y mes.', icon: '⏱️' },
  { id: 'diplomas', name: 'Reporte de Diplomas', title: 'Diplomas y certificados', description: 'Documentos registrados, tipos y personas beneficiadas.', icon: '🏆' },
  { id: 'faltantes', name: 'Capacitaciones Faltantes', title: 'Capacitaciones faltantes', description: 'Cursos pendientes y horas planificadas.', icon: '📋' },
  { id: 'en_proceso', name: 'Capacitaciones en Proceso', title: 'Capacitaciones en proceso', description: 'Cursos activos y horas registradas para su finalización.', icon: '⏳' },
  { id: 'completas', name: 'Capacitaciones Completas', title: 'Capacitaciones completadas', description: 'Cursos finalizados, organizados por área de formación y horas.', icon: '✅' },
]

const activeReportInfo = computed(() => reports.find((report) => report.id === activeReport.value) || reports[0])
const tableReportRows = computed(() => {
  if (!Array.isArray(reporteData.value)) return []
  return reporteData.value.map((item) => ({
    ...item,
    nombre_reporte: item.nombre_completo || [item.nombre, item.apellidos].filter(Boolean).join(' ') || item.nombre || item.tipo || '—',
    total_capacitaciones: item.total_capacitaciones ?? item.capacitaciones_count ?? item.total ?? 0,
    total_horas: item.total_horas ?? item.horas ?? 0,
  }))
})

const stateNames = {
  faltante: 'Faltante',
  en_espera: 'En espera',
  en_proceso: 'En proceso',
  completo: 'Completo',
  pendiente: 'Pendiente',
  asistiendo: 'En curso',
  completado: 'Completado',
}

const chart = (title, type, labels, values, datasetLabel) => ({
  title,
  type,
  labels: labels.map((label) => String(label || 'Sin nombre')),
  values: values.map((value) => Number(value) || 0),
  datasetLabel,
})

const topChart = (title, rows, labelGetter, valueGetter, datasetLabel) => {
  const points = (Array.isArray(rows) ? rows : [])
    .map((row) => ({ label: labelGetter(row), value: Number(valueGetter(row)) || 0 }))
    .filter((point) => point.label && Number.isFinite(point.value))
    .sort((a, b) => b.value - a.value)
    .slice(0, 8)

  return chart(title, 'bar', points.map((point) => point.label), points.map((point) => point.value), datasetLabel)
}

const personName = (person) => person?.nombre_completo
  || [person?.nombre, person?.apellidos].filter(Boolean).join(' ')
  || person?.nombre
  || 'Sin nombre'

const reportCharts = computed(() => {
  const data = reporteData.value
  if (data == null) return []

  if (activeReport.value === 'general') {
    const states = Array.isArray(data.por_estado) ? data.por_estado : []
    const categories = Array.isArray(data.por_categoria) ? data.por_categoria : []
    return [
      chart('Capacitaciones por estado', 'doughnut', states.map((row) => stateNames[row.estado] || row.estado), states.map((row) => row.total), 'Capacitaciones'),
      topChart('Horas por área de formación', categories, (row) => row.categoria, (row) => row.horas, 'Horas'),
    ]
  }

  if (activeReport.value === 'colaborador') {
    const courses = Array.isArray(data.capacitaciones) ? data.capacitaciones : []
    const states = courses.reduce((totals, item) => {
      const state = stateNames[item.estado] || item.estado || 'Sin estado'
      totals[state] = (totals[state] || 0) + 1
      return totals
    }, {})
    return [
      topChart('Horas por capacitación', courses, (row) => row.capacitacion?.nombre || 'Capacitación', (row) => row.horas, 'Horas'),
      chart('Inscripciones por estado', 'doughnut', Object.keys(states), Object.values(states), 'Inscripciones'),
    ]
  }

  if (activeReport.value === 'categoria') {
    const categories = Array.isArray(data) ? data : []
    const stateTotals = categories.reduce((totals, category) => {
      Object.entries(category.capacitaciones_por_estado || {}).forEach(([state, count]) => {
        const label = stateNames[state] || state
        totals[label] = (totals[label] || 0) + Number(count || 0)
      })
      return totals
    }, {})
    return [
      topChart('Capacitaciones por área de formación', categories, (row) => row.nombre, (row) => row.total_capacitaciones, 'Capacitaciones'),
      chart('Estados de las capacitaciones', 'doughnut', Object.keys(stateTotals), Object.values(stateTotals), 'Capacitaciones'),
    ]
  }

  if (activeReport.value === 'instructor') {
    const instructors = Array.isArray(data) ? data : []
    return [
      topChart('Capacitaciones por facilitador', instructors, personName, (row) => row.capacitaciones_count, 'Capacitaciones'),
      topChart('Horas por facilitador', instructors, personName, (row) => row.total_horas, 'Horas'),
    ]
  }

  if (activeReport.value === 'tipo_formacion') {
    const types = Array.isArray(data) ? data : []
    return [
      topChart('Capacitaciones por tipo', types, (row) => row.nombre, (row) => row.capacitaciones_count, 'Capacitaciones'),
      topChart('Horas por tipo de formación', types, (row) => row.nombre, (row) => row.total_horas, 'Horas'),
    ]
  }

  if (activeReport.value === 'horas') {
    return [
      topChart('Horas por colaborador', data.por_colaborador, personName, (row) => row.total_horas, 'Horas'),
      topChart('Horas por área de formación', data.por_categoria, (row) => row.categoria, (row) => row.total_horas, 'Horas'),
      topChart('Horas por mes', data.por_mes, (row) => `${row.mes}/${row.anio}`, (row) => row.total_horas, 'Horas'),
    ]
  }

  if (activeReport.value === 'diplomas') {
    const diplomasByType = Array.isArray(data.por_tipo) ? data.por_tipo : []
    return [
      topChart('Diplomas por colaborador', data.por_colaborador, personName, (row) => row.total_diplomas, 'Diplomas'),
      chart('Diplomas por tipo', 'doughnut', diplomasByType.map((row) => row.tipo), diplomasByType.map((row) => row.total), 'Documentos'),
      topChart('Diplomas por capacitación', data.por_capacitacion, (row) => row.nombre, (row) => row.total_diplomas, 'Diplomas'),
    ]
  }

  const courses = Array.isArray(data) ? data : []
  const categories = courses.reduce((totals, course) => {
    const name = course.categoria?.nombre || 'Sin área de formación'
    totals[name] = (totals[name] || 0) + 1
    return totals
  }, {})
  return [
    chart('Capacitaciones por área de formación', 'doughnut', Object.keys(categories), Object.values(categories), 'Capacitaciones'),
    topChart('Horas por capacitación', courses, (row) => row.nombre, (row) => row.horas, 'Horas'),
  ]
})

const fetchReporte = async (id) => {
  if (filters.fecha_desde && filters.fecha_hasta && filters.fecha_desde > filters.fecha_hasta) {
    showToast('La fecha inicial debe ser anterior o igual a la fecha final', 'error')
    return
  }

  if (id === 'colaborador' && !colaboradorId.value) {
    activeReport.value = id
    reporteData.value = null
    if (!colaboradores.value.length) await loadColaboradores()
    return
  }

  activeReport.value = id
  loading.value = true
  reporteData.value = null
  try {
    const urls = {
      tipo_formacion: '/reportes/tipo-formacion',
      colaborador: `/reportes/colaborador/${colaboradorId.value}`,
      en_proceso: '/reportes/en-proceso',
    }
    const url = urls[id] || `/reportes/${id}`
    const params = { ...filters }
    const response = await api.get(url, { params })
    reporteData.value = response.data.data
    appliedFilters.value = params
    appliedColaboradorId.value = id === 'colaborador' ? colaboradorId.value : ''
  } catch (error) {
    showToast(error.response?.data?.message || 'Error cargando reporte', 'error')
  } finally {
    loading.value = false
  }
}

const loadColaboradores = async () => {
  try {
    const response = await api.get('/reportes/colaboradores')
    colaboradores.value = response.data.data
  } catch (error) {
    showToast(error.response?.data?.message || 'No se pudieron cargar los colaboradores', 'error')
  }
}

const exportar = async (formato) => {
  if (!reporteData.value || loading.value) return
  try {
    const params = { ...appliedFilters.value, formato }
    if (activeReport.value === 'colaborador') params.colaborador_id = appliedColaboradorId.value
    const response = await api.get(`/reportes/exportar/${activeReport.value}`, {
      params,
      responseType: 'blob',
    })
    const url = URL.createObjectURL(new Blob([response.data], { type: formato === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }))
    const link = document.createElement('a')
    link.href = url
    link.download = `reporte-${activeReport.value}.${formato === 'xlsx' ? 'xlsx' : 'pdf'}`
    document.body.appendChild(link)
    link.click()
    link.remove()
    setTimeout(() => URL.revokeObjectURL(url), 60_000)
  } catch (error) {
    let message = `No se pudo generar ${formato.toUpperCase()}`
    if (error.response?.data instanceof Blob) {
      try {
        const payload = JSON.parse(await error.response.data.text())
        message = payload.message || message
      } catch {}
    } else {
      message = error.response?.data?.message || message
    }
    showToast(message, 'error')
  }
}

onMounted(() => {
  fetchReporte('general')
})
</script>

<template>
  <section class="space-y-4">
    <div class="responsive-page-heading flex items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Reportes</h1>
        <p class="mt-1 text-sm text-slate-600">Consulta y descarga los 10 informes del sistema en PDF o Excel.</p>
      </div>
      <div class="responsive-heading-actions flex items-center gap-2">
        <button :disabled="!reporteData || loading" @click="exportar('pdf')" class="rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-50">
          Descargar PDF
        </button>
        <button :disabled="!reporteData || loading" @click="exportar('xlsx')" class="rounded-md bg-green-700 px-3 py-2 text-sm font-medium text-white hover:bg-green-800 disabled:opacity-50">
          Descargar Excel
        </button>
      </div>
    </div>

    <div class="responsive-filter-row flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
      <label class="grid gap-1 text-sm text-slate-600">
        Desde
        <input v-model="filters.fecha_desde" type="date" class="rounded-md border border-slate-300 px-3 py-2 text-slate-900" />
      </label>
      <label class="grid gap-1 text-sm text-slate-600">
        Hasta
        <input v-model="filters.fecha_hasta" type="date" class="rounded-md border border-slate-300 px-3 py-2 text-slate-900" />
      </label>
      <label v-if="activeReport === 'colaborador'" class="grid min-w-0 gap-1 text-sm text-slate-600 sm:min-w-64">
        Colaborador
        <select v-model="colaboradorId" class="rounded-md border border-slate-300 px-3 py-2 text-slate-900">
          <option value="">Seleccionar colaborador</option>
          <option v-for="colaborador in colaboradores" :key="colaborador.id" :value="colaborador.id">{{ colaborador.nombre_completo || `${colaborador.nombre} ${colaborador.apellidos || ''}` }}</option>
        </select>
      </label>
      <button :disabled="loading" @click="fetchReporte(activeReport)" class="rounded-md bg-itcha-yellow px-4 py-2 font-semibold text-slate-900 hover:bg-yellow-400 disabled:cursor-not-allowed disabled:opacity-50">Aplicar</button>
    </div>

    <div class="flex flex-wrap gap-2 pb-2">
      <button
        v-for="report in reports"
        :key="report.id"
        @click="fetchReporte(report.id)"
        :disabled="loading"
        :class="[
          'rounded-md px-4 py-2 text-sm font-medium whitespace-nowrap transition-colors disabled:cursor-not-allowed disabled:opacity-50',
          activeReport === report.id ? 'bg-itcha-yellow text-slate-900' : 'bg-white text-slate-700 shadow-sm hover:bg-slate-100',
        ]"
      >
        {{ report.icon }} {{ report.name }}
      </button>
    </div>

    <div v-if="loading" class="flex justify-center rounded-xl border border-slate-200 bg-white py-12">
      <div class="h-8 w-8 animate-spin rounded-full border-4 border-itcha-yellow border-t-transparent"></div>
    </div>

    <div v-else class="space-y-5">
      <article class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <img src="/itcha-logo.png?v=2" alt="Logo de Capacitaciones ITCHA" class="h-16 w-16 shrink-0 object-contain sm:h-20 sm:w-20" />
        <div class="min-w-0">
          <p class="text-xs font-bold uppercase tracking-[0.14em] text-amber-700">Instituto Tecnológico de Chalatenango</p>
          <h2 class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ activeReportInfo.title }}</h2>
          <p class="mt-1 text-sm text-slate-600">{{ activeReportInfo.description }}</p>
        </div>
      </article>

      <div v-if="activeReport === 'colaborador' && !colaboradorId" class="rounded-xl border border-slate-200 bg-white p-8 text-center text-slate-600">
        Selecciona un colaborador y presiona Aplicar para consultar sus capacitaciones.
      </div>

      <template v-else-if="reporteData !== null">
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
          <ReportChart
            v-for="item in reportCharts"
            :key="item.title"
            :title="item.title"
            :type="item.type"
            :labels="item.labels"
            :values="item.values"
            :dataset-label="item.datasetLabel"
          />
        </div>

        <section v-if="activeReport === 'general'" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
          <StatCard title="Total de colaboradores" :value="reporteData.total_colaboradores ?? 0" icon="👥" color="bg-blue-100" />
          <StatCard title="Total de capacitaciones" :value="reporteData.total_capacitaciones ?? 0" icon="🎓" color="bg-green-100" />
          <StatCard title="Horas de capacitación" :value="reporteData.total_horas ?? 0" icon="⏱️" color="bg-purple-100" />
          <StatCard title="Inscripciones" :value="reporteData.total_inscritos ?? 0" icon="📝" color="bg-orange-100" />
          <StatCard title="Diplomas" :value="reporteData.total_diplomas ?? 0" icon="🏆" color="bg-yellow-100" />
          <StatCard title="Evidencias" :value="reporteData.total_evidencias ?? 0" icon="📎" color="bg-pink-100" />
        </section>

        <section v-else-if="activeReport === 'horas'" class="space-y-4">
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <StatCard title="Total de horas de capacitación" :value="reporteData.total_horas ?? 0" icon="⏱️" color="bg-purple-100" />
            <StatCard title="Horas inscritas" :value="reporteData.horas_inscritas ?? 0" icon="📋" color="bg-blue-100" />
          </div>
          <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
              <thead class="bg-slate-50 text-slate-700"><tr><th class="px-4 py-3">Colaborador</th><th class="px-4 py-3 text-right">Horas</th><th class="px-4 py-3 text-right">Capacitaciones</th></tr></thead>
              <tbody><tr v-for="row in reporteData.por_colaborador || []" :key="row.nombre + row.apellidos" class="border-t border-slate-100"><td class="px-4 py-3">{{ row.nombre }} {{ row.apellidos }}</td><td class="px-4 py-3 text-right">{{ row.total_horas ?? 0 }}</td><td class="px-4 py-3 text-right">{{ row.total_capacitaciones ?? 0 }}</td></tr></tbody>
            </table>
          </div>
        </section>

        <section v-else-if="activeReport === 'colaborador'" class="space-y-4">
          <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <StatCard title="Colaborador" :value="reporteData.colaborador?.nombre_completo || personName(reporteData.colaborador)" icon="👤" color="bg-blue-100" />
            <StatCard title="Capacitaciones" :value="reporteData.total_capacitaciones ?? 0" icon="🎓" color="bg-green-100" />
            <StatCard title="Horas registradas" :value="reporteData.total_horas ?? 0" icon="⏱️" color="bg-purple-100" />
          </div>
          <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
              <thead class="bg-slate-50 text-slate-700"><tr><th class="px-4 py-3">Capacitación</th><th class="px-4 py-3">Área de formación</th><th class="px-4 py-3 text-right">Horas</th><th class="px-4 py-3">Estado</th></tr></thead>
              <tbody><tr v-for="item in reporteData.capacitaciones || []" :key="item.id" class="border-t border-slate-100"><td class="px-4 py-3">{{ item.capacitacion?.nombre || '—' }}</td><td class="px-4 py-3">{{ item.capacitacion?.categoria?.nombre || '—' }}<span v-if="item.capacitacion?.area_formacion_detalle"> — {{ item.capacitacion.area_formacion_detalle }}</span></td><td class="px-4 py-3 text-right">{{ item.horas ?? 0 }}</td><td class="px-4 py-3">{{ stateNames[item.estado] || item.estado || '—' }}</td></tr></tbody>
            </table>
          </div>
        </section>

        <section v-else-if="activeReport === 'diplomas'" class="space-y-4">
          <StatCard title="Diplomas y certificados registrados" :value="reporteData.total_diplomas ?? 0" icon="🏆" color="bg-yellow-100" />
          <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
              <thead class="bg-slate-50 text-slate-700"><tr><th class="px-4 py-3">Colaborador</th><th class="px-4 py-3 text-right">Diplomas</th></tr></thead>
              <tbody><tr v-for="row in reporteData.por_colaborador || []" :key="row.nombre + row.apellidos" class="border-t border-slate-100"><td class="px-4 py-3">{{ row.nombre }} {{ row.apellidos }}</td><td class="px-4 py-3 text-right">{{ row.total_diplomas }}</td></tr></tbody>
            </table>
          </div>
        </section>

        <section v-else-if="['faltantes', 'en_proceso', 'completas'].includes(activeReport)" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
          <DataTable
            :headers="[
              { key: 'nombre', label: 'Capacitación' },
              { key: 'fecha_inicio', label: 'Inicio' },
              { key: 'fecha_fin', label: 'Fin' },
              { key: 'horas', label: 'Horas' },
              { key: 'lugar', label: 'Lugar' },
              { key: 'instructor', label: 'Facilitador' },
            ]"
            :items="reporteData"
            :loading="false"
            :server-pagination="false"
          >
            <template #instructor="{ item }">
              {{ item.instructor?.nombre_completo || [item.instructor?.nombre, item.instructor?.apellidos].filter(Boolean).join(' ') || '—' }}
            </template>
          </DataTable>
        </section>

        <section v-else-if="['categoria', 'instructor', 'tipo_formacion'].includes(activeReport)" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
          <DataTable
            :headers="[
              { key: 'nombre_reporte', label: activeReport === 'categoria' ? 'Área de formación' : activeReport === 'instructor' ? 'Facilitador' : 'Tipo de formación' },
              { key: 'total_capacitaciones', label: 'Capacitaciones' },
              { key: 'total_horas', label: 'Horas' },
            ]"
            :items="tableReportRows"
            :loading="false"
            :server-pagination="false"
          />
        </section>
      </template>

      <div v-else class="rounded-xl border border-slate-200 bg-white p-8 text-center text-slate-600">
        No se pudo cargar el reporte. Vuelve a presionar Aplicar para intentarlo de nuevo.
      </div>
    </div>
  </section>
</template>
